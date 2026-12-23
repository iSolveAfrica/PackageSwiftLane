<?php
/**
 * Expenses and supplier bills: stats at the top, one "New" button, a list with a menu on
 * every row (edit, approve, cancel, void, pay, bill to a customer), and one pop-up for all of it.
 * Expects $s, $can, $d, $kind ('expense'|'bill'), $today from Accounting.php.
 */
$isExp = $kind === 'expense';
$noun = $isExp ? 'expense' : 'bill';
$from = $d['from']; $to = $d['to'];
$q = fn(string $sql, array $p = []) => $s->query($sql, $p);
$sumOf = fn(string $a, string $b) => (int) $q("SELECT COALESCE(SUM(amount),0) FROM cdb_acc_documents WHERE kind=? AND status='posted' AND document_date BETWEEN ? AND ?", [$kind, $a, $b])->fetchColumn();

$days = (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days + 1;
$pTo = (new DateTimeImmutable($from))->modify('-1 day');
$pFrom = $pTo->modify('-' . ($days - 1) . ' days');
$spent = $sumOf($from, $to);
$spentPrev = $sumOf($pFrom->format('Y-m-d'), $pTo->format('Y-m-d'));
$month = $sumOf(date('Y-m-01'), date('Y-m-t'));
$monthPrev = $sumOf(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month')));
$drafts = $q("SELECT COUNT(*) n, COALESCE(SUM(amount),0) a FROM cdb_acc_documents WHERE kind=? AND status='draft'", [$kind])->fetch(PDO::FETCH_ASSOC);
$owed = (int) $q("SELECT COALESCE(SUM(amount-paid),0) FROM cdb_acc_documents WHERE kind='bill' AND status='posted'")->fetchColumn();
$rbDue = $isExp ? (int) $q("SELECT COALESCE(SUM(d.amount),0) FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id WHERE r.status='eligible' AND d.status='posted'")->fetchColumn() : 0;
$cnt = (int) $q("SELECT COUNT(*) FROM cdb_acc_documents WHERE kind=? AND status='posted' AND document_date BETWEEN ? AND ?", [$kind, $from, $to])->fetchColumn();

$months = []; for ($i = 11; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
foreach ($q("SELECT DATE_FORMAT(document_date,'%Y-%m') m, SUM(amount) a FROM cdb_acc_documents WHERE kind=? AND status='posted' AND document_date>=? GROUP BY m", [$kind, array_key_first($months) . '-01'])->fetchAll(PDO::FETCH_ASSOC) as $r) if (isset($months[$r['m']])) $months[$r['m']] = (int) $r['a'];
$byAcc = array_map(fn($r) => [$r['name'], (int) $r['a']], $q("SELECT a.name, SUM(d.amount) a FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account WHERE d.kind=? AND d.status='posted' AND d.document_date BETWEEN ? AND ? GROUP BY a.id, a.name ORDER BY a DESC LIMIT 6", [$kind, $from, $to])->fetchAll(PDO::FETCH_ASSOC));
$byPayee = array_map(fn($r) => [$r['party'], (int) $r['a']], $q("SELECT party, SUM(amount) a FROM cdb_acc_documents WHERE kind=? AND status='posted' AND document_date BETWEEN ? AND ? GROUP BY party ORDER BY a DESC LIMIT 6", [$kind, $from, $to])->fetchAll(PDO::FETCH_ASSOC));

/* The list: everything in the period plus any draft still waiting, newest first */
$docs = $q("SELECT d.*, a.name account, a.code acode, b.name bank FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account LEFT JOIN cdb_acc_accounts b ON b.id=d.bank_account
    WHERE d.kind=? AND (d.status='draft' OR d.document_date BETWEEN ? AND ?) ORDER BY d.status='draft' DESC, d.document_date DESC, d.id DESC LIMIT 500", [$kind, $from, $to])->fetchAll(PDO::FETCH_ASSOC);
$marked = $isExp ? array_flip(array_map('intval', $q('SELECT document_id FROM cdb_acc_rebill')->fetchAll(PDO::FETCH_COLUMN))) : [];
$tally = ['all' => count($docs), 'draft' => 0, 'posted' => 0, 'void' => 0];
foreach ($docs as $r) if (isset($tally[$r['status']])) $tally[$r['status']]++;

$state = function (array $r) use ($isExp): array {
    if ($r['status'] === 'draft') return ['Waiting approval', 'warn'];
    if ($r['status'] === 'void') return [$r['journal_id'] ? 'Voided' : 'Cancelled', 'mute'];
    if ($isExp) return ['Paid', 'ok'];
    $out = (int) $r['amount'] - (int) $r['paid'];
    return $out <= 0 ? ['Paid', 'ok'] : ((int) $r['paid'] > 0 ? ['Part paid', 'info'] : ['Unpaid', 'warn']);
};
$mLabels = array_map(fn($m) => date('M', strtotime($m . '-01')), array_keys($months));
$defAcc = '';
foreach ($d['accounts'] as $a) if ($a['active'] && $a['type'] === 'expense' && $a['detail_type'] !== 'discount') { $defAcc = (string) $a['id']; break; }
$cmp = 'vs ' . $pFrom->format('j M') . ' – ' . $pTo->format('j M Y');
?>
<?php
$over = $isExp ? null : $q("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) a FROM cdb_acc_documents WHERE kind='bill' AND status='posted' AND amount>paid AND due_date<CURDATE()")->fetch(PDO::FETCH_ASSOC);
$soon = $isExp ? null : $q("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) a FROM cdb_acc_documents WHERE kind='bill' AND status='posted' AND amount>paid AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch(PDO::FETCH_ASSOC);
?>
<div class="acx-kpis acd-kpis" style="--n:<?= $isExp ? 4 : 6 ?>;--cols:<?= $isExp ? 4 : 3 ?>">
    <?= acc_kpi('receipt', 'orange', $isExp ? 'Spent in this period' : 'Billed in this period', acc_money($spent), $cnt . ' ' . $noun . ($cnt === 1 ? '' : 's') . ' · ' . $cmp, acc_delta($spent, $spentPrev), false, array_values($months)) ?>
    <?= acc_kpi('calendar', 'blue', 'This month', acc_money($month), 'last month ' . acc_money($monthPrev), acc_delta($month, $monthPrev), false) ?>
    <?= acc_kpi('clock', 'amber', 'Waiting for approval', acc_money((int) $drafts['a']), (int) $drafts['n'] . ' draft' . ((int) $drafts['n'] === 1 ? '' : 's') . ' to approve or cancel') ?>
    <?php if ($isExp): ?>
    <?= acc_kpi('users', 'violet', 'To bill customers', acc_money($rbDue), 'paid on a customer\'s behalf') ?>
    <?php else: ?>
    <?= acc_kpi('file', 'pink', 'Still owed to suppliers', acc_money($owed), 'approved bills not yet paid', null, false, [], 'accounting_reports.php?report=ap_summary') ?>
    <?= acc_kpi('alert', (int) $over['n'] ? 'pink' : 'green', 'Overdue', acc_money((int) $over['a']), (int) $over['n'] . ' bill' . ((int) $over['n'] === 1 ? '' : 's') . ' past due') ?>
    <?= acc_kpi('calendar', 'violet', 'Due in 7 days', acc_money((int) $soon['a']), (int) $soon['n'] . ' bill' . ((int) $soon['n'] === 1 ? '' : 's')) ?>
    <?php endif; ?>
</div>

<div class="acx-charts">
    <section class="acx-card wide acd-chart"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-chart" aria-hidden="true"></i></span><div><h2><?= $isExp ? 'Spending' : 'Bills' ?> by month</h2><p>Approved <?= h($noun) ?>s over the last 12 months</p></div></header>
        <?= acc_svgCombo($mLabels, [[$isExp ? 'Expenses' : 'Bills', array_values($months), 'var(--ch-5)']], null, ($isExp ? 'Spending' : 'Bills') . ' by month', false, 280) ?>
    </section>
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><div><h2>Where it goes</h2><p>By account, this period</p></div></header>
        <?= acc_hbars($byAcc, 'var(--ch-5)', 6) ?>
    </section>
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><h2>Top <?= $isExp ? 'payees' : 'suppliers' ?></h2><p><?= $isExp ? 'Who you paid most' : 'Biggest bills' ?>, this period</p></div></header>
        <?= acc_hbars($byPayee, 'var(--ch-2)', 6) ?>
    </section>
    <?php if (!$isExp): ?>
    <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><h2>Payables ageing</h2><p>Unpaid bills by days past due</p></div></header>
        <?= acc_ageing(acc_ageingTotals(acc_report($s, 'ap_summary', $from, $to))) ?>
    </section>
    <?php endif; ?>
</div>

<section class="ac-panel acd" data-acd-kind="<?= h($kind) ?>">
    <div class="acd-bar">
        <div><h2><?= $isExp ? 'Expenses' : 'Supplier bills' ?></h2><p>Every <?= h($noun) ?> in this period, plus drafts still waiting. Use the <b>⋯</b> button on a row to edit, approve or cancel.</p></div>
        <div class="acd-acts">
            <?php if ($isExp && $can['prepare']): ?><button type="button" class="sl-btn ghost" data-acd="import"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Import CSV</button><?php endif; ?>
            <?php if ($can['prepare']): ?><button type="button" class="sl-btn" data-acd="new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New <?= h($noun) ?></button><?php endif; ?>
        </div>
    </div>
    <div class="acd-tools">
        <div class="acd-chips" role="group" aria-label="Show">
            <?php foreach (['all' => 'All', 'draft' => 'Waiting approval', 'posted' => $isExp ? 'Paid' : 'Approved', 'void' => 'Cancelled / void'] as $k => $l): ?>
            <button type="button" data-acd-f="<?= $k ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>"><?= h($l) ?> <span><?= (int) $tally[$k] ?></span></button>
            <?php endforeach; ?>
        </div>
        <div class="acd-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Search payee, description, account or #" aria-label="Search <?= h($noun) ?>s" data-acd-q></div>
    </div>
    <?php if (!$docs): ?>
    <div class="ac-empty acd-empty"><span aria-hidden="true">—</span><p>No <?= h($noun) ?>s in this period yet.</p><?php if ($can['prepare']): ?><button type="button" class="sl-btn" data-acd="new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add the first <?= h($noun) ?></button><?php endif; ?></div>
    <?php else: ?>
    <div class="ac-table-wrap"><table class="ac-table acd-table">
        <thead><tr><th scope="col">#</th><th scope="col">Date</th><th scope="col"><?= $isExp ? 'Paid to' : 'Supplier' ?></th><th scope="col">Account</th><?php if (!$isExp): ?><th scope="col">Due</th><?php endif; ?><th scope="col" class="num">Amount</th><?php if (!$isExp): ?><th scope="col" class="num">Still owed</th><?php endif; ?><th scope="col">Status</th><th scope="col"><span class="sl-sr">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($docs as $r):
            [$st, $tone] = $state($r);
            $out = (int) $r['amount'] - (int) $r['paid'];
            $acts = [];
            if ($r['status'] === 'draft') {
                if ($can['prepare']) $acts[] = ['edit', 'Edit', 'edit'];
                if ($can['post']) $acts[] = ['approve', 'Approve & post', 'check'];
                if ($can['prepare']) $acts[] = ['cancel', 'Cancel', 'x'];
            } elseif ($r['status'] === 'posted') {
                if (!$isExp && $out > 0 && $can['post']) $acts[] = ['pay', 'Record payment', 'dollar'];
                if ($isExp && $can['prepare'] && !isset($marked[(int) $r['id']])) $acts[] = ['rebill', 'Bill to a customer', 'users'];
                if ($can['post'] && ($isExp || (int) $r['paid'] === 0)) $acts[] = ['void', 'Void', 'x'];
            }
            $row = ['id' => (int) $r['id'], 'party' => $r['party'], 'description' => $r['description'], 'date' => $r['document_date'], 'due' => $r['due_date'],
                'amount' => number_format($r['source_minor'] / 100, 2, '.', ''), 'currency' => $r['currency'], 'account' => (int) $r['expense_account'], 'bank' => (int) $r['bank_account'],
                'out' => number_format(max(0, $out) / 100, 2, '.', ''), 'label' => '#' . $r['id'] . ' · ' . $r['party'] . ' · ' . acc_money((int) $r['amount'])];
        ?>
        <tr data-st="<?= h($r['status']) ?>" data-row="<?= h(json_encode($row)) ?>">
            <td class="acd-id">#<?= (int) $r['id'] ?></td>
            <td class="acd-date"><?= h(date('j M Y', strtotime($r['document_date']))) ?></td>
            <td><b><?= h($r['party']) ?></b><small><?= h($r['description']) ?><?= isset($marked[(int) $r['id']]) ? ' · billed to customer' : '' ?></small></td>
            <td><?= h($r['account']) ?><?php if ($isExp && $r['bank']): ?><small>from <?= h($r['bank']) ?></small><?php endif; ?></td>
            <?php if (!$isExp): ?><td class="acd-date"><?= h(date('j M Y', strtotime($r['due_date']))) ?></td><?php endif; ?>
            <td class="num"><b><?= h(acc_money((int) $r['amount'])) ?></b><?php if ($r['currency'] !== 'GHS'): ?><small><?= h($r['currency'] . ' ' . number_format($r['source_minor'] / 100, 2)) ?></small><?php endif; ?></td>
            <?php if (!$isExp): ?><td class="num"><?= $r['status'] === 'posted' ? h(acc_money(max(0, $out))) : '—' ?></td><?php endif; ?>
            <td><span class="acd-st <?= $tone ?>"><?= h($st) ?></span></td>
            <td class="acd-m"><?php if ($acts): ?>
                <button type="button" class="acd-dots" popovertarget="acd_p<?= (int) $r['id'] ?>" aria-label="Actions for #<?= (int) $r['id'] ?>" aria-haspopup="menu"><i class="ic ic-sm i-more" aria-hidden="true"></i></button>
                <div class="acd-pop" id="acd_p<?= (int) $r['id'] ?>" popover role="menu"><?php foreach ($acts as [$a, $l, $ic]): ?><button type="button" role="menuitem" data-acd="<?= $a ?>"<?= in_array($a, ['cancel', 'void'], true) ? ' class="bad"' : '' ?>><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><?= h($l) ?></button><?php endforeach; ?></div>
            <?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="acd-none" hidden>Nothing matches. Try another filter or search.</p>
    <?php endif; ?>
</section>

<?php /* One pop-up for every action. Each action has its own form; the script shows the right one and fills it. */ ?>
<div class="sl-dialog" id="acd_dlg" hidden><div class="sl-modal acd-modal" role="dialog" aria-modal="true" aria-labelledby="acd_h">
    <div class="acd-mh"><div><h2 id="acd_h">New <?= h($noun) ?></h2><p id="acd_sub"></p></div><button type="button" class="sl-btn ghost sm" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
    <?php if ($can['prepare']): ?>
    <div data-acd-form="doc"><?php acc_form('document', ''); ?><input type="hidden" name="kind" value="<?= h($kind) ?>">
        <?php acc_field('party', $isExp ? 'Paid to' : 'Supplier'); acc_field('description', 'What was it for?'); acc_field('amount', 'Amount', 'number'); acc_select('currency', 'Currency', ['GHS' => 'GHS (Ghana cedis)', 'USD' => 'USD (US dollars)']);
        acc_field('date', $isExp ? 'Date paid' : 'Bill date', 'date', $today); acc_field('due', 'Due date', 'date', $today); acc_accountSelect('account', $isExp ? 'Expense account' : 'Expense / asset account', 'cost', $defAcc); if ($isExp) acc_accountSelect('bank', 'Paid from', 'bank'); ?>
        <p class="ac-note">It is saved as a draft and waits for approval. Nothing reaches the books until it is approved.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button><button class="ac-button" type="submit" data-acd-go>Save for approval</button></div></form></div>
    <div data-acd-form="cancel"><?php acc_form('document_cancel', ''); acc_field('reason', 'Why cancel it?'); ?>
        <p class="ac-note">The draft is cancelled. It stays in the audit trail.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Keep it</button><button class="ac-button bad" type="submit">Cancel this draft</button></div></form></div>
    <?php if ($isExp): ?>
    <div data-acd-form="rebill"><?php acc_form('rebill_mark', ''); ?><label>Customer<select name="customer" required><option value="">Choose…</option><?php foreach ($q("SELECT id,fname,lname,locker FROM cdb_users WHERE userlevel=1 AND active=1 ORDER BY fname,lname LIMIT 3000")->fetchAll(PDO::FETCH_ASSOC) as $c): ?><option value="<?= (int) $c['id'] ?>"><?= h(trim($c['fname'] . ' ' . $c['lname']) . ($c['locker'] ? ' · ' . $c['locker'] : '')) ?></option><?php endforeach; ?></select></label>
        <p class="ac-note">The next billing run charges this customer for it, once.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button><button class="ac-button" type="submit">Bill to customer</button></div></form></div>
    <div data-acd-form="import"><?php acc_form('expenses_import', ''); $hdr = 'reference,payee,date,due_date,description,amount,currency,account_code,bank_code'; ?>
        <label>CSV file<input type="file" accept=".csv,text/csv" data-bank-csv></label><label>CSV data<textarea name="csv" rows="6" required placeholder="<?= h($hdr) ?>"><?= h($hdr . "\n") ?></textarea></label>
        <p class="ac-note">Use these headers and at most 2,000 rows. If one row is wrong, nothing is imported.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button><button class="ac-button" type="submit">Import</button></div></form></div>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($can['post']): ?>
    <div data-acd-form="approve"><?php acc_form('approve', ''); ?>
        <p class="ac-note">Approving posts it to the books<?= $isExp ? ' and takes the money out of the account it was paid from' : ' as money owed to the supplier' ?>.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Not yet</button><button class="ac-button" type="submit">Approve &amp; post</button></div></form></div>
    <div data-acd-form="void"><?php acc_form('document_void', ''); acc_field('date', 'Correction date', 'date', $today); acc_field('reason', 'Why void it?'); ?>
        <p class="ac-note">A correcting entry reverses it on the date above. The original stays on record.</p>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Keep it</button><button class="ac-button bad" type="submit">Void</button></div></form></div>
    <?php if (!$isExp): ?>
    <div data-acd-form="pay"><?php acc_form('pay', ''); acc_accountSelect('bank', 'Pay from', 'bank'); acc_field('amount', 'Payment in GHS', 'number'); acc_field('date', 'Payment date', 'date', $today); ?>
        <div class="ac-form-actions"><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button><button class="ac-button" type="submit">Record payment</button></div></form></div>
    <?php endif; ?>
    <?php endif; ?>
</div></div>
<script>
(function () {
    var box = document.querySelector('.acd'), dlg = document.getElementById('acd_dlg');
    if (!box || !dlg) return;
    var noun = <?= json_encode($noun) ?>, f = 'all', q = '';
    var titles = { new: 'New ' + noun, edit: 'Edit ' + noun, approve: 'Approve ' + noun, cancel: 'Cancel draft', void: 'Void ' + noun, pay: 'Record a payment', rebill: 'Bill to a customer', import: 'Import expenses' };
    var formFor = { new: 'doc', edit: 'doc' };

    function open(act, row) {
        var key = formFor[act] || act, wrap = dlg.querySelector('[data-acd-form="' + key + '"]');
        if (!wrap) return;
        dlg.querySelectorAll('[data-acd-form]').forEach(function (w) { w.hidden = w !== wrap; });
        var form = wrap.querySelector('form'), el = form.elements;
        document.getElementById('acd_h').textContent = titles[act] || '';
        document.getElementById('acd_sub').textContent = row ? row.label : '';
        if (key === 'doc') {
            form.reset();
            el.action.value = act === 'edit' ? 'document_edit' : 'document';
            form.querySelector('[data-acd-go]').textContent = act === 'edit' ? 'Save changes' : 'Save for approval';
            if (row) ['party', 'description', 'date', 'due', 'amount', 'currency', 'account', 'bank'].forEach(function (k) { if (el[k] && row[k] !== undefined && row[k] !== 0) el[k].value = row[k]; });
        } else if (act === 'pay' && row) { el.amount.value = row.out; }
        el.id.value = row ? row.id : 0;
        dlg.hidden = false;
        var first = form.querySelector('input:not([type=hidden]),select,textarea,button[type=submit]');
        if (first) setTimeout(function () { first.focus(); }, 30);
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-acd]');
        if (!b) return;
        var pop = b.closest('.acd-pop'), tr = pop ? box.querySelector('[popovertarget="' + pop.id + '"]').closest('tr') : null;
        if (pop) pop.hidePopover();
        open(b.getAttribute('data-acd'), tr ? JSON.parse(tr.getAttribute('data-row')) : null);
    });
    /* each row menu is a popover (it sits above the scrolling list); place it under its button */
    function place(pop) {
        var r = box.querySelector('[popovertarget="' + pop.id + '"]').getBoundingClientRect();
        var top = r.bottom + 6; if (top + pop.offsetHeight > innerHeight - 8) top = Math.max(8, r.top - pop.offsetHeight - 6);
        pop.style.top = top + 'px'; pop.style.left = Math.max(8, r.right - pop.offsetWidth) + 'px';
    }
    box.querySelectorAll('.acd-pop').forEach(function (pop) {
        pop.addEventListener('toggle', function (e) {
            if (e.newState !== 'open') return;
            place(pop);
            var first = pop.querySelector('button'); if (first) first.focus({ preventScroll: true });
        });
    });
    window.addEventListener('scroll', function () { box.querySelectorAll('.acd-pop:popover-open').forEach(place); }, true);
    window.addEventListener('resize', function () { box.querySelectorAll('.acd-pop:popover-open').forEach(place); });

    function draw() {
        var shown = 0;
        box.querySelectorAll('tbody tr').forEach(function (tr) {
            var ok = (f === 'all' || tr.getAttribute('data-st') === f) && (!q || tr.textContent.toLowerCase().indexOf(q) > -1);
            tr.hidden = !ok; if (ok) shown++;
        });
        var none = box.querySelector('.acd-none'); if (none) none.hidden = shown > 0;
    }
    box.querySelectorAll('[data-acd-f]').forEach(function (c) {
        c.addEventListener('click', function () {
            f = c.getAttribute('data-acd-f');
            box.querySelectorAll('[data-acd-f]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === c)); });
            draw();
        });
    });
    var qi = box.querySelector('[data-acd-q]');
    if (qi) qi.addEventListener('input', function () { q = qi.value.trim().toLowerCase(); draw(); });
    if (/[?&]new=1/.test(location.search)) open('new', null);
})();
</script>
