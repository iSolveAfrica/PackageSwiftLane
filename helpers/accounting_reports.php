<?php
function acc_pages(): array
{
    return ['dashboard'=>'Overview','banking'=>'Banking','transactions'=>'Transactions','bills'=>'Bills',
        'checks'=>'Checks','register'=>'Register','rules'=>'Banking rules','journals'=>'Journal entries',
        'transfers'=>'Transfers','accounts'=>'Chart of accounts','reconcile'=>'Reconcile','budgets'=>'Budgets',
        'reports'=>'Reports','expenses'=>'Expenses','settings'=>'Settings'];
}

function acc_reports(): array
{
    return [
        'balance_sheet'=>['Balance sheet','Business overview','balance'],
        'balance_comparison'=>['Balance sheet comparison','Business overview','balance_comparison'],
        'balance_detail'=>['Balance sheet detail','Business overview','balance_detail'],
        'balance_summary'=>['Balance sheet summary','Business overview','balance_summary'],
        'custom'=>['Custom summary','Business overview','custom'],
        'profit_percent'=>['Profit and loss as % of income','Business overview','profit_percent'],
        'profit_comparison'=>['Profit and loss comparison','Business overview','profit_comparison'],
        'profit_detail'=>['Profit and loss detail','Business overview','profit_detail'],
        'profit_ytd'=>['Profit and loss year-to-date comparison','Business overview','profit_ytd'],
        'profit_monthly'=>['Monthly profit and loss','Business overview','profit_monthly'],
        'profit_loss'=>['Profit and loss','Business overview','profit'],
        'cash_flows'=>['Statement of cash flows','Business overview','cash'],
        'equity'=>['Statement of changes in equity','Business overview','equity'],
        'bank_feed'=>['Bank transaction feed','Banking','bank_feed'],
        'draft_journals'=>['Draft journals','Bookkeeping','draft_journals'],
        'source_queue'=>['Source synchronization queue (current)','Bookkeeping','source_queue'],
        'account_list'=>['Account list','Bookkeeping','accounts'],
        'general_ledger'=>['General ledger','Bookkeeping','ledger'],
        'journal'=>['Journal','Bookkeeping','detail'],
        'account_history'=>['Account history','Bookkeeping','detail'],
        'recent'=>['Recent transactions','Bookkeeping','recent'],
        'transaction_account'=>['Transaction detail by account','Bookkeeping','detail'],
        'transaction_date'=>['Transaction list by date','Bookkeeping','detail'],
        'trial_balance'=>['Trial balance','Bookkeeping','trial'],
        'reconciliation_summary'=>['Reconciliation summary','Bookkeeping','reconciliation'],
        'reconciliation_detail'=>['Reconciliation detail','Bookkeeping','reconciliation_detail'],
        'tax_detail'=>['Tax detail','Sales tax','tax_detail'],
        'tax_liability'=>['Tax liability','Sales tax','tax'],
        'tax_summary'=>['Tax summary','Sales tax','tax_summary'],
        'deposits'=>['Deposit detail','Sales and customers','deposits'],
        'customer_income'=>['Income by customer','Sales and customers','customer'],
        'cheques'=>['Cheque detail','Expenses and suppliers','checks'],
        'budget_overview'=>['Budget overview','Budgets','budget'],
        'budget_actual'=>['Profit and loss budget vs actual','Budgets','budget'],
        'budget_performance'=>['Budget performance','Budgets','budget_performance'],
        'ar_summary'=>['Accounts receivable ageing summary','Receivables','ar_summary'],
        'ar_detail'=>['Accounts receivable ageing detail','Receivables','ar_detail'],
        'ap_summary'=>['Accounts payable ageing summary','Payables','ap_summary'],
        'ap_detail'=>['Accounts payable ageing detail','Payables','ap_detail'],
    ];
}

function acc_fiscalStart(SwiftAccounting $s,string $to): string
{
    $month=(int)$s->query('SELECT fiscal_month FROM cdb_acc_settings WHERE id=1')->fetchColumn();
    $year=(int)substr($to,0,4)-((int)substr($to,5,2)<$month?1:0);
    return sprintf('%04d-%02d-01',$year,$month);
}

function acc_previousYear(string $date): string
{
    $year=(int)substr($date,0,4)-1;$month=(int)substr($date,5,2);$day=(int)substr($date,8,2);
    $first=new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month));
    return sprintf('%04d-%02d-%02d',$year,$month,min($day,(int)$first->format('t')));
}

function acc_minor($value): int { return (int)round((float)$value*100); }
function acc_money(int $minor): string { require_once __DIR__.'/sl_money.php'; return sl_moneyFmt($minor/100,'GHS',2); }

function acc_financials(SwiftAccounting $s, string $from, string $to, int $account=0): array
{
    $sql="SELECT a.*,COALESCE(SUM(CASE WHEN j.entry_date<? THEN l.debit-l.credit ELSE 0 END),0) opening,
        COALESCE(SUM(CASE WHEN j.entry_date>=? THEN l.debit ELSE 0 END),0) debit,
        COALESCE(SUM(CASE WHEN j.entry_date>=? THEN l.credit ELSE 0 END),0) credit,
        COALESCE(SUM(l.debit-l.credit),0) closing
        FROM cdb_acc_accounts a
        LEFT JOIN (cdb_acc_lines l INNER JOIN cdb_acc_journals j ON j.id=l.journal_id AND j.status='posted' AND j.entry_date<=?)
          ON a.id=l.account_id";
    $values=[$from,$from,$from,$to];
    if ($account>0) {$sql.=' WHERE a.id=?';$values[]=$account;}
    $sql.=' GROUP BY a.id ORDER BY a.code';
    return $s->query($sql,$values)->fetchAll(PDO::FETCH_ASSOC);
}

function acc_dashboard(SwiftAccounting $s,string $from,string $to): array
{
    $accounts=acc_financials($s,$from,$to);
    $income=0; $expense=0; $cash=0; $banks=[];
    foreach ($accounts as $a) {
        $net=(int)$a['debit']-(int)$a['credit'];
        if ($a['type']==='income') $income-=$net;
        if ($a['type']==='expense') $expense+=$net;
        if (in_array($a['detail_type'],['bank','cash'],true)) {
            $cash+=(int)$a['closing'];
            $banks[]=$a;
        }
    }
    $monthly=$s->query("SELECT DATE_FORMAT(j.entry_date,'%Y-%m') month,
        SUM(CASE WHEN a.type='income' THEN l.credit-l.debit ELSE 0 END) income,
        SUM(CASE WHEN a.type='expense' THEN l.debit-l.credit ELSE 0 END) expense,
        SUM(CASE WHEN a.detail_type IN('bank','cash') THEN l.debit ELSE 0 END) cash_in,
        SUM(CASE WHEN a.detail_type IN('bank','cash') THEN l.credit ELSE 0 END) cash_out
        FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id
        JOIN cdb_acc_accounts a ON a.id=l.account_id
        WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ? GROUP BY month ORDER BY month",[$from,$to])->fetchAll(PDO::FETCH_ASSOC);
    $trend=[];$byMonth=array_column($monthly,null,'month');
    for ($d=new DateTimeImmutable(substr($from,0,7).'-01');$d->format('Y-m')<=substr($to,0,7);$d=$d->modify('+1 month')) {
        $month=$d->format('Y-m');
        $trend[]=$byMonth[$month]??['month'=>$month,'income'=>0,'expense'=>0,'cash_in'=>0,'cash_out'=>0];
    }
    $categories=$s->query("SELECT a.name,SUM(l.debit-l.credit) amount FROM cdb_acc_accounts a
        JOIN cdb_acc_lines l ON l.account_id=a.id JOIN cdb_acc_journals j ON j.id=l.journal_id
        WHERE a.type='expense' AND j.status='posted' AND j.entry_date BETWEEN ? AND ?
        GROUP BY a.id ORDER BY amount DESC",[$from,$to])->fetchAll(PDO::FETCH_ASSOC);
    $live=$s->query("SELECT COALESCE(SUM(amount_ghs),0) billed,COALESCE(SUM(discount_ghs),0) discounts,
        COALESCE(SUM(paid_ghs),0) received,
        COALESCE(SUM(GREATEST(0,amount_ghs-COALESCE(discount_ghs,0)-COALESCE(paid_ghs,0))),0) owing,
        COALESCE(SUM(GREATEST(0,COALESCE(paid_ghs,0)-GREATEST(0,amount_ghs-COALESCE(discount_ghs,0)))),0) credit
        FROM cdb_consolidate_customer_billing")->fetch(PDO::FETCH_ASSOC);
    $payable=(int)$s->query("SELECT COALESCE(SUM(amount-paid),0) FROM cdb_acc_documents WHERE kind='bill' AND status='posted'")->fetchColumn();
    $unmatched=(int)$s->query("SELECT COUNT(*) FROM cdb_acc_bank_lines WHERE state='unmatched'")->fetchColumn();
    $drafts=(int)$s->query("SELECT COUNT(*) FROM cdb_acc_journals WHERE status='draft'")->fetchColumn();
    return ['currency'=>'GHS','from'=>$from,'to'=>$to,'income'=>$income,'expense'=>$expense,'profit'=>$income-$expense,
        'cash'=>$cash,'banks'=>$banks,'trend'=>$trend,'categories'=>$categories,'live'=>$live,'payable'=>$payable,
        'unmatched'=>$unmatched,'drafts'=>$drafts];
}

function acc_report(SwiftAccounting $s,string $key,string $from,string $to,int $account=0): array
{
    $catalog=acc_reports();
    if (!isset($catalog[$key])) throw new DomainException('Choose an available report.');
    $kind=$catalog[$key][2];
    if ($key==='profit_ytd') $from=acc_fiscalStart($s,$to);
    $accounts=acc_financials($s,$from,$to,$account);
    $rows=[];
    if ($kind==='source_queue') return $s->query('SELECT consolidate_id Shipment,sender_id Customer,updated_at Updated,last_error Error FROM cdb_acc_sync_queue ORDER BY updated_at')->fetchAll(PDO::FETCH_ASSOC);
    if ($kind==='draft_journals') {
        $sql="SELECT j.id,j.entry_date,j.description,j.currency,j.exchange_rate,SUM(l.debit) amount FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id WHERE j.status='draft' AND j.entry_date BETWEEN ? AND ?";
        $params=[$from,$to];
        if ($account) {$sql.=' AND EXISTS(SELECT 1 FROM cdb_acc_lines x WHERE x.journal_id=j.id AND x.account_id=?)';$params[]=$account;}
        foreach ($s->query($sql.' GROUP BY j.id ORDER BY j.entry_date,j.id',$params)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[]=['Journal'=>$r['id'],'Date'=>$r['entry_date'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['amount']),'Source currency'=>$r['currency'],'Entry rate'=>$r['exchange_rate']];
        }
        return $rows;
    }
    if ($kind==='bank_feed') {
        $sql='SELECT b.*,a.name FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id WHERE b.value_date BETWEEN ? AND ?';
        $params=[$from,$to];if ($account) {$sql.=' AND b.account_id=?';$params[]=$account;}
        foreach ($s->query($sql.' ORDER BY b.value_date,b.id',$params)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[]=['ID'=>$r['id'],'Date'=>$r['value_date'],'Bank'=>$r['name'],'Reference'=>$r['reference'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['amount']),'Status'=>$r['state'],'Ledger line'=>$r['matched_line']??''];
        }
        return $rows;
    }
    if (in_array($kind,['balance','balance_comparison','balance_summary','balance_detail','profit','profit_percent','profit_comparison','profit_ytd','profit_detail','custom','accounts','ledger','trial','equity'],true)) {
        $previous=acc_financials($s,acc_previousYear($from),acc_previousYear($to),$account);
        $previous=array_column($previous,null,'id');
        $totalIncome=0;
        foreach ($accounts as $a) if ($a['type']==='income') $totalIncome+=(int)$a['credit']-(int)$a['debit'];
        foreach ($accounts as $a) {
            $profit=str_starts_with($kind,'profit');
            $balance=str_starts_with($kind,'balance');
            if ($profit && !in_array($a['type'],['income','expense'],true)) continue;
            if ($balance && !in_array($a['type'],['asset','liability','equity'],true)) continue;
            if ($kind==='equity' && $a['type']!=='equity') continue;
            $sign=in_array($a['type'],['liability','equity','income'],true)?-1:1;
            $amount=$sign*($profit?((int)$a['debit']-(int)$a['credit']):(int)$a['closing']);
            $row=['Code'=>$a['code'],'Account'=>$a['name'],'Type'=>$a['type']];
            if ($kind==='trial') {
                $row['Debit']=acc_money(max(0,(int)$a['closing']));
                $row['Credit']=acc_money(max(0,-(int)$a['closing']));
            } elseif (in_array($kind,['ledger','equity','custom'],true)) {
                $row['Opening']=acc_money($sign*(int)$a['opening']);
                $row['Debits']=acc_money((int)$a['debit']);$row['Credits']=acc_money((int)$a['credit']);$row['Closing']=acc_money($amount);
            } else {
                $row['Amount']=acc_money($amount);
            }
            if (str_contains($kind,'comparison') || $kind==='profit_ytd') {
                $p=$previous[$a['id']]??['closing'=>0,'debit'=>0,'credit'=>0];
                $prior=$sign*($profit?((int)$p['debit']-(int)$p['credit']):(int)$p['closing']);
                $row['Previous year']=acc_money($prior);$row['Change']=acc_money($amount-$prior);
            }
            if ($kind==='profit_percent') $row['% of income']=$totalIncome!==0?number_format(100*$amount/$totalIncome,2).'%':'—';
            $rows[]=$row;
        }
        if (str_starts_with($kind,'profit') && $kind!=='profit_detail') {
            $profit=0;
            foreach ($accounts as $a) if (in_array($a['type'],['income','expense'],true)) $profit+=(int)$a['credit']-(int)$a['debit'];
            $result=['Code'=>'','Account'=>'Net profit / loss','Type'=>'result','Amount'=>acc_money($profit)];
            if (in_array($kind,['profit_comparison','profit_ytd'],true)) {
                $prior=0;foreach ($previous as $a) if (in_array($a['type'],['income','expense'],true)) $prior+=(int)$a['credit']-(int)$a['debit'];
                $result['Previous year']=acc_money($prior);$result['Change']=acc_money($profit-$prior);
            }
            if ($kind==='profit_percent') $result['% of income']=$totalIncome?number_format(100*$profit/$totalIncome,2).'%':'—';
            $rows[]=$result;
        }
        if (str_starts_with($kind,'profit')) $rows=acc_applyIsMods($s,$rows,$accounts);
        if ($kind==='trial') {
            $debit=0;$credit=0;
            foreach ($accounts as $a) {$debit+=max(0,(int)$a['closing']);$credit+=max(0,-(int)$a['closing']);}
            $rows[]=['Code'=>'','Account'=>'Total','Type'=>'','Debit'=>acc_money($debit),'Credit'=>acc_money($credit)];
        }
        if (str_starts_with($kind,'balance')) {
            $earnings=(int)$s->query("SELECT COALESCE(SUM(l.credit-l.debit),0) FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id
                JOIN cdb_acc_accounts a ON a.id=l.account_id WHERE j.status='posted' AND j.entry_date<=? AND a.type IN('income','expense')",[$to])->fetchColumn();
            if (!$account) {
                $result=['Code'=>'','Account'=>'Accumulated earnings','Type'=>'equity','Amount'=>acc_money($earnings)];
                if ($kind==='balance_comparison') {
                    $prior=0;foreach ($previous as $a) if (in_array($a['type'],['income','expense'],true)) $prior-=(int)$a['closing'];
                    $result['Previous year']=acc_money($prior);$result['Change']=acc_money($earnings-$prior);
                }
                $rows[]=$result;
            }
        }
        if ($kind==='equity' && !$account) {
            $opening=0;$movement=0;
            foreach ($accounts as $a) if (in_array($a['type'],['income','expense'],true)) {
                $opening-=(int)$a['opening'];$movement+=(int)$a['credit']-(int)$a['debit'];
            }
            $rows[]=['Code'=>'','Account'=>'Accumulated earnings','Type'=>'equity','Opening'=>acc_money($opening),
                'Debits'=>acc_money(max(0,-$movement)),'Credits'=>acc_money(max(0,$movement)),'Closing'=>acc_money($opening+$movement)];
        }
        if ($kind==='balance_summary') {
            $totals=[];
            foreach ($accounts as $a) if (in_array($a['type'],['asset','liability','equity'],true)) $totals[$a['type']]=($totals[$a['type']]??0)+(int)$a['closing']*($a['type']==='asset'?1:-1);
            $totals['equity']=($totals['equity']??0)+($account?0:($earnings??0));
            $rows=[];foreach ($totals as $type=>$v) $rows[]=['Category'=>ucfirst($type),'Amount'=>acc_money($v)];
        }
        if (in_array($kind,['balance_detail','profit_detail','ledger'],true)) {
            $rows=array_merge($rows,acc_ledger_rows($s,$from,$to,$account,$kind==='profit_detail'?"a.type IN('income','expense')":($kind==='balance_detail'?"a.type IN('asset','liability','equity')":"1=1")));
        }
        return $rows;
    }
    if (in_array($kind,['detail','recent','tax_detail','deposits'],true)) {
        if ($kind==='recent') return acc_ledger_rows($s,$from,$to,$account,"j.entered_at >= DATE_SUB(NOW(), INTERVAL 4 DAY)");
        return acc_ledger_rows($s,$from,$to,$account,$kind==='tax_detail'?"(a.detail_type='tax' OR l.tax_code<>'')":($kind==='deposits'?"a.detail_type IN('bank','cash') AND l.debit>0":"1=1"));
    }
    if ($kind==='profit_monthly' || $kind==='cash') {
        if ($kind==='cash') {
            $data=$s->query("SELECT l.cash_activity activity, SUM(l.debit) incoming,SUM(l.credit) outgoing
                FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id
                WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ? AND a.detail_type IN('bank','cash')
                AND EXISTS(SELECT 1 FROM cdb_acc_lines other JOIN cdb_acc_accounts category ON category.id=other.account_id WHERE other.journal_id=j.id AND category.detail_type NOT IN('bank','cash')) GROUP BY l.cash_activity",[$from,$to])->fetchAll(PDO::FETCH_ASSOC);
            foreach ($data as $r) $rows[]=['Activity'=>$r['activity'],'Receipts'=>acc_money((int)$r['incoming']),'Payments'=>acc_money((int)$r['outgoing']),'Net'=>acc_money((int)$r['incoming']-(int)$r['outgoing'])];
        } else foreach (acc_dashboard($s,$from,$to)['trend'] as $r) $rows[]=['Month'=>$r['month'],'Income'=>acc_money((int)$r['income']),'Expenses'=>acc_money((int)$r['expense']),'Profit'=>acc_money((int)$r['income']-(int)$r['expense'])];
        return $rows;
    }
    if ($kind==='tax_summary') {
        $sql="SELECT COALESCE(NULLIF(l.tax_code,''),'Unassigned tax box') tax_box,
            SUM(CASE WHEN j.entry_date<? THEN l.credit-l.debit ELSE 0 END) opening,
            SUM(CASE WHEN j.entry_date>=? THEN l.credit ELSE 0 END) charged,
            SUM(CASE WHEN j.entry_date>=? THEN l.debit ELSE 0 END) adjusted,
            SUM(l.credit-l.debit) liability
            FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id
            WHERE j.status='posted' AND j.entry_date<=? AND a.detail_type='tax'";
        $params=[$from,$from,$from,$to];if ($account) {$sql.=' AND a.id=?';$params[]=$account;}
        foreach ($s->query($sql.' GROUP BY tax_box ORDER BY tax_box',$params)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $rows[]=['Tax box'=>$r['tax_box'],'Opening'=>acc_money((int)$r['opening']),'Charged'=>acc_money((int)$r['charged']),
                'Paid / adjusted'=>acc_money((int)$r['adjusted']),'Liability'=>acc_money((int)$r['liability'])];
        }
        return $rows;
    }
    if ($kind==='tax') {
        foreach ($accounts as $a) if ($a['detail_type']==='tax') $rows[]=['Account'=>$a['name'],'Opening'=>acc_money(-(int)$a['opening']),'Charged'=>acc_money((int)$a['credit']),'Paid / adjusted'=>acc_money((int)$a['debit']),'Liability'=>acc_money(-(int)$a['closing'])];
        return $rows;
    }
    if ($kind==='customer') {
        $data=$s->query("SELECT COALESCE(CONCAT(u.fname,' ',u.lname),'Unassigned') customer,
            SUM(CASE WHEN a.type='income' THEN l.credit-l.debit ELSE 0 END) income,
            SUM(CASE WHEN a.type='expense' THEN l.debit-l.credit ELSE 0 END) expenses
            FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id
            LEFT JOIN cdb_users u ON u.id=l.party_id WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ?
            AND a.type IN('income','expense') GROUP BY l.party_id,customer",[$from,$to])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($data as $r) $rows[]=['Customer'=>$r['customer'],'Income'=>acc_money((int)$r['income']),'Expenses'=>acc_money((int)$r['expenses']),'Net income'=>acc_money((int)$r['income']-(int)$r['expenses'])];
        return $rows;
    }
    if ($kind==='checks') {
        foreach ($s->query("SELECT c.*,a.name,v.id void_journal FROM cdb_acc_checks c JOIN cdb_acc_accounts a ON a.id=c.bank_account LEFT JOIN cdb_acc_journals v ON v.source_key=CONCAT('check-void:',c.id) WHERE check_date BETWEEN ? AND ? ORDER BY check_date,id",[$from,$to])->fetchAll(PDO::FETCH_ASSOC) as $r)
            $rows[]=['ID'=>$r['id'],'Date'=>$r['check_date'],'Check'=>$r['number'],'Payee'=>$r['payee'],'Bank'=>$r['name'],'Amount'=>acc_money((int)$r['amount']),'Journal'=>$r['journal_id'],'Status'=>$r['void_journal']?'Void':'Issued'];
        return $rows;
    }
    if (str_starts_with($kind,'reconciliation')) {
        if ($kind==='reconciliation') {
            $sql="SELECT st.*,a.name,
                COALESCE(SUM(CASE WHEN r.state='cleared' THEN l.debit-l.credit ELSE 0 END),0) cleared,
                COALESCE(SUM(CASE WHEN r.state='outstanding' THEN l.debit-l.credit ELSE 0 END),0) outstanding
                FROM cdb_acc_statements st JOIN cdb_acc_accounts a ON a.id=st.account_id
                LEFT JOIN cdb_acc_reconciliation_lines r ON r.statement_id=st.id LEFT JOIN cdb_acc_lines l ON l.id=r.ledger_line_id
                WHERE st.end_date BETWEEN ? AND ?";
            $args=[$from,$to];if ($account) {$sql.=' AND st.account_id=?';$args[]=$account;}
            foreach ($s->query($sql.' GROUP BY st.id ORDER BY st.end_date,st.id',$args)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $rows[]=['Statement'=>$r['id'],'Bank'=>$r['name'],'From'=>$r['start_date'],'To'=>$r['end_date'],
                    'Opening'=>acc_money((int)$r['opening']),'Closing'=>acc_money((int)$r['closing']),
                    'Cleared balance'=>acc_money((int)$r['cleared']),'Outstanding'=>acc_money((int)$r['outstanding']),
                    'Status'=>$r['status'],'Completed'=>$r['completed_at']??''];
            }
        } else {
            $sql="SELECT b.*,a.name FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id WHERE b.value_date BETWEEN ? AND ?";
            $args=[$from,$to];if ($account) {$sql.=' AND b.account_id=?';$args[]=$account;}
            foreach ($s->query($sql.' ORDER BY b.value_date,b.id',$args)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $rows[]=['Bank'=>$r['name'],'Date'=>$r['value_date'],'Reference'=>$r['reference'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['amount']),'Status'=>$r['state'],'Ledger line'=>$r['matched_line']??''];
            }
            $sql="SELECT st.id statement,st.end_date,r.state,l.id,l.debit-l.credit amount,a.name,j.entry_date,j.description
                FROM cdb_acc_reconciliation_lines r JOIN cdb_acc_statements st ON st.id=r.statement_id
                JOIN cdb_acc_lines l ON l.id=r.ledger_line_id JOIN cdb_acc_accounts a ON a.id=l.account_id
                JOIN cdb_acc_journals j ON j.id=l.journal_id WHERE st.end_date BETWEEN ? AND ?";
            if ($account) $sql.=' AND st.account_id=?';
            foreach ($s->query($sql.' ORDER BY st.id,l.id',$args)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $rows[]=['Bank'=>$r['name'],'Date'=>$r['entry_date'],'Reference'=>'Statement #'.$r['statement'],'Description'=>$r['description'],
                    'Amount'=>acc_money((int)$r['amount']),'Status'=>$r['state'].' at '.$r['end_date'],'Ledger line'=>$r['id']];
            }
        }
        return $rows;
    }
    if (str_starts_with($kind,'budget')) {
        if ($kind==='budget_performance') {
            $year=(int)substr($to,0,4);
            $monthlyStart=substr($to,0,7).'-01';
            $fiscal=(int)$s->query('SELECT fiscal_month FROM cdb_acc_settings WHERE id=1')->fetchColumn();
            $fiscalYear=(int)substr($to,5,2)<$fiscal?$year-1:$year;
            $fiscalStart=sprintf('%04d-%02d-01',$fiscalYear,$fiscal);
            $fiscalEnd=(new DateTimeImmutable($fiscalStart))->modify('+1 year -1 day')->format('Y-m-d');
            foreach ($accounts as $a) {
                if (!in_array($a['type'],['income','expense'],true)) continue;
                $budgetRows=$s->query('SELECT year,month,amount FROM cdb_acc_budgets WHERE account_id=? AND year BETWEEN ? AND ?',[$a['id'],$fiscalYear,$fiscalYear+1])->fetchAll(PDO::FETCH_ASSOC);
                if (!$budgetRows) continue;
                $monthBudget=0;$ytdBudget=0;$annualBudget=0;
                foreach ($budgetRows as $b) {
                    $date=sprintf('%04d-%02d-01',$b['year'],$b['month']);
                    if ($date<$fiscalStart || $date>$fiscalEnd) continue;
                    $annualBudget+=(int)$b['amount'];
                    if ($date<=$to) $ytdBudget+=(int)$b['amount'];
                    if ($date===$monthlyStart) $monthBudget+=(int)$b['amount'];
                }
                $month=acc_financials($s,$monthlyStart,$to,(int)$a['id'])[0];
                $ytd=acc_financials($s,$fiscalStart,$to,(int)$a['id'])[0];
                $sign=$a['type']==='income'?-1:1;
                $monthActual=$sign*((int)$month['debit']-(int)$month['credit']);
                $ytdActual=$sign*((int)$ytd['debit']-(int)$ytd['credit']);
                $rows[]=['Account'=>$a['name'],'Month actual'=>acc_money($monthActual),'Month budget'=>acc_money($monthBudget),
                    'Month variance'=>acc_money($monthActual-$monthBudget),'Fiscal YTD actual'=>acc_money($ytdActual),'Fiscal YTD budget'=>acc_money($ytdBudget),
                    'YTD variance'=>acc_money($ytdActual-$ytdBudget),'Annual budget'=>acc_money($annualBudget)];
            }
            return $rows;
        }
        $budget=$s->query("SELECT b.*,a.name,a.type FROM cdb_acc_budgets b JOIN cdb_acc_accounts a ON a.id=b.account_id
            WHERE b.year=? ORDER BY a.code,b.month",[(int)substr($to,0,4)])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($budget as $b) {
            $month=sprintf('%04d-%02d-01',$b['year'],$b['month']);
            $end=(new DateTimeImmutable($month))->format('Y-m-t');
            $a=acc_financials($s,$month,$end,(int)$b['account_id'])[0];
            $actual=((int)$a['debit']-(int)$a['credit'])*($a['type']==='income'?-1:1);
            $rows[]=['Account'=>$b['name'],'Month'=>substr($month,0,7),'Budget'=>acc_money((int)$b['amount']),'Actual'=>acc_money($actual),'Variance'=>acc_money($actual-(int)$b['amount']),'Usage'=>$b['amount']>0?number_format(100*$actual/$b['amount'],1).'%':'—'];
        }
        return $rows;
    }
    if (str_starts_with($kind,'ar_') || str_starts_with($kind,'ap_')) {
        $ar=str_starts_with($kind,'ar_');
        // Age the source-linked ledger as it stood on the reporting date.
        // Later payments and adjustments must not rewrite an earlier period.
        $data=$ar?$s->query("SELECT CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,'')) party,
            CONCAT(b.consolidate_id,'/',b.sender_id) reference,initial.entry_date due,
            COALESCE((SELECT SUM(l.debit-l.credit) FROM cdb_acc_journals j
                JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id
                WHERE j.status='posted' AND j.entry_date<=? AND a.detail_type='receivable'
                AND j.source_key LIKE CONCAT('shipment-bill:',b.consolidate_id,':',b.sender_id,':%')),0)
            + COALESCE((SELECT SUM(l.debit-l.credit) FROM cdb_fs_payments p JOIN cdb_acc_journals j
                ON j.source_key LIKE CONCAT('shipment-payment:',p.id,':%')
                JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id
                WHERE p.consolidate_id=b.consolidate_id AND p.sender_id=b.sender_id
                AND j.status='posted' AND j.entry_date<=? AND a.detail_type='receivable'),0) amount
            FROM cdb_consolidate_customer_billing b LEFT JOIN cdb_users u ON u.id=b.sender_id
            JOIN cdb_acc_journals initial ON initial.source_key=CONCAT('shipment-bill:',b.consolidate_id,':',b.sender_id,':1') AND initial.status='posted'
            WHERE initial.entry_date<=?",[$to,$to,$to])->fetchAll(PDO::FETCH_ASSOC)
            :$s->query("SELECT d.party,d.id reference,d.due_date due,
                d.amount - COALESCE((SELECT SUM(p.amount) FROM cdb_acc_document_payments p LEFT JOIN cdb_acc_journals pv ON pv.source_key=CONCAT('bill-payment-void:',p.journal_id) AND pv.entry_date<=? WHERE p.document_id=d.id AND p.paid_date<=? AND pv.id IS NULL),0) amount
                FROM cdb_acc_documents d JOIN cdb_acc_journals j ON j.id=d.journal_id
                LEFT JOIN cdb_acc_journals v ON v.source_key=CONCAT('document-void:',d.id) AND v.entry_date<=?
                WHERE d.kind='bill' AND j.status='posted' AND j.entry_date<=? AND v.id IS NULL",[$to,$to,$to,$to])->fetchAll(PDO::FETCH_ASSOC);
        $groups=[];
        foreach ($data as $r) {
            if ((int)$r['amount']<=0) continue;
            $days=max(0,(int)(new DateTimeImmutable($r['due']))->diff(new DateTimeImmutable($to))->format('%r%a'));
            $bucket=$days===0?'Current':($days<=30?'1–30':($days<=60?'31–60':($days<=90?'61–90':'90+')));
            if (str_ends_with($kind,'detail')) $rows[]=['Party'=>$r['party'],'Reference'=>$r['reference'],'Due'=>$r['due'],'Age'=>$bucket,'Outstanding'=>acc_money((int)$r['amount'])];
            else $groups[$r['party']][$bucket]=($groups[$r['party']][$bucket]??0)+(int)$r['amount'];
        }
        foreach ($groups as $party=>$buckets) {
            $r=['Party'=>$party];foreach (['Current','1–30','31–60','61–90','90+'] as $bucket) $r[$bucket]=acc_money($buckets[$bucket]??0);
            $r['Total']=acc_money(array_sum($buckets));$rows[]=$r;
        }
        return $rows;
    }
    return [];
}

function acc_ledger_rows(SwiftAccounting $s,string $from,string $to,int $account,string $predicate): array
{
    $bind=[$from,$to];
    if ($account>0) {$predicate.=' AND a.id=?';$bind[]=$account;}
    $data=$s->query("SELECT j.id,j.entry_date,j.description,j.source_key,a.code,a.name,l.debit,l.credit,l.tax_code,l.memo
        FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id
        WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ? AND $predicate ORDER BY j.entry_date,j.id,l.id",$bind)->fetchAll(PDO::FETCH_ASSOC);
    return array_map(fn($r)=>['Date'=>$r['entry_date'],'Journal'=>$r['id'],'Account'=>$r['code'].' '.$r['name'],'Description'=>$r['description'],
        'Debit'=>acc_money((int)$r['debit']),'Credit'=>acc_money((int)$r['credit']),'Tax code'=>$r['tax_code'],'Source'=>$r['source_key']],$data);
}

/* ---- Settings added 2026-12-02: detail types, income statement modification ---- */

/** Install the extra settings tables once (migrations/2026_12_02_accounting_settings_plus.sql). */
function acc_plusInstall(PDO $db): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $db->query('SELECT 1 FROM cdb_acc_rebill LIMIT 1');
    } catch (Throwable $e) {
        foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents(__DIR__ . '/../migrations/2026_12_02_accounting_settings_plus.sql')))) as $sql) $db->exec($sql);
    }
}

function acc_kv(SwiftAccounting $s, string $k, string $default = ''): string
{
    try {
        $v = $s->query('SELECT v FROM cdb_acc_kv WHERE k=?', [$k])->fetchColumn();
        return $v === false ? $default : (string) $v;
    } catch (Throwable $e) {
        return $default;
    }
}

/** [type => [name, …]] of the managed account detail types. */
function acc_detailTypes(SwiftAccounting $s): array
{
    $out = [];
    try {
        foreach ($s->query('SELECT type,name FROM cdb_acc_detail_types ORDER BY type,name')->fetchAll(PDO::FETCH_ASSOC) as $r) $out[$r['type']][] = $r['name'];
    } catch (Throwable $e) {
    }
    return $out;
}

/** Income statement modification rows keyed by account id (active only). */
function acc_isMods(SwiftAccounting $s): array
{
    $out = [];
    try {
        foreach ($s->query('SELECT * FROM cdb_acc_is_mods WHERE active=1')->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int) $r['account_id']] = $r;
    } catch (Throwable $e) {
    }
    return $out;
}

/** Apply the income statement modification (labels, groups, order) to profit and loss rows; amounts untouched. */
function acc_applyIsMods(SwiftAccounting $s, array $rows, array $accounts): array
{
    $mods = acc_isMods($s);
    if (!$mods) return $rows;
    $byCode = [];
    foreach ($accounts as $a) $byCode[(string) $a['code']] = (int) $a['id'];
    $sorted = [];
    foreach ($rows as $i => $r) {
        $id = $byCode[(string) ($r['Code'] ?? '')] ?? 0;
        $m = $mods[$id] ?? null;
        if ($m) {
            if ($m['label'] !== '') $r['Account'] = $m['label'];
            $r = ['Group' => $m['grp'] !== '' ? $m['grp'] : ucfirst((string) ($r['Type'] ?? ''))] + $r;
        } elseif (($r['Type'] ?? '') !== 'result') {
            $r = ['Group' => ucfirst((string) ($r['Type'] ?? ''))] + $r;
        } else {
            $r = ['Group' => ''] + $r;
        }
        $sorted[] = [($r['Type'] ?? '') === 'result' ? PHP_INT_MAX : (int) ($m['sort'] ?? 0), $i, $r];
    }
    usort($sorted, fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
    return array_column($sorted, 2);
}

/** Pure rule shared by the billing run and its test: only eligible, not-yet-journaled lines are billed. */
function acc_rebillSelect(array $rows): array
{
    return array_values(array_filter($rows, fn($r) => ($r['status'] ?? '') === 'eligible' && empty($r['journal_id'])));
}
