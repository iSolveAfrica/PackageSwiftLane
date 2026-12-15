<?php
require_once __DIR__ . '/accounting_currency.php';
require_once __DIR__ . '/fs_status.php';

/** Company books require both accounting permission and unrestricted financial access. */
function acc_allowed($user, string $permission = 'accounting_view'): bool
{
    require_once __DIR__ . '/rbac.php';
    $scope = cdp_getAgencyContext();
    return $user->cdp_loginCheck() && !$scope['is_restricted']
        && cdp_canViewMoney($user, 'finance') && $user->cdp_hasPermission($permission);
}

function acc_ready(PDO $db): bool
{
    $q = $db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cdb_acc_settings'");
    $q->execute();
    if ((int)$q->fetchColumn() !== 1) return false;
    $q=$db->query("SELECT COUNT(*) FROM cdb_schema_migrations WHERE name='2026_12_01_accounting'");
    return (int)$q->fetchColumn() === 1;
}

function acc_install(PDO $db): void
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/../migrations/2026_12_01_accounting.sql'));
    foreach (preg_split('/;\s*\n/', $sql) as $statement) {
        if (trim($statement) !== '') $db->exec($statement);
    }
}

class SwiftAccounting
{
    public PDO $db;
    public int $actor;

    public function __construct(PDO $db, int $actor)
    {
        $this->db = $db;
        $this->actor = $actor;
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function query(string $sql, array $values = []): PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($values);
        return $q;
    }

    public function audit(string $action, string $entity, $id, array $detail = []): void
    {
        $this->query('INSERT INTO cdb_acc_audit(actor,action,entity,entity_id,detail,created_at) VALUES(?,?,?,?,?,NOW())',
            [$this->actor,$action,$entity,(string)$id,json_encode($detail, JSON_THROW_ON_ERROR)]);
    }

    public function transaction(callable $work)
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            // Serialize book mutations with period closing and source revisions.
            $this->query('SELECT id FROM cdb_acc_settings WHERE id=1 FOR UPDATE');
            $result = $work();
            if ($own) $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function openDate(string $date): void
    {
        sl_accountingDate($date);
        $closed = $this->query('SELECT closed_through FROM cdb_acc_settings WHERE id=1 FOR UPDATE')->fetchColumn();
        if ($closed && $date <= $closed) throw new DomainException('This accounting period is closed.');
        if ($date > date('Y-m-d')) throw new DomainException('Posting dates cannot be in the future.');
    }

    public function money(string $value, string $currency): array
    {
        $minor = sl_accountingMinor($value);
        if (!in_array($currency, ['USD','GHS'], true)) throw new DomainException('Choose USD or GHS.');
        $rate = $currency === 'USD' ? sl_accountingRate($this->db, new DateTimeImmutable())['rate'] : '1.0000';
        $ghs=sl_accountingConvert($minor,$rate);
        if ($ghs>1000000000000) throw new DomainException('Amount exceeds the supported transaction limit.');
        return ['minor' => $minor, 'rate' => $rate, 'ghs' => $ghs];
    }

    public function account(int $id, ?string $detail = null): array
    {
        $row = $this->query('SELECT * FROM cdb_acc_accounts WHERE id=? AND active=1', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row || ($detail !== null && !in_array($row['detail_type'], explode('|',$detail),true))) {
            throw new DomainException('Choose an active account of the required type.');
        }
        return $row;
    }

    public function code(string $code): int
    {
        $id = $this->query('SELECT id FROM cdb_acc_accounts WHERE code=? AND active=1',[$code])->fetchColumn();
        if (!$id) throw new DomainException('Required control account '.$code.' is unavailable.');
        return (int)$id;
    }

    public function journal(string $date, string $description, array $lines, string $key, bool $post = false,
                            string $currency = 'GHS', string $rate = '1.0000'): int
    {
        return $this->transaction(function () use ($date,$description,$lines,$key,$post,$currency,$rate) {
            $this->openDate($date);
            $old = $this->query('SELECT * FROM cdb_acc_journals WHERE source_key=?',[$key])->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                $existing=$this->query('SELECT account_id,debit,credit,source_minor,party_id,tax_code,cash_activity,memo FROM cdb_acc_lines WHERE journal_id=? ORDER BY id',[$old['id']])->fetchAll(PDO::FETCH_ASSOC);
                $expected=array_map(fn($l)=>[(int)$l['account'],(int)($l['debit']??0),(int)($l['credit']??0),(int)($l['source_minor']??0),
                    isset($l['party'])?(int)$l['party']:null,(string)($l['tax_code']??''),(string)($l['activity']??'operating'),(string)($l['memo']??'')],$lines);
                $actual=array_map(fn($l)=>[(int)$l['account_id'],(int)$l['debit'],(int)$l['credit'],(int)$l['source_minor'],
                    $l['party_id']===null?null:(int)$l['party_id'],$l['tax_code'],$l['cash_activity'],$l['memo']],$existing);
                if ($old['entry_date']!==$date || $old['description']!==$description || $old['currency']!==$currency
                    || (float)$old['exchange_rate']!==(float)$rate || $actual!==$expected) throw new DomainException('This request was already saved with different values. Reload before entering a new transaction.');
                return (int)$old['id'];
            }
            if (trim($description)==='' || strlen($description)>500 || count($lines)<2 || count($lines)>100) {
                throw new DomainException('Provide a description and between two and 100 journal lines.');
            }
            $debit=0; $credit=0;
            foreach ($lines as $line) {
                $this->account((int)$line['account']);
                $d=(int)($line['debit']??0); $c=(int)($line['credit']??0);
                if ($d<0 || $c<0 || ($d>0 && $c>0) || $d+$c===0 || $d+$c>1000000000000) {
                    throw new DomainException('Each line needs a positive debit or credit.');
                }
                $debit+=$d; $credit+=$c;
            }
            if ($debit!==$credit) throw new DomainException('Journal debits and credits must balance.');
            $this->query('INSERT INTO cdb_acc_journals(entry_date,description,status,source_key,currency,exchange_rate,entered_at,created_by,posted_by,posted_at)
                VALUES(?,?,?,?,?,?,NOW(),?,?,?)',[$date,$description,$post?'posted':'draft',$key,$currency,$rate,$this->actor,
                $post?$this->actor:null,$post?date('Y-m-d H:i:s'):null]);
            $id=(int)$this->db->lastInsertId();
            foreach ($lines as $line) {
                $this->query('INSERT INTO cdb_acc_lines(journal_id,account_id,debit,credit,source_minor,party_id,tax_code,cash_activity,memo)
                    VALUES(?,?,?,?,?,?,?,?,?)',[$id,$line['account'],$line['debit']??0,$line['credit']??0,$line['source_minor']??0,
                    $line['party']??null,$line['tax_code']??'',$line['activity']??'operating',$line['memo']??'']);
            }
            $this->audit($post?'posted':'prepared','journal',$id,['total_minor'=>$debit,'currency'=>'GHS']);
            return $id;
        });
    }

    public function post(int $id): void
    {
        $this->transaction(function () use ($id) {
            $j=$this->query('SELECT * FROM cdb_acc_journals WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$j) throw new DomainException('Journal not found.');
            $this->openDate($j['entry_date']);
            if ($j['status']==='posted') return;
            if ($j['status']!=='draft') throw new DomainException('Only draft journals can be posted.');
            foreach ($this->query('SELECT DISTINCT account_id FROM cdb_acc_lines WHERE journal_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN) as $accountId) $this->account((int)$accountId);
            $balance=$this->query('SELECT SUM(debit)-SUM(credit) FROM cdb_acc_lines WHERE journal_id=?',[$id])->fetchColumn();
            if ($balance===null || (int)$balance!==0) throw new DomainException('The journal is unbalanced.');
            $this->query("UPDATE cdb_acc_journals SET status='posted',posted_by=?,posted_at=NOW(),revision=revision+1 WHERE id=?",[$this->actor,$id]);
            $this->audit('posted','journal',$id);
        });
    }

    public function reverse(int $id, string $date, string $reason): int
    {
        return $this->transaction(function () use ($id,$date,$reason) {
            $j=$this->query('SELECT * FROM cdb_acc_journals WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$j || $j['status']!=='posted') throw new DomainException('Only posted journals can be reversed.');
            if ($date<$j['entry_date']) throw new DomainException('A reversal cannot precede its original transaction.');
            if (!str_starts_with((string)$j['source_key'],'manual:')) {
                throw new DomainException('Correct the source document or transaction to adjust this linked journal.');
            }
            $reconciled=$this->query("SELECT b.id FROM cdb_acc_bank_lines b JOIN cdb_acc_lines l ON l.id=b.matched_line
                JOIN cdb_acc_statements s ON s.account_id=b.account_id AND b.value_date BETWEEN s.start_date AND s.end_date
                WHERE l.journal_id=? AND s.status='completed' LIMIT 1",[$id])->fetchColumn();
            if ($reconciled) throw new DomainException('This journal is in a completed bank reconciliation. Record a new correcting transaction.');
            $lines=[];
            foreach ($this->query('SELECT * FROM cdb_acc_lines WHERE journal_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC) as $l) {
                $lines[]=['account'=>$l['account_id'],'debit'=>$l['credit'],'credit'=>$l['debit'],'party'=>$l['party_id'],'tax_code'=>$l['tax_code'],'activity'=>$l['cash_activity']];
            }
            $new=$this->journal($date,'Reversal #'.$id.': '.$reason,$lines,'reversal:'.$id,true);
            $this->query('UPDATE cdb_acc_journals SET reversal_of=? WHERE id=?',[$id,$new]);
            $this->audit('reversed','journal',$id,['reversal'=>$new,'reason'=>$reason]);
            return $new;
        });
    }

    public function document(array $v): int
    {
        return $this->transaction(function () use ($v) {
            $this->openDate($v['date']);
            sl_accountingDate($v['due']);
            if (!in_array($v['kind'],['expense','bill'],true) || trim($v['party'])==='') throw new DomainException('Choose a payee and document type.');
            $account=$this->account((int)$v['account']);
            if ($account['type']!=='expense' && $account['type']!=='asset') throw new DomainException('Choose an expense or asset account.');
            $money=$this->money($v['amount'],$v['currency']);
            if ($money['ghs']<=0) throw new DomainException('Amount must be greater than zero.');
            if ($v['kind']==='expense') $this->account((int)$v['bank'],'bank|cash');
            if (!empty($v['id'])) {
                $old=$this->query('SELECT * FROM cdb_acc_documents WHERE id=? FOR UPDATE',[$v['id']])->fetch(PDO::FETCH_ASSOC);
                if (!$old || $old['status']!=='draft' || $old['kind']!==$v['kind']) throw new DomainException('Only a draft of this document type can be edited.');
                $this->openDate($old['document_date']);
                if ($old['currency']===$v['currency'] && (int)$old['source_minor']===$money['minor']) {
                    $money['ghs']=(int)$old['amount'];$money['rate']=$old['exchange_rate'];
                }
                $this->query('UPDATE cdb_acc_documents SET party=?,document_date=?,due_date=?,description=?,amount=?,currency=?,source_minor=?,exchange_rate=?,expense_account=?,bank_account=? WHERE id=?',
                    [$v['party'],$v['date'],$v['due'],$v['description'],$money['ghs'],$v['currency'],$money['minor'],$money['rate'],$v['account'],$v['kind']==='expense'?$v['bank']:null,$v['id']]);
                $this->audit('edited','document',$v['id'],['before'=>$old]);
                return (int)$v['id'];
            }
            $old=$this->query('SELECT id FROM cdb_acc_documents WHERE request_key=?',[$v['key']])->fetchColumn();
            if ($old) {
                $saved=$this->query('SELECT * FROM cdb_acc_documents WHERE id=?',[$old])->fetch(PDO::FETCH_ASSOC);
                if ($saved['kind']!==$v['kind'] || $saved['party']!==$v['party'] || $saved['document_date']!==$v['date']
                    || $saved['due_date']!==$v['due'] || $saved['description']!==$v['description'] || $saved['currency']!==$v['currency']
                    || (int)$saved['source_minor']!==$money['minor'] || (int)$saved['expense_account']!==(int)$v['account']
                    || ($v['kind']==='expense' && (int)$saved['bank_account']!==(int)$v['bank'])) throw new DomainException('This document request was already saved with different values.');
                return (int)$old;
            }
            $this->query('INSERT INTO cdb_acc_documents(kind,party,document_date,due_date,description,amount,currency,source_minor,exchange_rate,expense_account,bank_account,request_key,created_by,created_at)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())',[$v['kind'],$v['party'],$v['date'],$v['due'],$v['description'],$money['ghs'],$v['currency'],$money['minor'],$money['rate'],$v['account'],$v['kind']==='expense'?$v['bank']:null,$v['key'],$this->actor]);
            $id=(int)$this->db->lastInsertId();
            $this->audit('prepared','document',$id);
            return $id;
        });
    }

    public function approveDocument(int $id): void
    {
        $this->transaction(function () use ($id) {
            $v=$this->query('SELECT * FROM cdb_acc_documents WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$v) throw new DomainException('Document not found.');
            if ($v['status']!=='draft') return;
            $credit=$v['kind']==='expense'?(int)$v['bank_account']:$this->code('2000');
            $j=$this->journal($v['document_date'],$v['party'].' — '.$v['description'],
                [['account'=>$v['expense_account'],'debit'=>$v['amount'],'source_minor'=>$v['source_minor']],['account'=>$credit,'credit'=>$v['amount']]],
                'document:'.$id,true,$v['currency'],$v['exchange_rate']);
            $this->query("UPDATE cdb_acc_documents SET status='posted',journal_id=?,paid=? WHERE id=?",[$j,$v['kind']==='expense'?$v['amount']:0,$id]);
            $this->audit('approved','document',$id);
        });
    }

    public function payBill(int $id, int $bank, string $amount, string $date, string $key): void
    {
        $this->transaction(function () use ($id,$bank,$amount,$date,$key) {
            $this->openDate($date);
            $this->account($bank,'bank|cash');
            $previous=$this->query('SELECT p.*,j.entry_date FROM cdb_acc_document_payments p JOIN cdb_acc_journals j ON j.id=p.journal_id WHERE j.source_key=?',['bill-payment:'.$key])->fetch(PDO::FETCH_ASSOC);
            if ($previous) {
                $paidBank=$this->query('SELECT account_id FROM cdb_acc_lines WHERE journal_id=? AND credit>0',[$previous['journal_id']])->fetchColumn();
                if ((int)$previous['document_id']!==$id || (int)$previous['amount']!==sl_accountingMinor($amount) || $previous['entry_date']!==$date || (int)$paidBank!==$bank) throw new DomainException('This payment request was already used with different values. Reload the form.');
                return;
            }
            $bill=$this->query("SELECT * FROM cdb_acc_documents WHERE id=? AND kind='bill' AND status='posted' FOR UPDATE",[$id])->fetch(PDO::FETCH_ASSOC);
            $minor=sl_accountingMinor($amount);
            if (!$bill || $minor<=0 || $minor>(int)$bill['amount']-(int)$bill['paid']) throw new DomainException('Payment exceeds the outstanding bill.');
            if ($date<$bill['document_date']) throw new DomainException('Bill payment date cannot precede the bill date.');
            $journal=$this->journal($date,'Payment to '.$bill['party'],[['account'=>$this->code('2000'),'debit'=>$minor],['account'=>$bank,'credit'=>$minor]],'bill-payment:'.$key,true);
            $this->query('INSERT INTO cdb_acc_document_payments(document_id,journal_id,amount,paid_date) VALUES(?,?,?,?)',[$id,$journal,$minor,$date]);
            $this->query('UPDATE cdb_acc_documents SET paid=paid+? WHERE id=?',[$minor,$id]);
            $this->audit('payment','document',$id,['amount'=>$minor,'bank'=>$bank]);
        });
    }

    /** Preserve a source-linked correction rather than changing posted lines. */
    public function voidDocument(int $id, string $date, string $reason): void
    {
        $this->transaction(function () use ($id,$date,$reason) {
            $v=$this->query('SELECT * FROM cdb_acc_documents WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$v) throw new DomainException('Document not found.');
            if ($v['status']==='void') return;
            if ($v['status']!=='posted' || ($v['kind']==='bill' && (int)$v['paid']>0)) throw new DomainException('Only a posted expense or unpaid bill can be voided.');
            $this->sourceReversal((int)$v['journal_id'],$date,$reason,'document-void:'.$id);
            $this->query("UPDATE cdb_acc_documents SET status='void' WHERE id=?",[$id]);
            $this->audit('voided','document',$id,['reason'=>$reason]);
        });
    }

    public function sourceReversal(int $journal, string $date, string $reason, string $key): int
    {
        if (trim($reason)==='') throw new DomainException('Enter a correction reason.');
        if ($this->query("SELECT b.id FROM cdb_acc_bank_lines b JOIN cdb_acc_lines l ON l.id=b.matched_line
            JOIN cdb_acc_statements st ON st.account_id=b.account_id AND b.value_date BETWEEN st.start_date AND st.end_date
            WHERE l.journal_id=? AND st.status='completed' LIMIT 1",[$journal])->fetchColumn()) throw new DomainException('This transaction is reconciled. Record a new correcting transaction.');
        $original=$this->query("SELECT * FROM cdb_acc_journals WHERE id=? AND status='posted'",[$journal])->fetch(PDO::FETCH_ASSOC);
        if (!$original) throw new DomainException('Posted source journal not found.');
        if ($date<$original['entry_date']) throw new DomainException('A correction cannot precede its original transaction.');
        $lines=[];
        foreach ($this->query('SELECT * FROM cdb_acc_lines WHERE journal_id=? ORDER BY id',[$journal])->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $lines[]=['account'=>$l['account_id'],'debit'=>$l['credit'],'credit'=>$l['debit'],'party'=>$l['party_id'],'tax_code'=>$l['tax_code'],'activity'=>$l['cash_activity']];
        }
        $new=$this->journal($date,'Void #'.$journal.': '.$reason,$lines,$key,true);
        $this->query('UPDATE cdb_acc_journals SET reversal_of=? WHERE id=?',[$journal,$new]);
        return $new;
    }

    public function voidBillPayment(int $journal,string $date,string $reason): void
    {
        $this->transaction(function () use ($journal,$date,$reason) {
            $p=$this->query('SELECT * FROM cdb_acc_document_payments WHERE journal_id=? FOR UPDATE',[$journal])->fetch(PDO::FETCH_ASSOC);
            if (!$p) throw new DomainException('Bill payment not found.');
            $key='bill-payment-void:'.$journal;
            if ($this->query('SELECT id FROM cdb_acc_journals WHERE source_key=?',[$key])->fetchColumn()) return;
            $bill=$this->query('SELECT * FROM cdb_acc_documents WHERE id=? FOR UPDATE',[$p['document_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$bill || (int)$bill['paid']<(int)$p['amount']) throw new DomainException('Bill payment totals are inconsistent.');
            $this->sourceReversal($journal,$date,$reason,$key);
            $this->query('UPDATE cdb_acc_documents SET paid=paid-? WHERE id=?',[$p['amount'],$p['document_id']]);
            $this->audit('payment_voided','document',$p['document_id'],['journal'=>$journal,'reason'=>$reason]);
        });
    }

    public function syncSources(?int $cid=null, ?int $sid=null): array
    {
        return $this->transaction(function () use ($cid,$sid) {
            $this->query('SELECT id FROM cdb_acc_settings WHERE id=1 FOR UPDATE');
            $count=0;
            $filter=$cid!==null?' WHERE consolidate_id=? AND sender_id=?':'';
            $parameters=$cid!==null?[$cid,$sid]:[];
            $bills=$this->query('SELECT * FROM cdb_consolidate_customer_billing'.$filter.' ORDER BY consolidate_id,sender_id',$parameters)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($bills as $b) {
                if ($b['amount_ghs']===null) throw new DomainException('A shipment bill is missing its GHS snapshot. Correct it before synchronizing.');
                $gross=sl_accountingMinor((string)$b['amount_ghs']);
                $discount=min($gross,(int)round((float)($b['discount_ghs']??0)*100));
                $fee=min($gross,(int)round((float)($b['handling_ghs']??0)*100));
                $desired=['1100'=>$gross-$discount,'4000'=>-($gross-$fee),'4010'=>-$fee,'4090'=>$discount];
                $count+=$this->syncOne('shipment-bill:'.$b['consolidate_id'].':'.$b['sender_id'],$desired,(int)$b['sender_id'],substr((string)$b['billed_at'],0,10),'Shipment bill '.$b['consolidate_id'].' / customer '.$b['sender_id']);
            }
            $payments=$this->query('SELECT * FROM cdb_fs_payments'.$filter.' ORDER BY id',$parameters)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($payments as $p) {
                $holds=cdp_fsStatusMeta((string)($p['gateway_status']??'manual'))['money'];
                $net=$holds?max(0,(int)round(((float)$p['amount_ghs']-(float)($p['refunded_ghs']??0))*100)):0;
                $cash=$p['mode']==='cash'?'1000':'1010';
                $count+=$this->syncOne('shipment-payment:'.$p['id'],[$cash=>$net,'1100'=>-$net],(int)$p['sender_id'],substr($p['recorded_at'],0,10),'Shipment payment '.$p['reference']);
            }
            return ['journals'=>$count];
        });
    }

    public function syncOne(string $key, array $desired, int $party, string $date, string $description): int
    {
        $mapped=[];
        foreach ($desired as $code=>$amount) {
            $destination=$this->query('SELECT a.code FROM cdb_acc_posting_maps m JOIN cdb_acc_accounts a ON a.id=m.account_id AND a.active=1 WHERE m.source_code=?',[(string)$code])->fetchColumn();
            $target=$destination!==false?(string)$destination:(string)$code;
            $mapped[$target]=($mapped[$target]??0)+$amount;
        }
        $desired=$mapped;
        $this->query("INSERT IGNORE INTO cdb_acc_source_state(source_key,snapshot,updated_at) VALUES(?,'{}',NOW())",[$key]);
        $state=$this->query('SELECT * FROM cdb_acc_source_state WHERE source_key=? FOR UPDATE',[$key])->fetch(PDO::FETCH_ASSOC);
        $previous=json_decode($state['snapshot'],true,512,JSON_THROW_ON_ERROR);
        $lines=[];
        foreach (array_unique(array_merge(array_keys($previous),array_keys($desired))) as $code) {
            $delta=($desired[$code]??0)-($previous[$code]??0);
            if ($delta!==0) $lines[]=['account'=>$this->code((string)$code),'debit'=>max(0,$delta),'credit'=>max(0,-$delta),'party'=>$party];
        }
        if (!$lines) return 0;
        $revision=(int)$state['revision']+1;
        $postingDate=$revision===1?$date:date('Y-m-d');
        $j=$this->journal($postingDate,$description.($revision>1?' adjustment':''),$lines,$key.':'.$revision,true);
        $this->query('UPDATE cdb_acc_source_state SET snapshot=?,revision=?,last_journal=?,updated_at=NOW() WHERE source_key=?',
            [json_encode($desired,JSON_THROW_ON_ERROR),$revision,$j,$key]);
        return 1;
    }

    public function importBank(int $account, array $rows): int
    {
        return $this->transaction(function () use ($account,$rows) {
            $this->account($account,'bank|cash');
            $this->query('SELECT id FROM cdb_acc_accounts WHERE id=? FOR UPDATE',[$account]);
            if (count($rows)>2000) throw new DomainException('Import at most 2,000 lines per file.');
            $count=0;
            foreach ($rows as $r) {
                sl_accountingDate($r['date']);
                if (trim($r['reference'])==='' || strlen($r['reference'])>160) throw new DomainException('Every bank line requires its own reference.');
                if (!preg_match('/^-?(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/D',$r['amount'])) throw new DomainException('Enter a valid signed bank amount.');
                if (strlen($r['description'])>500) throw new DomainException('Bank descriptions must be at most 500 characters.');
                $amount=sl_accountingMinor(str_starts_with($r['amount'],'-')?substr($r['amount'],1):$r['amount']);
                if (str_starts_with($r['amount'],'-')) $amount=-$amount;
                if ($amount===0) throw new DomainException('Bank amounts cannot be zero.');
                $existing=$this->query('SELECT * FROM cdb_acc_bank_lines WHERE account_id=? AND reference=? FOR UPDATE',[$account,$r['reference']])->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    if ((int)$existing['amount']!==$amount || $existing['value_date']!==$r['date'] || $existing['description']!==$r['description']) throw new DomainException('Reference '.$r['reference'].' already has different transaction details.');
                    continue;
                }
                $closed=$this->query("SELECT id FROM cdb_acc_statements WHERE account_id=? AND status='completed' AND ? BETWEEN start_date AND end_date",[$account,$r['date']])->fetchColumn();
                if ($closed) throw new DomainException('This bank date is already reconciled.');
                $rules=$this->query('SELECT r.*,COALESCE(x.enabled,0) auto_post FROM cdb_acc_rules r LEFT JOIN cdb_acc_rule_automation x ON x.rule_id=r.id WHERE r.active=1 AND r.direction=? ORDER BY r.priority,r.id',[$amount>0?'deposit':'withdraw'])->fetchAll(PDO::FETCH_ASSOC);
                $suggested=null;$automatic=false;
                foreach ($rules as $rule) {
                    if (stripos($r['description'],$rule['contains_text'])!==false) {$suggested=$rule['account_id'];$automatic=(bool)$rule['auto_post']; break;}
                }
                $this->query('INSERT INTO cdb_acc_bank_lines(account_id,reference,value_date,description,amount,suggested_account,created_by,created_at) VALUES(?,?,?,?,?,?,?,NOW())',
                    [$account,$r['reference'],$r['date'],$r['description'],$amount,$suggested,$this->actor]);
                if ($automatic) $this->categorizeBank((int)$this->db->lastInsertId(),(int)$suggested);
                $count++;
            }
            $this->audit('imported','bank',$account,['lines'=>$count]);
            return $count;
        });
    }

    public function categorizeBank(int $id,int $other): int
    {
        return $this->transaction(function () use ($id,$other) {
            $bank=$this->query('SELECT * FROM cdb_acc_bank_lines WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$bank || $bank['state']!=='unmatched') throw new DomainException('Choose an unmatched bank transaction.');
            $this->account($other);
            if ($other===(int)$bank['account_id']) throw new DomainException('Choose a different category account.');
            $amount=(int)$bank['amount'];
            $existing=$this->bankCategoryJournal($id);
            $count=(int)$this->query('SELECT COUNT(*) FROM cdb_acc_journals WHERE source_key=? OR source_key LIKE ?',['bank:'.$id,'bank:'.$id.':%'])->fetchColumn();
            $source=$existing?$existing['source_key']:'bank:'.$id.':'.($count+1);
            $journal=$this->journal($bank['value_date'],$bank['description'],
                [['account'=>$bank['account_id'],'debit'=>max(0,$amount),'credit'=>max(0,-$amount)],
                 ['account'=>$other,'debit'=>max(0,-$amount),'credit'=>max(0,$amount)]],$source,true);
            $line=(int)$this->query('SELECT id FROM cdb_acc_lines WHERE journal_id=? AND account_id=?',[$journal,$bank['account_id']])->fetchColumn();
            $this->matchBank($id,$line);
            return $journal;
        });
    }

    public function bankCategoryJournal(int $id): ?array
    {
        $row=$this->query("SELECT j.* FROM cdb_acc_journals j WHERE (j.source_key=? OR j.source_key LIKE ?)
            AND NOT EXISTS(SELECT 1 FROM cdb_acc_journals v WHERE v.reversal_of=j.id)
            ORDER BY j.id DESC LIMIT 1",['bank:'.$id,'bank:'.$id.':%'])->fetch(PDO::FETCH_ASSOC);
        return $row?:null;
    }

    public function voidBankCategory(int $id,string $date,string $reason): void
    {
        $this->transaction(function () use ($id,$date,$reason) {
            $bank=$this->query('SELECT * FROM cdb_acc_bank_lines WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            $journal=$this->bankCategoryJournal($id);
            if (!$bank || !$journal) throw new DomainException('This bank line has no active category posting.');
            $this->sourceReversal((int)$journal['id'],$date,$reason,'bank-void:'.$journal['id']);
            $this->query("UPDATE cdb_acc_bank_lines SET state='unmatched',matched_line=NULL WHERE id=?",[$id]);
            $this->audit('category_voided','bank_line',$id,['journal'=>$journal['id'],'reason'=>$reason]);
        });
    }

    public function matchBank(int $bankId, int $lineId): void
    {
        $this->transaction(function () use ($bankId,$lineId) {
            $bank=$this->query('SELECT * FROM cdb_acc_bank_lines WHERE id=? FOR UPDATE',[$bankId])->fetch(PDO::FETCH_ASSOC);
            $line=$this->query("SELECT l.*,j.status FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id WHERE l.id=? FOR UPDATE",[$lineId])->fetch(PDO::FETCH_ASSOC);
            if (!$bank || !$line || $bank['state']!=='unmatched' || $line['status']!=='posted'
                || (int)$bank['account_id']!==(int)$line['account_id'] || (int)$bank['amount']!==(int)$line['debit']-(int)$line['credit']) {
                throw new DomainException('Match a posted bank line with the same account and exact amount.');
            }
            if ($this->query('SELECT id FROM cdb_acc_bank_lines WHERE matched_line=?',[$lineId])->fetchColumn()) throw new DomainException('This ledger line is already matched to another bank transaction.');
            $this->query("UPDATE cdb_acc_bank_lines SET state='matched',matched_line=? WHERE id=?",[$lineId,$bankId]);
            $this->audit('matched','bank_line',$bankId,['ledger_line'=>$lineId]);
        });
    }

    public function reconcile(int $id): void
    {
        $this->transaction(function () use ($id) {
            $s=$this->query('SELECT * FROM cdb_acc_statements WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (!$s) throw new DomainException('Statement not found.');
            if ($s['status']==='completed') return;
            $this->query('SELECT id FROM cdb_acc_accounts WHERE id=? FOR UPDATE',[$s['account_id']]);
            $rows=$this->query('SELECT * FROM cdb_acc_bank_lines WHERE account_id=? AND value_date BETWEEN ? AND ? FOR UPDATE',
                [$s['account_id'],$s['start_date'],$s['end_date']])->fetchAll(PDO::FETCH_ASSOC);
            $movement=0;
            foreach ($rows as $r) {
                if ($r['state']==='ignored') continue;
                if ($r['state']!=='matched') throw new DomainException('Match or explicitly ignore every bank line first.');
                $movement+=(int)$r['amount'];
            }
            if ((int)$s['opening']+$movement!==(int)$s['closing']) throw new DomainException('Opening balance plus matched movements does not equal closing balance.');
            $previous=$this->query("SELECT closing FROM cdb_acc_statements WHERE account_id=? AND status='completed' AND end_date<? ORDER BY end_date DESC LIMIT 1",
                [$s['account_id'],$s['start_date']])->fetchColumn();
            if ($previous!==false && (int)$previous!==(int)$s['opening']) throw new DomainException('Opening balance must agree with the previous reconciled statement.');
            $ledger=$this->query("SELECT COALESCE(SUM(l.debit-l.credit),0) balance,
                COALESCE(SUM(CASE WHEN b.id IS NULL THEN l.debit-l.credit ELSE 0 END),0) outstanding
                FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id
                LEFT JOIN cdb_acc_bank_lines b ON b.matched_line=l.id AND b.state='matched' AND b.value_date<=?
                WHERE l.account_id=? AND j.status='posted' AND j.entry_date<=?",
                [$s['end_date'],$s['account_id'],$s['end_date']])->fetch(PDO::FETCH_ASSOC);
            if ((int)$ledger['balance']-(int)$ledger['outstanding']!==(int)$s['closing']) {
                throw new DomainException('The ledger adjusted for outstanding transactions does not equal the bank closing balance. Check the opening balance and matches.');
            }
            $this->query("INSERT INTO cdb_acc_reconciliation_lines(statement_id,ledger_line_id,state)
                SELECT ?,l.id,CASE WHEN b.id IS NULL THEN 'outstanding' ELSE 'cleared' END
                FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id
                LEFT JOIN cdb_acc_bank_lines b ON b.matched_line=l.id AND b.state='matched' AND b.value_date<=?
                WHERE l.account_id=? AND j.status='posted' AND j.entry_date<=?",[$id,$s['end_date'],$s['account_id'],$s['end_date']]);
            $this->query("UPDATE cdb_acc_statements SET status='completed',completed_by=?,completed_at=NOW() WHERE id=?",[$this->actor,$id]);
            $this->audit('reconciled','statement',$id,['opening'=>$s['opening'],'closing'=>$s['closing'],'movement'=>$movement]);
        });
    }
}
