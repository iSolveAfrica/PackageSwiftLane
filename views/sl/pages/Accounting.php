<?php
/** Shared accounting workspace, with source-linked books and explicit posting actions. */
$view=$d['view'];$dash=$d['dashboard'];$can=$d['can'];$s=$d['service'];
$GLOBALS['accViewData']=$d;
function acc_form(string $action,string $label,int $id=0): void {
    global $accViewData;
    $d=$accViewData;
    echo '<form method="post" class="ac-form"><input type="hidden" name="_csrf_token" value="'.h(cdp_csrf_token()).'"><input type="hidden" name="action" value="'.h($action).'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="request_key" value="'.h($d['request_key']).'">';
    if ($label!=='') echo '<h3>'.h($label).'</h3>';
}
function acc_field(string $name,string $label,string $type='text',string $value='',bool $required=true): void {
    echo '<label>'.h($label).'<input name="'.h($name).'" type="'.h($type).'" value="'.h($value).'"'.($required?' required':'').($type==='number'?' step="0.01"':'').'></label>';
}
function acc_select(string $name,string $label,array $options,string $selected=''): void {
    echo '<label>'.h($label).'<select name="'.h($name).'">';
    foreach ($options as $value=>$text) echo '<option value="'.h((string)$value).'"'.((string)$value===$selected?' selected':'').'>'.h($text).'</option>';
    echo '</select></label>';
}
function acc_accountSelect(string $name,string $label,string $filter='',string $selected=''): void {
    global $accViewData;
    $d=$accViewData;
    $options=[];
    foreach ($d['accounts'] as $a) {
        if (!$a['active']) continue;
        if ($filter==='bank' && !in_array($a['detail_type'],['bank','cash'],true)) continue;
        if ($filter==='cost' && !in_array($a['type'],['expense','asset'],true)) continue;
        if ($filter==='budget' && !in_array($a['type'],['income','expense'],true)) continue;
        $options[$a['id']]=$a['code'].' · '.$a['name'];
    }
    acc_select($name,$label,$options,$selected);
}
function acc_end(string $button): void {
    echo '<div class="ac-form-actions"><button class="ac-button" type="submit">'.h($button).'</button></div></form>';
}
function acc_import(string $action,string $title,string $header): void {
    echo '<details class="ac-panel"><summary>'.h($title).'</summary>';
    acc_form($action,'');
    echo '<label>CSV file<input type="file" accept=".csv,text/csv" data-bank-csv></label><label>CSV data<textarea name="csv" rows="6" required placeholder="'.h($header).'">'.h($header).'
</textarea></label><p class="ac-note">Use the headers shown above and at most 2,000 rows. The entire import is rolled back if a row fails validation.</p>';
    acc_end('Import CSV');echo '</details>';
}
function acc_table(array $rows,string $empty='No records for this selection.'): void {
    if (!$rows) {echo '<div class="ac-empty"><span aria-hidden="true">—</span><p>'.h($empty).'</p></div>';return;}
    $headers=[];foreach ($rows as $r) $headers=array_values(array_unique(array_merge($headers,array_keys($r))));
    echo '<div class="ac-table-wrap"><table class="ac-table"><thead><tr>';
    foreach ($headers as $header) echo '<th scope="col">'.h($header).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {echo '<tr>';foreach ($headers as $header) echo '<td>'.h((string)($r[$header]??'')).'</td>';echo '</tr>';}
    echo '</tbody></table></div>';
}
$today=date('Y-m-d');
?>
<div class="ac-workspace">
    <header class="ac-heading">
        <div><p class="ac-eyebrow">Swift Lane · GHS books</p><h1><?= h($d['pages'][$view]) ?></h1></div>
        <div class="ac-heading-actions"><a class="ac-button secondary" href="financial_sheet.php">Financial sheet</a><a class="ac-button secondary" href="accounting_reports.php">Reports</a></div>
    </header>
    <nav class="ac-nav" aria-label="Accounting sections">
        <?php foreach ($d['pages'] as $key=>$label): ?>
        <a href="<?= $key==='dashboard'?'accounting.php':'accounting_'.$key.'.php' ?>" <?= $view===$key?'aria-current="page"':'' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if($d['pending_sync']): ?><div class="ac-notice" role="status">Ledger synchronization: <?= $d['pending_sync'] ?> source changes awaiting posting. <a href="accounting_transactions.php">Review pending changes</a></div><?php endif; ?>
    <?php if ($d['error']): ?><div class="ac-notice error" role="alert"><?= h($d['error']) ?></div><?php endif; ?>
    <?php if ($d['notice']): ?><div class="ac-notice" role="status"><?= h($d['notice']) ?></div><?php endif; ?>
    <section class="ac-ai" data-acc-ai data-view="<?= h($view) ?>" data-from="<?= h($d['from']) ?>" data-to="<?= h($d['to']) ?>" data-report="<?= h($d['report']) ?>" data-account="<?= (int) $d['account'] ?>" data-csrf="<?= h(cdp_csrf_token()) ?>">
        <div class="ac-ai-head"><span class="ac-ai-mark" aria-hidden="true">✨</span><div><h2>AI insights</h2><p>Reads this page's figures for <?= h(sl_date($d['from'],'j M Y')) ?> – <?= h(sl_date($d['to'],'j M Y')) ?> and explains them. It never changes the books.</p></div>
            <button type="button" class="ac-button" data-acc-ai-go>Get insights</button></div>
        <form class="ac-ai-ask" data-acc-ai-ask><input type="text" name="question" maxlength="1000" placeholder="Ask about the accounts, e.g. Why did expenses rise in October? Who owes us the most?" aria-label="Ask a question about the accounts"><button type="submit" class="ac-button secondary">Ask</button></form>
        <div class="ac-ai-out" data-acc-ai-out aria-live="polite" hidden></div>
    </section>
    <?php if (in_array($view,['dashboard','reports','transactions','register','journals'],true)): ?>
    <form method="get" class="ac-filters">
        <input type="hidden" name="view" value="<?= h($view) ?>">
        <?php acc_field('from','From','date',$d['from']);acc_field('to','To','date',$d['to']); ?>
        <?php if ($view==='reports'): ?>
        <?php acc_select('report','Report',array_map(fn($r)=>$r[0],acc_reports()),$d['report']); ?>
        <?php acc_select('account','Account',['0'=>'All accounts']+array_column($d['accounts'],'name','id'),(string)$d['account']); ?>
        <?php endif; ?>
        <button class="ac-button secondary" type="submit">Apply</button>
    </form>
    <?php endif; ?>

    <?php if ($view==='dashboard'): ?>
    <div class="ac-kpis">
        <?php foreach ([['Total income',$dash['income'],'Posted revenue'],['Expenses',$dash['expense'],'Posted expenses'],['Net profit',$dash['profit'],'Income less expenses'],['Cash & banks',$dash['cash'],'Closing ledger balances']] as [$label,$amount,$hint]): ?>
        <article class="ac-kpi"><span><?= h($label) ?></span><strong><?= h(acc_money($amount)) ?></strong><small><?= h($hint) ?></small></article>
        <?php endforeach; ?>
    </div>
    <div class="ac-grid">
        <section class="ac-panel ac-wide"><div class="ac-panel-head"><div><h2>Profit & loss</h2><p>Income and expenses across the selected period</p></div><a href="accounting_reports.php?report=profit_monthly">View report ↗</a></div>
            <canvas data-accounting-chart="profit" aria-label="Income and expense chart" role="img"></canvas>
            <details><summary>View chart figures</summary><?php acc_table(acc_report($s,'profit_monthly',$d['from'],$d['to'])); ?></details>
        </section>
        <section class="ac-panel"><div class="ac-panel-head"><div><h2>Bank accounts</h2><p>Posted balances in GHS</p></div><a href="accounting_banking.php">Manage ↗</a></div>
            <?php foreach ($dash['banks'] as $bank): ?><a class="ac-bank" href="accounting_reports.php?report=account_history&amp;account=<?= (int)$bank['id'] ?>"><span class="ac-bank-icon" aria-hidden="true">₵</span><span class="ac-bank-name"><b><?= h($bank['name']) ?></b><small><?= h($bank['bank_name']?:ucfirst($bank['detail_type'])) ?></small></span><strong><?= h(acc_money((int)$bank['closing'])) ?></strong></a><?php endforeach; ?>
        </section>
        <section class="ac-panel"><div class="ac-panel-head"><div><h2>Income</h2><p>Monthly posted revenue</p></div></div><canvas data-accounting-chart="income" aria-label="Monthly income" role="img"></canvas></section>
        <section class="ac-panel"><div class="ac-panel-head"><div><h2>Expenses</h2><p>Where money is spent</p></div></div><canvas data-accounting-chart="expenses" aria-label="Expenses by account" role="img"></canvas>
            <details><summary>View expense figures</summary><?php acc_table(array_map(fn($r)=>['Account'=>$r['name'],'Amount'=>acc_money((int)$r['amount'])],$dash['categories'])); ?></details>
        </section>
        <section class="ac-panel"><div class="ac-panel-head"><div><h2>Cash flow</h2><p>Receipts and payments</p></div></div><canvas data-accounting-chart="cash" aria-label="Cash received and paid" role="img"></canvas></section>
    </div>
    <div class="ac-grid ac-bottom">
        <section class="ac-panel"><div class="ac-panel-head"><div><h2>Shipment receivables</h2><p>Live financial sheet balances · all dates</p></div><a href="accounts_receivable.php">Open ↗</a></div>
            <div class="ac-metric"><span>Customer balances due</span><b><?= h(acc_money(acc_minor($dash['live']['owing']))) ?></b></div>
            <div class="ac-metric"><span>Customer credits</span><b><?= h(acc_money(acc_minor($dash['live']['credit']))) ?></b></div>
            <div class="ac-metric"><span>Supplier bills due</span><b><?= h(acc_money($dash['payable'])) ?></b></div>
        </section>
        <section class="ac-panel ac-wide"><div class="ac-panel-head"><div><h2>Needs attention</h2><p>Keep the books up to date</p></div></div>
            <a class="ac-attention" href="accounting_banking.php"><span>Bank transactions to match</span><b><?= $dash['unmatched'] ?> →</b></a>
            <a class="ac-attention" href="accounting_journals.php"><span>Draft journals awaiting posting</span><b><?= $dash['drafts'] ?> →</b></a>
            <a class="ac-attention" href="accounting_transactions.php"><span>Review shipment source mappings and synchronize the ledger</span><b>Open →</b></a>
        </section>
    </div>
    <script type="application/json" id="accounting-chart-data"><?= json_encode($dash,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>

    <?php elseif ($view==='reports'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2><?= h(acc_reports()[$d['report']][0]) ?></h2><p>GHS · <?= h($d['from'].' to '.$d['to']) ?></p></div><div class="ac-heading-actions">
        <a class="ac-button secondary" href="<?= h('accounting_reports.php?'.http_build_query(['report'=>$d['report'],'from'=>$d['from'],'to'=>$d['to'],'account'=>$d['account'],'export'=>1])) ?>">Export CSV</a>
        <button type="button" class="ac-button secondary" data-accounting-print>Print</button></div></div>
        <?php if (str_starts_with($d['report'],'ar_') || str_starts_with($d['report'],'ap_')): ?><p class="ac-note">Source-linked balances posted through the selected end date. Shipment bills are due on their billing date; unallocated entries remain in the general ledger.</p><?php endif; ?>
        <?php acc_table($d['report_rows']); ?>
    </section>
    <div class="ac-report-directory">
    <?php $groups=[];foreach(acc_reports() as $key=>$r)$groups[$r[1]][$key]=$r[0];foreach($groups as $group=>$reports): ?>
        <section class="ac-panel"><h3><?= h($group) ?></h3><?php foreach($reports as $key=>$label): ?><a href="accounting_reports.php?report=<?= h($key) ?>"><?= h($label) ?> <span>↗</span></a><?php endforeach; ?></section>
    <?php endforeach; ?>
    </div>

    <?php elseif ($view==='accounts' || $view==='banking'): ?>
    <section class="ac-panel">
        <div class="ac-panel-head"><div><h2><?= $view==='banking'?'Bank accounts':'Account balances' ?></h2><p>Balances through <?= h($d['to']) ?></p></div></div>
        <?php $rows=[];foreach(acc_financials($s,$d['from'],$d['to']) as $a) {if($view==='banking'&&!in_array($a['detail_type'],['bank','cash'],true))continue;$rows[]=['ID'=>$a['id'],'Code'=>$a['code'],'Name'=>$a['name'],'Type'=>$a['type'],'Detail'=>$a['detail_type'],'Balance'=>acc_money((int)$a['closing']),'Verified'=>$a['verified_at']??'Pending'];}acc_table($rows); ?>
    </section>
    <?php if($can['settings']): ?><details class="ac-panel"><summary>Add <?= $view==='banking'?'bank account':'account' ?></summary>
    <datalist id="acc-detail-types"><?php foreach (acc_detailTypes($s) as $dtType=>$dtNames) foreach ($dtNames as $dtName): ?><option value="<?= h($dtName) ?>"><?= h(ucfirst($dtType)) ?></option><?php endforeach; ?></datalist>
    <?php acc_form('account','');acc_field('code','Account code');acc_field('name','Account name');acc_select('type','Account type',['asset'=>'Asset','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense']);acc_field('detail_type','Detail type','text',$view==='banking'?'bank':'general');acc_field('bank_name','Bank name','text','',false);acc_field('bank_number','Account number / reference','text','',false);acc_end('Create account'); ?>
    </details><?php endif; ?>
    <?php if($can['settings']): ?><details class="ac-panel"><summary>Edit account</summary><?php acc_form('account_edit','');acc_accountSelect('id','Account');acc_field('name','Account name');acc_field('bank_name','Bank name','text','',false);acc_field('bank_number','Account number / reference','text','',false);acc_select('active','Status',['1'=>'Active','0'=>'Inactive']);acc_end('Save account'); ?></details><?php endif; ?>
    <?php if($view==='accounts'&&$can['settings'])acc_import('accounts_import','Import chart of accounts','code,name,type,detail_type,bank_name,bank_number'); ?>
    <?php if($view==='banking'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Banking feeds</h2><p>Manual statements · Ghana · GHS</p></div><a href="accounting_reports.php?report=bank_feed&amp;export=1">Download transactions ↗</a></div>
        <?php $rows=[];foreach($s->query('SELECT b.*,a.name FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id ORDER BY b.value_date DESC,b.id DESC LIMIT 250')->fetchAll(PDO::FETCH_ASSOC) as $b)$rows[]=['ID'=>$b['id'],'Account'=>$b['name'],'Date'=>$b['value_date'],'Reference'=>$b['reference'],'Description'=>$b['description'],'Amount'=>acc_money((int)$b['amount']),'Status'=>$b['state'],'Suggested account'=>$b['suggested_account']??'','Ledger line'=>$b['matched_line']??''];acc_table($rows,'Import a statement or add a bank transaction to begin.'); ?>
        <p class="ac-note">Latest 250 transactions. Download the reconciliation detail report for the full selected period.</p>
    </section>
    <?php if($can['bank']): ?>
    <div class="ac-form-grid">
    <p class="ac-note">Bank feed source: <?= acc_kv($s,'plaid_client_id')!=='' ? 'Plaid '.h(acc_kv($s,'plaid_env','sandbox')).' configured (not yet connected) — import statements below meanwhile' : 'manual statement import (set up Plaid in Settings)' ?>.</p>
    <details class="ac-panel"><summary>Add bank transaction</summary><?php acc_form('bank_add','');acc_accountSelect('bank','Bank account','bank');acc_field('date','Date','date',$today);acc_field('reference','Bank reference');acc_field('description','Description');acc_field('amount','Amount GHS (negative for withdrawal)','number');acc_end('Add transaction'); ?></details>
    <details class="ac-panel"><summary>Import transactions</summary>
        <?php acc_form('bank_import','');acc_accountSelect('bank','Bank account','bank'); ?>
        <label>CSV statement <input type="file" accept=".csv,text/csv" data-bank-csv></label>
        <label>CSV data<textarea name="csv" rows="7" required placeholder="date,reference,description,amount&#10;2026-12-01,GCB-001,Customer deposit,250.00&#10;2026-12-01,GCB-002,Bank fee,-5.00"></textarea></label>
        <p class="ac-note">Use one unique bank reference per line. Deposits are positive and withdrawals negative. Reimporting identical references is safe.</p>
        <?php acc_end('Import transactions'); ?>
    </details>
    <details class="ac-panel"><summary>Match a transaction</summary><?php acc_form('bank_match','');acc_field('id','Bank transaction ID','number');acc_field('line','Ledger line ID','number');acc_end('Match transaction'); ?>
        <p class="ac-note">Use the register below to identify an equal bank ledger amount.</p>
    <?php acc_form('bank_unmatch','');acc_field('id','Matched transaction ID','number');acc_end('Remove match'); ?>
    </details>
    <details class="ac-panel"><summary>Edit / ignore / delete a feed line</summary><?php acc_form('bank_edit','');acc_field('id','Bank transaction ID','number');acc_field('date','Corrected date','date',$today);acc_field('reference','Corrected reference');acc_field('amount','Corrected amount GHS','number');acc_field('description','Corrected description');acc_end('Save transaction'); ?>
        <?php acc_form('bank_ignore','');acc_field('id','Bank transaction ID','number');acc_end('Ignore / restore line'); ?>
        <?php acc_form('bank_delete','');acc_field('id','Bank transaction ID','number');acc_end('Delete unmatched line'); ?>
    </details>
    <details class="ac-panel"><summary>Verify account manually</summary><?php acc_form('bank_verify','');acc_accountSelect('id','Bank account','bank');acc_field('reason','Statement or bank evidence checked');acc_end('Record verification'); ?></details>
    </div>
    <?php endif; ?>
    <?php if($can['post']&&$can['bank']): ?><details class="ac-panel"><summary>Categorize and post bank transaction</summary><?php acc_form('bank_map','');acc_field('id','Bank transaction ID','number');acc_accountSelect('account','Category account');acc_end('Post and match'); ?></details><details class="ac-panel"><summary>Correct a category posting</summary><?php acc_form('bank_void','');acc_field('id','Bank transaction ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void category posting'); ?></details><?php endif; ?>
    <section class="ac-panel"><h2>Bank ledger lines available for matching</h2><?php
    $rows=[];foreach($s->query("SELECT l.id,j.entry_date,a.name,j.description,l.debit,l.credit FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id LEFT JOIN cdb_acc_bank_lines b ON b.matched_line=l.id WHERE j.status='posted' AND a.detail_type IN('bank','cash') AND b.id IS NULL ORDER BY j.entry_date DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['Line ID'=>$r['id'],'Date'=>$r['entry_date'],'Bank'=>$r['name'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['debit']-(int)$r['credit'])];acc_table($rows); ?></section>
    <?php endif; ?>

    <?php elseif($view==='transactions'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Source transactions</h2><p>Financial sheet bills and confirmed payments retain their GHS amounts. Later changes create linked adjustment journals.</p></div></div>
    <?php if($can['post']): acc_form('sync','');acc_end('Synchronize shipment invoices and payments');endif; ?>
    <?php $autoSync=(int)$s->query('SELECT auto_sync FROM cdb_acc_settings WHERE id=1')->fetchColumn(); ?><p class="ac-note"><?= $autoSync?'Automatic synchronization is enabled. Source changes are processed after saving; failed events remain below for review.':'Automatic posting is disabled. Synchronize all sources to initialize the books and enable posting of later shipment changes.' ?></p>
    <?php acc_table($s->query('SELECT consolidate_id Shipment,sender_id Customer,updated_at Updated,last_error Error FROM cdb_acc_sync_queue ORDER BY updated_at')->fetchAll(PDO::FETCH_ASSOC),'No source changes waiting to post.'); ?>
    <?php acc_table($s->query("SELECT source_key AS Source,revision AS Revision,last_journal AS Journal,updated_at AS Updated FROM cdb_acc_source_state ORDER BY updated_at DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC),'Shipment sources are ready to be mapped. Synchronize to post their dated GHS snapshots.'); ?>
    </section>
    <div class="ac-shortcuts"><a href="accounting_banking.php">Map bank statements →</a><a href="accounting_expenses.php">Map expenses →</a><a href="financial_sheet.php">Open shipment invoices →</a><a href="transactions.php">Payment source records →</a></div>

    <?php elseif($view==='expenses'||$view==='bills'): $kind=$view==='expenses'?'expense':'bill'; ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2><?= $kind==='bill'?'Supplier bills':'Expense register' ?></h2><p>GHS amounts with original currency and saved entry-time rates</p></div></div>
    <?php $rows=[];foreach($s->query('SELECT d.*,a.name account FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account WHERE kind=? ORDER BY document_date DESC,id DESC LIMIT 250',[$kind])->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Payee'=>$r['party'],'Date'=>$r['document_date'],'Due'=>$r['due_date'],'Description'=>$r['description'],'Account'=>$r['account'],'Amount'=>acc_money((int)$r['amount']),'Paid'=>acc_money((int)$r['paid']),'Outstanding'=>acc_money((int)$r['amount']-(int)$r['paid']),'Source'=>$r['currency'].' '.number_format($r['source_minor']/100,2),'Rate'=>$r['exchange_rate'],'Status'=>$r['status']];acc_table($rows); ?>
    </section>
    <div class="ac-form-grid">
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>New <?= h($kind) ?></summary><?php acc_form('document',''); ?><input type="hidden" name="kind" value="<?= h($kind) ?>">
    <?php acc_field('party','Supplier / payee');acc_field('description','Description');acc_field('date','Document date','date',$today);acc_field('due','Due date','date',$today);acc_field('amount','Amount','number');acc_select('currency','Source currency',['GHS'=>'GHS','USD'=>'USD']);acc_accountSelect('account','Expense / asset account','cost');if($kind==='expense')acc_accountSelect('bank','Paid from','bank');acc_end('Save for approval'); ?></details><?php endif; ?>
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>Edit draft <?= h($kind) ?></summary><?php acc_form('document_edit',''); ?><input type="hidden" name="kind" value="<?= h($kind) ?>"><?php acc_field('id','Draft document ID','number');acc_field('party','Supplier / payee');acc_field('description','Description');acc_field('date','Document date','date',$today);acc_field('due','Due date','date',$today);acc_field('amount','Amount','number');acc_select('currency','Source currency',['GHS'=>'GHS','USD'=>'USD']);acc_accountSelect('account','Expense / asset account','cost');if($kind==='expense')acc_accountSelect('bank','Paid from','bank');acc_end('Save draft changes'); ?></details>
    <details class="ac-panel"><summary>Cancel draft</summary><?php acc_form('document_cancel','');acc_field('id','Draft document ID','number');acc_field('reason','Reason');acc_end('Cancel draft'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Void posted <?= h($kind) ?></summary><?php acc_form('document_void','');acc_field('id','Document ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void document'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Approve and post</summary><?php acc_form('approve','');acc_field('id','Document ID','number');acc_end('Approve and post'); ?></details>
    <?php if($kind==='bill'): ?><details class="ac-panel"><summary>Pay supplier bill</summary><?php acc_form('pay','');acc_field('id','Bill ID','number');acc_accountSelect('bank','Pay from','bank');acc_field('amount','Payment in GHS','number');acc_field('date','Payment date','date',$today);acc_end('Record payment'); ?></details><?php endif;endif; ?>
    </div>

    <?php if($kind==='expense'&&$can['prepare'])acc_import('expenses_import','Import expenses','reference,payee,date,due_date,description,amount,currency,account_code,bank_code'); ?>
    <?php if($kind==='expense'): $rb=$s->query("SELECT r.*,d.description,d.amount,d.party,CONCAT(u.fname,' ',u.lname) customer,u.locker FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id LEFT JOIN cdb_users u ON u.id=r.customer_id ORDER BY r.status='eligible' DESC,r.marked_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); $rbDue=array_sum(array_map(fn($r)=>$r['status']==='eligible'?(int)$r['amount']:0,$rb)); ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Billable to customers</h2><p>Expenses paid on a customer's behalf. A billing run posts each one once to receivables; billed lines never bill again.</p></div><strong><?= h(acc_money($rbDue)) ?> to bill</strong></div>
        <?php acc_table(array_map(fn($r)=>['Expense'=>'#'.$r['document_id'],'Description'=>$r['description'],'Paid to'=>$r['party'],'Customer'=>trim(($r['customer']??'').($r['locker']?' · '.$r['locker']:'')),'Amount'=>acc_money((int)$r['amount']),'Status'=>$r['status']==='billed'?'Billed ('.$r['billed_run'].')':'Ready to bill','Journal'=>$r['journal_id']?:'—'],$rb),'No expense is marked billable yet.'); ?>
        <div class="ac-form-grid">
        <?php if($can['prepare']): ?><details class="ac-panel"><summary>Mark an expense billable</summary><?php acc_form('rebill_mark','');acc_field('id','Approved expense ID','number'); ?><label>Customer<select name="customer" required><option value="">Choose…</option><?php foreach($s->query("SELECT id,fname,lname,locker FROM cdb_users WHERE userlevel=1 AND active=1 ORDER BY fname,lname LIMIT 3000")->fetchAll(PDO::FETCH_ASSOC) as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h(trim($c['fname'].' '.$c['lname']).($c['locker']?' · '.$c['locker']:'')) ?></option><?php endforeach; ?></select></label><?php acc_end('Mark billable'); ?></details>
        <details class="ac-panel"><summary>Remove billable mark</summary><?php acc_form('rebill_unmark','');acc_field('id','Expense ID','number');acc_end('Remove'); ?></details><?php endif; ?>
        <?php if($can['post']): ?><details class="ac-panel"><summary>Run billing</summary><?php acc_form('rebill_run','');acc_field('date','Billing date','date',$today); ?><p class="ac-note">Posts Dr Customer receivables / Cr the expense account for every line ready to bill.</p><?php acc_end('Bill customers now'); ?></details><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
    <?php if($kind==='bill'): ?><section class="ac-panel"><h2>Bill payment history</h2><?php $paymentRows=[];foreach($s->query("SELECT p.*,d.party,a.name bank,v.id void_journal FROM cdb_acc_document_payments p JOIN cdb_acc_documents d ON d.id=p.document_id JOIN cdb_acc_lines l ON l.journal_id=p.journal_id AND l.credit>0 JOIN cdb_acc_accounts a ON a.id=l.account_id LEFT JOIN cdb_acc_journals v ON v.source_key=CONCAT('bill-payment-void:',p.journal_id) ORDER BY p.paid_date DESC,p.journal_id DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC) as $p)$paymentRows[]=['Payment journal'=>$p['journal_id'],'Bill'=>$p['document_id'],'Supplier'=>$p['party'],'Date'=>$p['paid_date'],'Bank'=>$p['bank'],'Amount'=>acc_money((int)$p['amount']),'Status'=>$p['void_journal']?'Void':'Posted'];acc_table($paymentRows); ?></section>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Void bill payment</summary><?php acc_form('bill_payment_void','');acc_field('id','Payment journal ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void bill payment'); ?></details><?php endif;endif; ?>

    <?php elseif(in_array($view,['register','transfers','checks'],true)): ?>
    <section class="ac-panel"><h2><?= h($d['pages'][$view]) ?></h2>
    <?php if($view==='checks')acc_table(acc_report($s,'cheques',$d['from'],$d['to']));else acc_table(acc_ledger_rows($s,$d['from'],$d['to'],0,"a.detail_type IN('bank','cash')")); ?>
    </section>
    <?php if($can['post']): ?><details class="ac-panel" open><summary><?= $view==='transfers'?'Transfer money':($view==='checks'?'Write a check':'Record money received or paid') ?></summary>
    <?php acc_form($view==='transfers'?'transfer':($view==='checks'?'check':'register'),'');
    acc_accountSelect('bank',$view==='transfers'?'From bank':'Bank / cash account','bank');
    acc_accountSelect('account',$view==='transfers'?'To bank':'Counterpart account',$view==='transfers'?'bank':'');
    if($view==='register')acc_select('direction','Direction',['receive'=>'Money received','pay'=>'Money paid']);
    if($view==='checks'){acc_field('number','Check number');acc_field('payee','Pay to');}
    acc_field('amount','Amount in GHS','number');acc_field('date','Transaction date','date',$today);acc_field('description','Memo / reference');acc_end($view==='checks'?'Issue check':'Post transaction'); ?>
    </details><?php endif; ?>
    <?php if($view==='checks' && $can['post']): ?><details class="ac-panel"><summary>Void check</summary><?php acc_form('check_void','');acc_field('id','Check ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void check'); ?></details><?php endif; ?>
    <?php if($view==='checks'): ?><button class="ac-button secondary" type="button" data-accounting-print>Print / reprint check register</button><?php endif; ?>

    <?php elseif($view==='journals'): ?>
    <section class="ac-panel"><h2>Journal entries</h2><?php
    $rows=[];foreach($s->query('SELECT j.*,SUM(l.debit) total FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id WHERE j.entry_date BETWEEN ? AND ? GROUP BY j.id ORDER BY j.entry_date DESC,j.id DESC LIMIT 250',[$d['from'],$d['to']])->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Date'=>$r['entry_date'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['total']),'Status'=>$r['status'],'Source'=>$r['source_key'],'Original currency'=>$r['currency'],'Rate'=>$r['exchange_rate'],'Reverses'=>$r['reversal_of']??''];acc_table($rows); ?></section>
    <?php if($can['prepare']): ?><details class="ac-panel" open><summary>New journal entry</summary>
    <?php acc_form('journal','');acc_field('date','Posting date','date',$today);acc_field('description','Description');acc_select('currency','Line currency',['GHS'=>'GHS','USD'=>'USD']);acc_field('party_id','Customer ID (optional)','number','',false);acc_field('tax_code','Tax box / code (optional)','text','',false);acc_select('activity','Cash flow activity',['operating'=>'Operating','investing'=>'Investing','financing'=>'Financing']); ?>
    <div class="ac-journal-lines" data-journal-lines>
    <?php for($i=0;$i<4;$i++): ?><div class="ac-journal-row"><?php acc_accountSelect('account[]','Account');acc_field('debit[]','Debit','number','0');acc_field('credit[]','Credit','number','0'); ?></div><?php endfor; ?>
    </div><button type="button" class="ac-button secondary" data-add-journal-line>Add line</button>
    <?php acc_end('Save balanced draft'); ?></details><?php endif; ?>
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>Cancel draft journal</summary><?php acc_form('journal_cancel','');acc_field('id','Draft journal ID','number');acc_field('reason','Reason');acc_end('Cancel draft'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><div class="ac-form-grid"><details class="ac-panel"><summary>Post a draft</summary><?php acc_form('post','');acc_field('id','Journal ID','number');acc_end('Post journal'); ?></details>
    <details class="ac-panel"><summary>Reverse a manual journal</summary><?php acc_form('reverse','');acc_field('id','Original journal ID','number');acc_field('date','Reversal date','date',$today);acc_field('reason','Reason');acc_end('Post reversing journal'); ?></details></div><?php endif; ?>

    <?php elseif($view==='rules'): ?>
    <section class="ac-panel"><h2>Automatic category suggestions</h2><p>Rules match transaction descriptions during import. Suggestions require review unless an authorized poster enables automatic categorization and posting.</p>
    <?php acc_table($s->query('SELECT r.id ID,r.contains_text Text,r.direction Direction,a.name Account,r.priority Priority,r.active Active,COALESCE(x.enabled,0) Automatic FROM cdb_acc_rules r JOIN cdb_acc_accounts a ON a.id=r.account_id LEFT JOIN cdb_acc_rule_automation x ON x.rule_id=r.id ORDER BY priority,r.id')->fetchAll(PDO::FETCH_ASSOC)); ?></section>
    <?php if($can['bank']): ?><details class="ac-panel" open><summary>Add banking rule</summary><?php acc_form('rule','');acc_field('contains_text','Description contains');acc_select('direction','Direction',['deposit'=>'Deposit','withdraw'=>'Withdrawal']);acc_accountSelect('account','Suggested category');acc_field('priority','Priority (lower runs first)','number','100');acc_end('Save rule'); ?></details><details class="ac-panel"><summary>Enable or disable rule</summary><?php acc_form('rule_toggle','');acc_field('id','Rule ID','number');acc_end('Toggle rule'); ?></details><?php endif; ?>

    <?php if($can['bank']&&$can['post']): ?><details class="ac-panel"><summary>Automatic categorization</summary><p>When enabled, matching imports create balanced ledger entries and bank matches automatically. Closed accounting periods still prevent posting.</p><?php acc_form('rule_auto','');acc_field('id','Rule ID','number');acc_select('enabled','Posting mode',['0'=>'Suggest category for review','1'=>'Categorize, post and match automatically']);acc_end('Save automation'); ?></details><?php endif; ?>

    <?php elseif($view==='reconcile'): ?>
    <section class="ac-panel"><h2>Bank statements</h2><?php $rows=[];foreach($s->query('SELECT s.*,a.name FROM cdb_acc_statements s JOIN cdb_acc_accounts a ON a.id=s.account_id ORDER BY end_date DESC')->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Bank'=>$r['name'],'Start'=>$r['start_date'],'End'=>$r['end_date'],'Opening'=>acc_money((int)$r['opening']),'Closing'=>acc_money((int)$r['closing']),'Status'=>$r['status'],'Completed'=>$r['completed_at']??''];acc_table($rows); ?></section>
    <?php if($can['bank']): ?><div class="ac-form-grid"><details class="ac-panel" open><summary>New statement</summary><?php acc_form('statement','');acc_accountSelect('bank','Account','bank');acc_field('start','Start date','date',date('Y-m-01'));acc_field('end','End date','date',$today);acc_field('opening','Opening balance GHS','number','0');acc_field('closing','Closing balance GHS','number','0');acc_end('Save statement'); ?></details>
    <details class="ac-panel" open><summary>Complete reconciliation</summary><p>Match the statement lines in Banking. The opening balance plus matched movements must equal the closing balance.</p><?php acc_form('reconcile','');acc_field('id','Statement ID','number');acc_end('Reconcile statement'); ?></details></div><?php endif; ?>

    <?php elseif($view==='budgets'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Budget vs actual</h2><p><?= date('Y') ?> · GHS · posted income and expenses</p></div><a href="accounting_reports.php?report=budget_performance">Performance report ↗</a></div><?php acc_table(acc_report($s,'budget_actual',date('Y-01-01'),$today)); ?></section>
    <?php if($can['prepare']): ?><details class="ac-panel" open><summary>Set monthly budget</summary><?php acc_form('budget','');acc_accountSelect('account','Account','budget');acc_field('year','Year','number',date('Y'));acc_select('month','Month',array_combine(range(1,12),array_map(fn($m)=>date('F',mktime(0,0,0,$m,1)),range(1,12))),date('n'));acc_field('amount','Budget in GHS','number','0'); ?><label class="ac-checkbox"><input type="checkbox" name="use_history" value="1">Use the same month’s posted amount from last year</label><?php acc_end('Save budget'); ?></details><?php endif; ?>

    <?php if($can['prepare'])acc_import('budget_import','Import monthly budgets','account_code,year,month,amount'); ?>

    <?php elseif($view==='settings'): $settings=$s->query('SELECT * FROM cdb_acc_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC); ?>
    <div class="ac-grid">
    <section class="ac-panel"><h2>General</h2><dl class="ac-definition"><dt>Accounting currency</dt><dd>GHS</dd><dt>Operational source currency</dt><dd>USD</dd><dt>Accounting basis</dt><dd>Accrual</dd><dt>Banking</dt><dd>Manual Ghana bank statements</dd><dt>Closed through</dt><dd><?= h($settings['closed_through']??'No closed period') ?></dd></dl></section>
    <section class="ac-panel"><h2>Currency rates</h2><p>USD entries save the rate effective when the value is entered. GHS source bills use their recorded amount.</p>
        <?php $rates=$s->query('SELECT changed_at AS Effective,new_rate AS "GHS per USD",changed_by AS "Changed by" FROM cdb_exchange_rate_log ORDER BY changed_at DESC,id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);acc_table($rates,'Record a USD/GHS rate in company settings before entering USD amounts.'); ?>
        <a href="tools.php">Company currency settings →</a>
    </section>
    <?php $dts=acc_detailTypes($s); $plaidEnv=acc_kv($s,'plaid_env','sandbox'); $plaidId=acc_kv($s,'plaid_client_id'); $isMods=$s->query('SELECT m.*,a.code,a.name,a.type FROM cdb_acc_is_mods m JOIN cdb_acc_accounts a ON a.id=m.account_id ORDER BY m.sort,a.code')->fetchAll(PDO::FETCH_ASSOC); ?>
    <section class="ac-panel"><h2>Account detail types</h2><p>The detail types offered when you add an account. A type in use by an account cannot be deleted.</p>
        <?php $dtRows=[];foreach($s->query('SELECT d.id,d.type,d.name,(SELECT COUNT(*) FROM cdb_acc_accounts a WHERE a.type=d.type AND a.detail_type=d.name) used FROM cdb_acc_detail_types d ORDER BY d.type,d.name')->fetchAll(PDO::FETCH_ASSOC) as $r)$dtRows[]=['ID'=>$r['id'],'Account type'=>ucfirst($r['type']),'Detail type'=>$r['name'],'Accounts using it'=>$r['used']];acc_table($dtRows,'No detail types yet.'); ?>
        <?php if($can['settings']): ?><details class="ac-panel"><summary>Add detail type</summary><?php acc_form('detail_type_add','');acc_select('type','Account type',['asset'=>'Asset','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense']);acc_field('name','Detail type name');acc_end('Add detail type'); ?></details>
        <details class="ac-panel"><summary>Delete detail type</summary><?php acc_form('detail_type_delete','');acc_field('id','Detail type ID','number');acc_end('Delete detail type'); ?></details><?php endif; ?>
    </section>
    <section class="ac-panel"><h2>Income statement modification</h2><p>Rename, group and order income and expense lines on every profit and loss report. Amounts and totals never change.</p>
        <?php acc_table(array_map(fn($r)=>['Code'=>$r['code'],'Account'=>$r['name'],'Shown as'=>$r['label']?:'—','Group'=>$r['grp']?:ucfirst($r['type']),'Order'=>$r['sort'],'Active'=>$r['active']?'Yes':'No'],$isMods),'No changes: reports use the chart of accounts names.'); ?>
        <?php if($can['settings']): ?><details class="ac-panel"><summary>Add or edit a line</summary><?php acc_form('is_mod','');acc_accountSelect('account','Income or expense account');acc_field('label','Show as (leave empty to keep the name)','text','',false);acc_field('grp','Group (e.g. Shipping revenue, Staff costs)','text','',false);acc_field('sort','Order','number','0',false); ?><label class="ac-check"><input type="checkbox" name="active" value="1" checked> Active</label><?php acc_end('Save line'); ?></details>
        <details class="ac-panel"><summary>Reset income statement modification</summary><?php acc_form('is_mod_reset','');acc_field('reason','Reason');acc_end('Reset all lines'); ?></details><?php endif; ?>
    </section>
    <section class="ac-panel"><h2>Plaid environment</h2><p>Bank feeds from Plaid. Until a connection is made, bank lines come from statement imports on the Banking page.</p>
        <dl class="ac-definition"><dt>Environment</dt><dd><?= h(ucfirst($plaidEnv)) ?></dd><dt>Client ID</dt><dd><?= $plaidId!==''?h(substr($plaidId,0,4).'…'.substr($plaidId,-4)):'Not set' ?></dd><dt>Secret</dt><dd><?= getenv('PLAID_SECRET')?'Set on the server':'Not set (server variable PLAID_SECRET)' ?></dd><dt>Status</dt><dd>Not connected: manual imports in use</dd></dl>
        <?php if($can['settings']): ?><details class="ac-panel"><summary>Change Plaid environment</summary><?php acc_form('plaid','');acc_select('plaid_env','Environment',['sandbox'=>'Sandbox (test data)','live'=>'Live'],$plaidEnv);acc_field('plaid_client_id','Client ID','text',$plaidId,false);acc_field('reason','Reason');acc_end('Save'); ?></details><?php endif; ?>
    </section>
    </div>
    <?php if($can['settings']): ?><details class="ac-panel" open><summary>Financial year and period closing</summary><?php acc_form('settings','');acc_select('fiscal_month','First month of fiscal year',array_combine(range(1,12),array_map(fn($m)=>date('F',mktime(0,0,0,$m,1)),range(1,12))),(string)$settings['fiscal_month']);acc_field('closed_through','Close through (blank reopens all periods)','date',$settings['closed_through']??'',false);acc_field('reason','Reason for change');acc_end('Save settings'); ?></details><?php endif; ?>
    <section class="ac-panel"><h2>Source posting mappings</h2><p>Connect shipment invoices, discounts and payments to your chart of accounts. Mapping changes create adjustments on the next full synchronization.</p><?php acc_table($s->query('SELECT m.source_code Source,a.code Code,a.name Account,a.type Type FROM cdb_acc_posting_maps m JOIN cdb_acc_accounts a ON a.id=m.account_id ORDER BY m.source_code')->fetchAll(PDO::FETCH_ASSOC)); ?>
    <?php if($can['settings']): acc_form('mapping','');acc_select('source_code','Source',['1000'=>'Cash receipts','1010'=>'Gateway receipts / bank clearing','1100'=>'Shipment receivables','4000'=>'Shipment revenue','4010'=>'Handling income','4090'=>'Shipment discounts']);acc_accountSelect('account','Ledger account');acc_field('reason','Reason');acc_end('Save mapping');endif; ?></section>
    <section class="ac-panel"><h2>Accounting audit trail</h2><?php acc_table($s->query('SELECT created_at Time,actor Actor,action Action,entity Entity,entity_id Reference,detail Details FROM cdb_acc_audit ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC)); ?></section>
    <?php endif; ?>
</div>
