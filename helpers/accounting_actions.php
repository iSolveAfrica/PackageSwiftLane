<?php
function acc_text(array $v,string $key,int $max=500,string $default=''): string
{
    $value=$v[$key]??$default;
    if (!is_string($value) || strlen($value)>$max) throw new DomainException('Invalid '.$key.'.');
    return trim($value);
}
function acc_id(array $v,string $key): int
{
    $value=$v[$key]??'0';
    if ($value==='') return 0;
    if (!is_scalar($value) || !ctype_digit((string)$value)) throw new DomainException('Invalid '.$key.'.');
    return (int)$value;
}
function acc_signed(string $value): int
{
    if (!preg_match('/^-?(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/D',$value)) throw new DomainException('Enter a valid signed amount.');
    return sl_accountingMinor(str_starts_with($value,'-')?substr($value,1):$value)*(str_starts_with($value,'-')?-1:1);
}
function acc_csv(string $csv,array $columns): array
{
    $handle=fopen('php://temp','r+');
    try {
        fwrite($handle,preg_replace('/^\xEF\xBB\xBF/','',$csv));rewind($handle);
        if (fgetcsv($handle,0,',','"','')!==$columns) throw new DomainException('CSV headers must be '.implode(',',$columns).'.');
        $rows=[];
        while (($row=fgetcsv($handle,0,',','"',''))!==false) {
            if ($row===[null]) continue;
            if (count($row)!==count($columns)) throw new DomainException('CSV row '.(count($rows)+2).' has an incorrect number of columns.');
            $rows[]=array_combine($columns,$row);
            if (count($rows)>2000) throw new DomainException('Import at most 2,000 rows at a time.');
        }
        if (!$rows) throw new DomainException('Add at least one CSV data row.');
        return $rows;
    } finally { fclose($handle); }
}
function acc_actionPermission(string $action): string
{
    $permissions=[
        'accounts_import'=>'accounting_settings','budget_import'=>'accounting_prepare','expenses_import'=>'accounting_prepare',
        'mapping'=>'accounting_settings','detail_type_add'=>'accounting_settings','detail_type_delete'=>'accounting_settings','plaid'=>'accounting_settings','is_mod'=>'accounting_settings','is_mod_reset'=>'accounting_settings','rebill_mark'=>'accounting_prepare','rebill_unmark'=>'accounting_prepare','rebill_run'=>'accounting_post','account_edit'=>'accounting_settings','account'=>'accounting_settings','settings'=>'accounting_settings','budget'=>'accounting_prepare',
        'document'=>'accounting_prepare','document_edit'=>'accounting_prepare','document_cancel'=>'accounting_prepare',
        'bill_payment_void'=>'accounting_post','document_void'=>'accounting_post','check_void'=>'accounting_post','journal_cancel'=>'accounting_prepare',
        'journal'=>'accounting_prepare','post'=>'accounting_post',
        'reverse'=>'accounting_post','approve'=>'accounting_post','pay'=>'accounting_post',
        'transfer'=>'accounting_post','register'=>'accounting_post','check'=>'accounting_post','sync'=>'accounting_post',
        'rule_auto'=>'accounting_post','bank_add'=>'accounting_bank','rule_toggle'=>'accounting_bank','bank_import'=>'accounting_bank','bank_edit'=>'accounting_bank','bank_delete'=>'accounting_bank',
        'bank_ignore'=>'accounting_bank','bank_verify'=>'accounting_bank','bank_match'=>'accounting_bank','bank_unmatch'=>'accounting_bank',
        'bank_void'=>'accounting_post','bank_map'=>'accounting_post','rule'=>'accounting_bank','statement'=>'accounting_bank','reconcile'=>'accounting_bank',
    ];
    if (!isset($permissions[$action])) throw new DomainException('Unknown accounting action.');
    return $permissions[$action];
}
function acc_dispatch(SwiftAccounting $s,string $action,array $v): string
{
    if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO) throw new DomainException('Accounting changes are disabled in demo mode.');
    $id=acc_id($v,'id');
    $key=acc_text($v,'request_key',64);
    if (!preg_match('/^[a-f0-9]{32,64}$/D',$key)) throw new DomainException('Reload the form and try again.');
    return $s->transaction(function () use ($s,$action,$v,$id,$key) {
        switch ($action) {
            case 'accounts_import':
                $rows=acc_csv(acc_text($v,'csv',500000),['code','name','type','detail_type','bank_name','bank_number']);
                foreach ($rows as $r) {
                    $saved=$s->query('SELECT * FROM cdb_acc_accounts WHERE code=?',[$r['code']])->fetch(PDO::FETCH_ASSOC);
                    if ($saved) {
                        foreach ($r as $field=>$value) if ($saved[$field]!==$value) throw new DomainException('Account '.$r['code'].' already exists with different details.');
                        continue;
                    }
                    acc_dispatch($s,'account',$r+['request_key'=>$key]);
                }
                return count($rows).' account rows processed.';
            case 'budget_import':
                $rows=acc_csv(acc_text($v,'csv',500000),['account_code','year','month','amount']);
                foreach ($rows as $r) {
                    acc_dispatch($s,'budget',['request_key'=>$key,'account'=>(string)$s->code($r['account_code']),
                        'year'=>$r['year'],'month'=>$r['month'],'amount'=>$r['amount']]);
                }
                return count($rows).' budget rows saved.';
            case 'expenses_import':
                $rows=acc_csv(acc_text($v,'csv',500000),['reference','payee','date','due_date','description','amount','currency','account_code','bank_code']);
                foreach ($rows as $r) {
                    if (trim($r['reference'])==='' || strlen($r['reference'])>160) throw new DomainException('Each imported expense needs a unique reference of at most 160 characters.');
                    $s->document(['key'=>hash('sha256','expense-import:'.$r['reference']),'kind'=>'expense',
                        'party'=>acc_text($r,'payee',160),'date'=>$r['date'],'due'=>$r['due_date'],'description'=>acc_text($r,'description'),
                        'amount'=>$r['amount'],'currency'=>$r['currency'],'account'=>$s->code($r['account_code']),'bank'=>$s->code($r['bank_code'])]);
                }
                return count($rows).' expense rows prepared for approval. References prevent duplicate imports.';
            case 'account':
                $type=acc_text($v,'type',20);
                if (!in_array($type,['asset','liability','equity','income','expense'],true)) throw new DomainException('Choose a valid account type.');
                $code=acc_text($v,'code',30);$name=acc_text($v,'name',160);$detail=acc_text($v,'detail_type',80);
                if ($code==='' || $name==='') throw new DomainException('Account code and name are required.');
                if (in_array($detail,['bank','cash'],true) && $type!=='asset') throw new DomainException('Bank and cash accounts must be assets.');
                $s->query('INSERT INTO cdb_acc_accounts(code,name,type,detail_type,bank_name,bank_number,created_by,created_at) VALUES(?,?,?,?,?,?,?,NOW())',
                    [$code,$name,$type,$detail,acc_text($v,'bank_name',160),acc_text($v,'bank_number',80),$s->actor]);
                $s->audit('created','account',$s->db->lastInsertId());
                return 'Account created.';
            case 'account_edit':
                $old=$s->query('SELECT * FROM cdb_acc_accounts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$old) throw new DomainException('Account not found.');
                $name=acc_text($v,'name',160);$bankName=acc_text($v,'bank_name',160);$bankNumber=acc_text($v,'bank_number',80);
                $active=acc_id($v,'active');
                if ($name==='' || !in_array($active,[0,1],true)) throw new DomainException('Provide a name and account status.');
                if (!$active) {
                    if (in_array($old['code'],['1000','1010','1100','1500','2000','2100','3000','4000','4010','4090','5000','5100'],true)) throw new DomainException('Required control accounts must remain active.');
                    $balance=$s->query("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.status='posted'",[$id])->fetchColumn();
                    if ((int)$balance!==0 || $s->query("SELECT l.id FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.status='draft' LIMIT 1",[$id])->fetchColumn()) throw new DomainException('Clear this account balance and draft journals before deactivating it.');
                    if ($s->query('SELECT source_code FROM cdb_acc_posting_maps WHERE account_id=?',[$id])->fetchColumn()) throw new DomainException('Change this account source mappings before deactivating it.');
                }
                $verified=$old['bank_name']===$bankName && $old['bank_number']===$bankNumber;
                $s->query('UPDATE cdb_acc_accounts SET name=?,bank_name=?,bank_number=?,active=?,verified_at=?,verified_by=? WHERE id=?',[$name,$bankName,$bankNumber,$active,$verified?$old['verified_at']:null,$verified?$old['verified_by']:null,$id]);
                $s->audit('updated','account',$id,['before'=>$old]);return 'Account updated. Historical account classification is preserved.';
            case 'mapping':
                $source=acc_text($v,'source_code',30);
                $requirements=['1000'=>['asset','cash'],'1010'=>['asset','bank'],'1100'=>['asset','receivable'],
                    '4000'=>['income',null],'4010'=>['income',null],'4090'=>['expense',null]];
                if (!isset($requirements[$source])) throw new DomainException('Choose an available source mapping.');
                $account=$s->account(acc_id($v,'account'),$requirements[$source][1]);
                if ($account['type']!==$requirements[$source][0]) throw new DomainException('Choose an account of the required type.');
                $reason=acc_text($v,'reason');
                if ($reason==='') throw new DomainException('Enter a mapping change reason.');
                $before=$s->query('SELECT account_id FROM cdb_acc_posting_maps WHERE source_code=?',[$source])->fetchColumn();
                $s->query('UPDATE cdb_acc_posting_maps SET account_id=? WHERE source_code=?',[$account['id'],$source]);
                $s->audit('mapped','source',$source,['before'=>$before,'account'=>$account['id'],'reason'=>$reason]);
                return 'Mapping saved. Synchronize sources to post any reclassification adjustments.';
            case 'detail_type_add':
                $type=acc_text($v,'type',20);$name=strtolower(preg_replace('/[^a-z0-9_ ]/i','',acc_text($v,'name',80)));
                $name=str_replace(' ','_',trim($name));
                if (!in_array($type,['asset','liability','equity','income','expense'],true) || $name==='') throw new DomainException('Choose an account type and enter a detail type name (letters, numbers, underscores).');
                $s->query('INSERT IGNORE INTO cdb_acc_detail_types(type,name,created_by,created_at) VALUES(?,?,?,NOW())',[$type,$name,$s->actor]);
                $s->audit('detail_type_added','detail_type',$type.':'.$name,[]);
                return 'Detail type "'.$name.'" added to '.$type.' accounts.';
            case 'detail_type_delete':
                $row=$s->query('SELECT * FROM cdb_acc_detail_types WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$row) throw new DomainException('That detail type no longer exists.');
                $used=(int)$s->query('SELECT COUNT(*) FROM cdb_acc_accounts WHERE type=? AND detail_type=?',[$row['type'],$row['name']])->fetchColumn();
                if ($used) throw new DomainException('Detail type "'.$row['name'].'" is used by '.$used.' account(s); change those accounts first.');
                $s->query('DELETE FROM cdb_acc_detail_types WHERE id=?',[$id]);
                $s->audit('detail_type_deleted','detail_type',$id,$row);
                return 'Detail type removed.';
            case 'plaid':
                $env=acc_text($v,'plaid_env',10);$client=acc_text($v,'plaid_client_id',80);
                if (!in_array($env,['sandbox','live'],true)) throw new DomainException('Choose Sandbox or Live.');
                if ($client!=='' && !preg_match('/^[A-Za-z0-9]{8,64}$/',$client)) throw new DomainException('A Plaid client ID is 8-64 letters and numbers.');
                $reason=acc_text($v,'reason');if ($reason==='') throw new DomainException('Enter a reason for the change.');
                $before=['env'=>acc_kv($s,'plaid_env'),'client'=>acc_kv($s,'plaid_client_id')];
                foreach (['plaid_env'=>$env,'plaid_client_id'=>$client] as $k=>$val) $s->query('INSERT INTO cdb_acc_kv(k,v,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE v=VALUES(v),updated_by=VALUES(updated_by),updated_at=NOW()',[$k,$val,$s->actor]);
                $s->audit('plaid','settings','plaid',['before'=>$before,'env'=>$env,'client'=>$client,'reason'=>$reason]);
                return 'Plaid environment saved ('.$env.'). The secret is read from the server environment variable PLAID_SECRET.';
            case 'is_mod':
                $account=acc_id($v,'account');
                $type=$s->query('SELECT type FROM cdb_acc_accounts WHERE id=?',[$account])->fetchColumn();
                if (!in_array($type,['income','expense'],true)) throw new DomainException('Choose an income or expense account.');
                $label=acc_text($v,'label',160);$grp=acc_text($v,'grp',80);$sortRaw=acc_text($v,'sort',6,'0');if($sortRaw!==''&&!preg_match('/^-?\d{1,4}$/',$sortRaw))throw new DomainException('Order must be a whole number.');$sort=(int)$sortRaw;$active=!empty($v['active'])?1:0;
                $s->query('INSERT INTO cdb_acc_is_mods(account_id,label,grp,sort,active,updated_by,updated_at) VALUES(?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE label=VALUES(label),grp=VALUES(grp),sort=VALUES(sort),active=VALUES(active),updated_by=VALUES(updated_by),updated_at=NOW()',[$account,$label,$grp,$sort,$active,$s->actor]);
                $s->audit('is_mod','account',$account,['label'=>$label,'group'=>$grp,'sort'=>$sort,'active'=>$active]);
                return 'Income statement line saved. Profit and loss reports now show it this way; amounts are unchanged.';
            case 'is_mod_reset':
                $reason=acc_text($v,'reason');if ($reason==='') throw new DomainException('Enter a reason for the reset.');
                $n=(int)$s->query('SELECT COUNT(*) FROM cdb_acc_is_mods')->fetchColumn();
                $s->query('DELETE FROM cdb_acc_is_mods');
                $s->audit('is_mod_reset','settings','income_statement',['removed'=>$n,'reason'=>$reason]);
                return 'Income statement modification reset; reports use the chart of accounts names again.';
            case 'rebill_mark':
                $doc=$s->query("SELECT * FROM cdb_acc_documents WHERE id=? AND kind='expense'",[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$doc) throw new DomainException('Choose an expense document.');
                if ($doc['status']!=='posted') throw new DomainException('Approve the expense before marking it billable.');
                $cust=acc_id($v,'customer');
                if (!$cust || !$s->query('SELECT 1 FROM cdb_users WHERE id=? AND userlevel=1',[$cust])->fetchColumn()) throw new DomainException('Choose a customer.');
                $old=$s->query('SELECT * FROM cdb_acc_rebill WHERE document_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if ($old && $old['status']==='billed') throw new DomainException('This expense was already billed on run '.$old['billed_run'].'; it cannot be billed again.');
                $s->query('INSERT INTO cdb_acc_rebill(document_id,customer_id,status,marked_by,marked_at) VALUES(?,?,\'eligible\',?,NOW()) ON DUPLICATE KEY UPDATE customer_id=VALUES(customer_id),marked_by=VALUES(marked_by),marked_at=NOW()',[$id,$cust,$s->actor]);
                $s->audit('rebill_marked','document',$id,['customer'=>$cust,'before'=>$old]);
                return 'Expense marked billable to the customer. It will be included in the next billing run.';
            case 'rebill_unmark':
                $old=$s->query('SELECT * FROM cdb_acc_rebill WHERE document_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$old) throw new DomainException('That expense is not marked billable.');
                if ($old['status']==='billed') throw new DomainException('A billed expense cannot be unmarked; reverse its journal instead.');
                $s->query('DELETE FROM cdb_acc_rebill WHERE document_id=?',[$id]);
                $s->audit('rebill_unmarked','document',$id,$old);
                return 'Expense is no longer billable.';
            case 'rebill_run':
                $date=sl_accountingDate(acc_text($v,'date',10,date('Y-m-d')));
                $run='RB-'.date('Ymd-His');
                $rows=acc_rebillSelect($s->query("SELECT r.*,d.amount,d.expense_account,d.description,d.party FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id WHERE r.status='eligible' FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC));
                if (!$rows) return 'Nothing to bill: every billable expense has already been billed.';
                $receivable=$s->code('1100');$n=0;$total=0;
                foreach ($rows as $r) {
                    $jid=$s->journal($date,'Rebill expense #'.$r['document_id'].' to customer: '.mb_substr((string)$r['description'],0,200),[
                        ['account'=>$receivable,'debit'=>(int)$r['amount'],'party'=>(int)$r['customer_id'],'memo'=>'Rebilled expense'],
                        ['account'=>(int)$r['expense_account'],'credit'=>(int)$r['amount'],'memo'=>'Expense recovered from customer'],
                    ],'rebill:'.$r['document_id'],true);
                    $s->query("UPDATE cdb_acc_rebill SET status='billed',journal_id=?,billed_run=?,billed_by=?,billed_at=NOW() WHERE document_id=? AND status='eligible'",[$jid,$run,$s->actor,$r['document_id']]);
                    $n++;$total+=(int)$r['amount'];
                }
                $s->audit('rebill_run','rebill',$run,['lines'=>$n,'total_minor'=>$total]);
                return 'Billing run '.$run.': '.$n.' expense(s) billed to customers, '.acc_money($total).' added to receivables.';
            case 'settings':
                $closed=acc_text($v,'closed_through',10);
                if ($closed!=='') sl_accountingDate($closed);
                $month=acc_id($v,'fiscal_month');
                if ($month<1 || $month>12 || $closed>date('Y-m-d')) throw new DomainException('Choose a valid fiscal month and closing date.');
                $reason=acc_text($v,'reason');
                if ($reason==='') throw new DomainException('A reason is required for changes to accounting settings.');
                $old=$s->query('SELECT * FROM cdb_acc_settings WHERE id=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
                $s->query('UPDATE cdb_acc_settings SET closed_through=?,fiscal_month=?,updated_by=?,updated_at=NOW() WHERE id=1',[$closed?:null,$month,$s->actor]);
                $s->audit('settings','accounting',1,['before'=>$old,'reason'=>$reason,'closed_through'=>$closed,'fiscal_month'=>$month]);
                return 'Accounting settings saved.';
            case 'journal':
                $lines=[];$sourceDebit=0;$sourceCredit=0;
                $accounts=$v['account']??[];$debits=$v['debit']??[];$credits=$v['credit']??[];
                if (!is_array($accounts) || !is_array($debits) || !is_array($credits) || count($accounts)>100) throw new DomainException('Invalid journal lines.');
                $currency=acc_text($v,'currency',3,'GHS');
                $priorJournal=$s->query('SELECT currency,exchange_rate FROM cdb_acc_journals WHERE source_key=?',['manual:'.$key])->fetch(PDO::FETCH_ASSOC);
                $rate=$priorJournal && $priorJournal['currency']===$currency?$priorJournal['exchange_rate']:$s->money('0',$currency)['rate'];
                foreach ($accounts as $i=>$account) {
                    if (!ctype_digit((string)$account) || !is_string($debits[$i]??null) || !is_string($credits[$i]??null)) throw new DomainException('Invalid journal line.');
                    $d=sl_accountingMinor($debits[$i]?:'0');$c=sl_accountingMinor($credits[$i]?:'0');
                    if ($d===0 && $c===0) continue;
                    if ($d>0 && $c>0) throw new DomainException('Use a debit or a credit on each line.');
                    $sourceDebit+=$d;$sourceCredit+=$c;
                    $activity=acc_text($v,'activity',16,'operating');
                    if (!in_array($activity,['operating','investing','financing'],true)) throw new DomainException('Choose a cash flow activity.');
                    $lines[]=['_side'=>$d>0?'debit':'credit','account'=>(int)$account,'debit'=>sl_accountingConvert($d,$rate),'credit'=>sl_accountingConvert($c,$rate),
                        'source_minor'=>$d+$c,'tax_code'=>$s->account((int)$account)['detail_type']==='tax'?acc_text($v,'tax_code',40):'','party'=>acc_id($v,'party_id')?:null,'activity'=>$activity];
                }
                if ($sourceDebit!==$sourceCredit || $sourceDebit===0) throw new DomainException('Source currency debits and credits must balance.');
                // Largest-remainder allocation keeps converted debit and credit totals equal.
                $total=sl_accountingConvert($sourceDebit,$rate);
                $rateParts=explode('.',$rate);
                $scaled=(int)$rateParts[0]*10000+(int)str_pad($rateParts[1]??'',4,'0');
                foreach (['debit','credit'] as $side) {
                    $sum=0;$remainders=[];
                    foreach ($lines as $i=>$line) {
                        if ($line['_side']!==$side) continue;
                        $product=$line['source_minor']*$scaled;
                        $lines[$i][$side]=intdiv($product,10000);
                        $sum+=$lines[$i][$side];$remainders[$i]=$product%10000;
                    }
                    arsort($remainders,SORT_NUMERIC);
                    $remaining=$total-$sum;
                    foreach ($remainders as $i=>$unused) {
                        if ($remaining<=0) break;
                        $lines[$i][$side]++;$remaining--;
                    }
                    if ($remaining!==0) throw new DomainException('Unable to allocate conversion rounding.');
                }
                $lines=array_values(array_filter($lines,fn($line)=>$line['debit']+$line['credit']>0));
                $s->journal(acc_text($v,'date',10),acc_text($v,'description'),$lines,'manual:'.$key,false,$currency,$rate);
                return 'Balanced draft journal saved. An authorized poster can post it.';
            case 'post': $s->post($id); return 'Journal posted.';
            case 'reverse':
                $reason=acc_text($v,'reason');
                if ($reason==='') throw new DomainException('Enter a reversal reason.');
                $s->reverse($id,acc_text($v,'date',10),$reason);return 'Reversing journal posted.';
            case 'document':
            case 'document_edit':
                $s->document(['id'=>$action==='document_edit'?$id:0,'kind'=>acc_text($v,'kind',12),'party'=>acc_text($v,'party',160),'date'=>acc_text($v,'date',10),
                    'due'=>acc_text($v,'due',10),'description'=>acc_text($v,'description'),'amount'=>acc_text($v,'amount',30),
                    'currency'=>acc_text($v,'currency',3),'account'=>acc_id($v,'account'),'bank'=>acc_id($v,'bank'),'key'=>$key]);
                return 'Document saved for approval.';
            case 'document_cancel':
            case 'journal_cancel':
                $table=$action==='document_cancel'?'cdb_acc_documents':'cdb_acc_journals';
                $row=$s->query('SELECT * FROM '.$table.' WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$row || $row['status']!=='draft') throw new DomainException('Only drafts can be cancelled.');
                $reason=acc_text($v,'reason');
                if ($reason==='') throw new DomainException('Enter a cancellation reason.');
                $s->openDate($row[$action==='document_cancel'?'document_date':'entry_date']);
                $s->query("UPDATE ".$table." SET status='void' WHERE id=?",[$id]);
                $s->audit('cancelled',$action==='document_cancel'?'document':'journal',$id,['reason'=>$reason]);
                return 'Draft cancelled. Its history remains in the audit trail.';
            case 'bill_payment_void':
                $s->voidBillPayment($id,acc_text($v,'date',10),acc_text($v,'reason'));return 'Bill payment voided and the supplier balance restored.';
            case 'document_void':
                $s->voidDocument($id,acc_text($v,'date',10),acc_text($v,'reason'));return 'Document voided with a linked correcting journal.';
            case 'check_void':
                $check=$s->query('SELECT * FROM cdb_acc_checks WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$check) throw new DomainException('Check not found.');
                $s->sourceReversal((int)$check['journal_id'],acc_text($v,'date',10),acc_text($v,'reason'),'check-void:'.$id);
                $s->audit('voided','check',$id,['reason'=>acc_text($v,'reason')]);return 'Check voided with a linked correcting journal.';
            case 'approve': $s->approveDocument($id);return 'Document approved and posted.';
            case 'pay':
                $s->payBill($id,acc_id($v,'bank'),acc_text($v,'amount',30),acc_text($v,'date',10),$key);
                return 'Bill payment posted.';
            case 'sync':
                $result=$s->syncSources();$s->query('UPDATE cdb_acc_settings SET auto_sync=1 WHERE id=1');$s->query('DELETE FROM cdb_acc_sync_queue');return $result['journals'].' source journals or adjustments posted. Repeated synchronization is safe.';
            case 'transfer':
            case 'register':
            case 'check':
                $bank=acc_id($v,'bank');$s->account($bank,'bank|cash');
                $other=acc_id($v,'account');$s->account($other);
                if ($bank===$other) throw new DomainException('Choose two different accounts.');
                if ($action==='transfer') $s->account($other,'bank|cash');
                $money=$s->money(acc_text($v,'amount',30),'GHS');
                if ($money['ghs']<=0) throw new DomainException('Enter a positive amount.');
                $incoming=$action==='register' && acc_text($v,'direction',10)==='receive';
                $date=acc_text($v,'date',10);$description=acc_text($v,'description');
                $lines=[['account'=>$bank,'debit'=>$incoming?$money['ghs']:0,'credit'=>$incoming?0:$money['ghs']],
                    ['account'=>$other,'debit'=>$incoming?0:$money['ghs'],'credit'=>$incoming?$money['ghs']:0]];
                $journal=$s->journal($date,$description,$lines,($action==='check'?'check:':'manual:').$key,true);
                if ($action==='check') {
                    $existingCheck=$s->query('SELECT * FROM cdb_acc_checks WHERE journal_id=?',[$journal])->fetch(PDO::FETCH_ASSOC);
                    if ($existingCheck) {
                        if ($existingCheck['number']!==acc_text($v,'number',50) || $existingCheck['payee']!==acc_text($v,'payee',160)) throw new DomainException('This check request was already saved with different values.');
                        return 'Check already recorded.';
                    }
                    $number=acc_text($v,'number',50);$payee=acc_text($v,'payee',160);
                    if ($number==='' || $payee==='') throw new DomainException('Check number and payee are required.');
                    $s->query('INSERT INTO cdb_acc_checks(bank_account,number,payee,amount,check_date,journal_id,memo,created_by) VALUES(?,?,?,?,?,?,?,?)',
                        [$bank,$number,$payee,$money['ghs'],$date,$journal,$description,$s->actor]);
                }
                return 'Transaction posted to both accounts.';
            case 'bank_add':
                return $s->importBank(acc_id($v,'bank'),[['date'=>acc_text($v,'date',10),
                    'reference'=>acc_text($v,'reference',160),'description'=>acc_text($v,'description'),
                    'amount'=>acc_text($v,'amount',30)]]).' bank transaction added.';
            case 'bank_import':
                $rows=acc_csv(acc_text($v,'csv',500000),['date','reference','description','amount']);
                return $s->importBank(acc_id($v,'bank'),$rows).' bank lines imported.';
            case 'bank_edit':
            case 'bank_delete':
            case 'bank_ignore':
                $line=$s->query('SELECT * FROM cdb_acc_bank_lines WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$line || !in_array($line['state'],['unmatched','ignored'],true)) throw new DomainException('Only unmatched or ignored bank lines can be edited.');
                $closed=$s->query("SELECT id FROM cdb_acc_statements WHERE account_id=? AND status='completed' AND ? BETWEEN start_date AND end_date",[$line['account_id'],$line['value_date']])->fetchColumn();
                if ($closed) throw new DomainException('This line belongs to a completed reconciliation.');
                if ($s->bankCategoryJournal($id)) throw new DomainException('Void this bank line category posting before editing, ignoring or deleting its feed record.');
                if ($action==='bank_delete') $s->query('DELETE FROM cdb_acc_bank_lines WHERE id=?',[$id]);
                elseif ($action==='bank_ignore') $s->query("UPDATE cdb_acc_bank_lines SET state=? WHERE id=?",[$line['state']==='ignored'?'unmatched':'ignored',$id]);
                else {
                    $description=acc_text($v,'description');
                    $date=acc_text($v,'date',10,$line['value_date']);sl_accountingDate($date);
                    $reference=acc_text($v,'reference',160,$line['reference']);
                    $amount=isset($v['amount'])?acc_signed(acc_text($v,'amount',30)):(int)$line['amount'];
                    if (!$amount || $reference==='') throw new DomainException('Reference and nonzero amount are required.');
                    if ($s->query("SELECT id FROM cdb_acc_statements WHERE account_id=? AND status='completed' AND ? BETWEEN start_date AND end_date",[$line['account_id'],$date])->fetchColumn()) throw new DomainException('The new date is already reconciled.');
                    $s->query('UPDATE cdb_acc_bank_lines SET description=?,value_date=?,reference=?,amount=?,suggested_account=NULL WHERE id=?',[$description,$date,$reference,$amount,$id]);
                }
                $s->audit($action,'bank_line',$id,['before'=>$line]);
                return 'Bank transaction updated.';
            case 'bank_verify':
                $s->account($id,'bank|cash');$reason=acc_text($v,'reason');
                if ($reason==='') throw new DomainException('Describe the statement or bank evidence used to verify this account.');
                $s->query('UPDATE cdb_acc_accounts SET verified_at=NOW(),verified_by=? WHERE id=?',[$s->actor,$id]);
                $s->audit('verified','bank',$id,['evidence'=>$reason]);return 'Manual account verification recorded.';
            case 'bank_match': $s->matchBank($id,acc_id($v,'line'));return 'Bank transaction matched.';
            case 'bank_unmatch':
                $row=$s->query('SELECT * FROM cdb_acc_bank_lines WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$row || $row['state']!=='matched') throw new DomainException('Choose a matched bank transaction.');
                if ($s->query("SELECT id FROM cdb_acc_statements WHERE account_id=? AND status='completed' AND ? BETWEEN start_date AND end_date",[$row['account_id'],$row['value_date']])->fetchColumn()) throw new DomainException('Completed reconciliation matches cannot be changed.');
                $s->query("UPDATE cdb_acc_bank_lines SET matched_line=NULL,state='unmatched' WHERE id=?",[$id]);
                $s->audit('unmatched','bank_line',$id,['before'=>$row]);return 'Bank match removed. The ledger entry is retained.';
            case 'bank_void':
                $s->voidBankCategory($id,acc_text($v,'date',10),acc_text($v,'reason'));return 'Category posting voided. The bank line can be corrected and categorized again.';
            case 'bank_map':
                $s->categorizeBank($id,acc_id($v,'account'));return 'Bank line categorized, posted and matched.';
            case 'rule_auto':
                if (!$s->query('SELECT id FROM cdb_acc_rules WHERE id=?',[$id])->fetchColumn()) throw new DomainException('Rule not found.');
                $enabled=acc_id($v,'enabled');
                if (!in_array($enabled,[0,1],true)) throw new DomainException('Choose review or automatic posting.');
                $s->query('INSERT INTO cdb_acc_rule_automation(rule_id,enabled,authorized_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),authorized_by=VALUES(authorized_by)',[$id,$enabled,$s->actor]);
                $s->audit('automation','bank_rule',$id,['enabled'=>$enabled]);return 'Banking rule automation updated for future imports.';
            case 'rule_toggle':
                $rule=$s->query('SELECT * FROM cdb_acc_rules WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
                if (!$rule) throw new DomainException('Rule not found.');
                $s->query('UPDATE cdb_acc_rules SET active=? WHERE id=?',[(int)!$rule['active'],$id]);
                $s->audit('toggled','bank_rule',$id,['before'=>$rule]);return 'Rule updated.';
            case 'rule':
                $account=acc_id($v,'account');$s->account($account);
                $contains=acc_text($v,'contains_text',160);$direction=acc_text($v,'direction',8);
                if ($contains==='' || !in_array($direction,['deposit','withdraw'],true)) throw new DomainException('Enter matching text and direction.');
                $s->query('INSERT INTO cdb_acc_rules(contains_text,account_id,direction,priority) VALUES(?,?,?,?)',[$contains,$account,$direction,acc_id($v,'priority')]);
                $s->audit('created','bank_rule',$s->db->lastInsertId());return 'Rule saved. Future imports receive category suggestions.';
            case 'statement':
                $bank=acc_id($v,'bank');$s->account($bank,'bank|cash');
                $from=sl_accountingDate(acc_text($v,'start',10));$to=sl_accountingDate(acc_text($v,'end',10));
                if ($from>$to) throw new DomainException('Statement start must precede its end.');
                $s->query('SELECT id FROM cdb_acc_accounts WHERE id=? FOR UPDATE',[$bank]);
                if ($s->query('SELECT id FROM cdb_acc_statements WHERE account_id=? AND start_date<=? AND end_date>=?',[$bank,$to,$from])->fetchColumn()) throw new DomainException('Statement date ranges cannot overlap.');
                $s->query('INSERT INTO cdb_acc_statements(account_id,start_date,end_date,opening,closing,created_by) VALUES(?,?,?,?,?,?)',
                    [$bank,$from,$to,acc_signed(acc_text($v,'opening',30)),acc_signed(acc_text($v,'closing',30)),$s->actor]);
                $s->audit('created','statement',$s->db->lastInsertId());return 'Statement saved. Match its lines before completing reconciliation.';
            case 'reconcile': $s->reconcile($id);return 'Statement reconciled.';
            case 'budget':
                $account=acc_id($v,'account');$a=$s->account($account);
                if (!in_array($a['type'],['income','expense'],true)) throw new DomainException('Choose an income or expense account.');
                $year=acc_id($v,'year');$month=acc_id($v,'month');
                if ($year<2000 || $year>2100 || $month<1 || $month>12) throw new DomainException('Choose a valid year and month.');
                $amount=sl_accountingMinor(acc_text($v,'amount',30));
                if (acc_text($v,'use_history',1)==='1') {
                    $start=sprintf('%04d-%02d-01',$year-1,$month);$end=(new DateTimeImmutable($start))->format('Y-m-t');
                    $r=acc_financials($s,$start,$end,$account)[0];
                    $amount=max(0,((int)$r['debit']-(int)$r['credit'])*($a['type']==='income'?-1:1));
                }
                $s->query('INSERT INTO cdb_acc_budgets(account_id,year,month,amount,updated_by) VALUES(?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE amount=VALUES(amount),updated_by=VALUES(updated_by)',[$account,$year,$month,$amount,$s->actor]);
                $s->audit('saved','budget',$account,['year'=>$year,'month'=>$month,'amount'=>$amount]);return 'Budget saved.';
        }
        throw new DomainException('Unknown action.');
    });
}
