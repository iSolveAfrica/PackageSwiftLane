<?php
/** Cost Management (cost_management.php): dashboard, planning list, budget detail, budget form, reports, settings. Logic: helpers/cost_management.php. */
if (!isset($d)) { $d = []; }
$view = $d['view'] ?? 'dashboard';
$manage = !empty($d['manage']);
$err = $d['errors'] ?? [];
$money = fn($m, $c = 'GHS') => cm_fmt((int) $m, (string) $c);
$pill = function (string $s) { [$l, $c] = cm_statusPill($s); return sl_pill($l, $c); };
$bar = function (float $pct) {
    $cls = $pct > 100 ? 'over' : ($pct >= 75 ? 'warn' : 'ok');
    return '<div class="cm-use" title="' . h(number_format($pct, 1)) . '% used"><span class="cm-use-bar ' . $cls . '"><i style="width:' . (int) min(100, round($pct)) . '%"></i></span><b>' . h(number_format($pct, 1)) . '%</b></div>';
};
$fe = fn($k) => isset($err[$k]) ? '<span class="cm-ferr" role="alert">' . h($err[$k]) . '</span>' : '';
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$tabs = ['dashboard' => ['Dashboard', 'chart'], 'planning' => ['Budget Planning', 'dollar'], 'reports' => ['Reports', 'file']];
if ($manage) $tabs['settings'] = ['Settings', 'cog'];
$tabOn = ['plan' => 'planning', 'new' => 'planning', 'edit' => 'planning'][$view] ?? $view;
$pal = cm_palette();
?>
<div class="cm-page">
<div class="sl-head"><div><h1 class="sl-title">Costs</h1><p class="sl-lede">Plan budgets, get them approved and track spending against the ledger.</p></div>
  <?php if ($view !== 'unavailable'): ?><div class="row g8 wrap"><?php if ($view === 'dashboard' && $d['ai']): ?><button type="button" class="sl-btn ghost" aria-expanded="false" aria-controls="cm-ai" onclick="var b=document.getElementById('cm-ai');b.hidden=!b.hidden;this.setAttribute('aria-expanded',String(!b.hidden));if(!b.hidden)b.querySelector('input[name=question]').focus()"><i class="ic ic-sm i-ai" aria-hidden="true"></i>Ask Mr. GEE</button><?php endif; ?><?php if ($manage): ?><a class="sl-btn" href="cost_management.php?view=new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New budget</a><?php endif; ?></div><?php endif; ?>
</div>
<?php if ($view !== 'unavailable'): ?>
<nav class="sl-tabs cm-tabs" aria-label="Cost sections"><?php foreach ($tabs as $k => [$label, $ic]): ?><a class="<?= $tabOn === $k ? 'on' : '' ?>" href="cost_management.php?view=<?= h($k) ?>"<?= $tabOn === $k ? ' aria-current="page"' : '' ?>><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i> <?= h($label) ?></a><?php endforeach; ?></nav>
<?php endif; ?>
<?php if ($d['flash'] ?? ''): ?><div class="sl-banner ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<?php if ($d['error'] ?? ''): ?><div class="sl-banner bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<?php if ($view !== 'unavailable' && empty($d['ledger'])): ?><div class="sl-banner info" role="status"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>The accounting ledger is not set up yet, so actual spend shows as zero. Open Accounting once to install it.</span></div><?php endif; ?>

<?php if ($view === 'unavailable'): ?>
<section class="sl-card cm-empty"><h2 class="sl-ct">Costs is not available</h2><p class="mut">Its tables could not be installed. Ask an administrator to check the database connection and run migrations/2026_12_02_cost_management.sql.</p></section>

<?php elseif ($view === 'dashboard'): $dash = $d['dash']; $k = $dash['kpi']; $ccy = $dash['ccy']; ?>
<form class="sl-card cm-filters" method="get"><input type="hidden" name="view" value="dashboard">
  <label class="sl-field"><span class="sl-lab">Budget type</span><select class="sl-in" name="type"><option value="">All types</option><?php foreach ($d['types'] as $id => $t): ?><option value="<?= (int) $id ?>" <?= (int) $d['f']['type'] === $id ? 'selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Department</span><select class="sl-in" name="role"><option value="">All departments</option><?php foreach ($d['depts'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= (int) $d['f']['role'] === $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
  <button class="sl-btn ghost" type="submit">Apply</button>
  <span class="mut sm grow tr">Approved, open budgets · totals in <?= h($ccy) ?></span>
</form>
<?php if (!$dash['budgets']): ?>
<section class="sl-card cm-empty"><div class="cm-empty-ic"><i class="ic i-dollar" aria-hidden="true"></i></div><h2 class="sl-ct">No approved budgets yet</h2>
  <p class="mut">The dashboard tracks approved budgets against posted spending. <?= $manage ? 'Create a budget, allocate it by category and send it for approval.' : 'Budgets appear here once they are approved.' ?></p>
  <?php if ($manage): ?><a class="sl-btn" href="cost_management.php?view=new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Create a budget</a><?php endif; ?>
  <?php if ($dash['pendingApprovals']): ?><p><a href="cost_management.php?view=planning&status=pending"><?= (int) $dash['pendingApprovals'] ?> budget version<?= $dash['pendingApprovals'] === 1 ? '' : 's' ?> waiting for approval →</a></p><?php endif; ?>
</section>
<?php else: ?>
<div class="cm-kpis">
  <div class="sl-card cm-kpi"><span class="cm-kl">Total budget</span><b class="cm-kv"><?= h($money($k['budget'], $ccy)) ?></b><span class="mut sm"><?= count($dash['budgets']) ?> approved budget<?= count($dash['budgets']) === 1 ? '' : 's' ?></span></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Actual spend</span><b class="cm-kv"><?= h($money($k['actual'], $ccy)) ?></b><span class="mut sm">Posted expenses</span></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Commitments</span><b class="cm-kv"><?= h($money($k['commitments'], $ccy)) ?></b><span class="mut sm">Unpaid supplier bills</span></div>
  <div class="sl-card cm-kpi <?= $k['remaining'] < 0 ? 'neg' : '' ?>"><span class="cm-kl">Remaining</span><b class="cm-kv"><?= h($money($k['remaining'], $ccy)) ?></b><span class="mut sm"><?= $k['remaining'] < 0 ? 'Overspent' : 'Still available' ?></span></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Budget used</span><b class="cm-kv"><?= h(number_format($k['pct'], 1)) ?>%</b><?= $bar($k['pct']) ?></div>
</div>
<div class="cm-grid2">
  <section class="sl-card cm-chart"><div class="cm-ch"><h2 class="sl-ct">Budget vs actual by category</h2></div>
    <?= cm_svgBars(array_map(fn($c) => ['label' => $c['label'], 'values' => [$c['budget'], $c['actual']]], $dash['cats']), [['name' => 'Budget', 'color' => $pal['budget']], ['name' => 'Actual', 'color' => $pal['actual']]], ['ccy' => $ccy, 'flagOver' => true, 'title' => 'Budget vs actual by category']) ?>
  </section>
  <section class="sl-card cm-chart"><div class="cm-ch"><h2 class="sl-ct">Budget usage</h2></div>
    <?php $sl = [['label' => 'Spent', 'value' => min($k['actual'], max($k['budget'], $k['actual'])), 'color' => $k['over'] ? $pal['over'] : $pal['actual']], ['label' => 'Committed (not yet expensed)', 'value' => $k['pending'], 'color' => $pal['commit']], ['label' => 'Remaining', 'value' => max(0, $k['remaining']), 'color' => $pal['left']]]; ?>
    <div class="cm-donut-wrap"><?= cm_svgDonut($sl, number_format($k['pct'], 0) . '%', 'used', $ccy) ?>
      <ul class="cm-legend"><?php foreach ($sl as $s): ?><li><i style="background:<?= h($s['color']) ?>"></i><span><?= h($s['label']) ?></span><b><?= h($money($s['value'], $ccy)) ?></b></li><?php endforeach; ?></ul>
    </div>
  </section>
</div>
<div class="cm-grid2">
  <section class="sl-card cm-list"><div class="cm-ch"><h2 class="sl-ct">Over budget</h2><a class="mut sm" href="cost_management.php?view=reports&report=over">Report →</a></div>
    <?php if (!$dash['over']): ?><div class="sl-empty">Nothing is over budget</div><?php else: ?>
    <ul class="cm-rows"><?php foreach (array_slice($dash['over'], 0, 8) as $o): ?><li><a href="cost_management.php?view=plan&id=<?= (int) $o['budget']['id'] ?>"><b><?= h($o['budget']['name']) ?></b><span class="mut sm"><?= h($o['scope']) ?></span></a><span class="tr"><b class="cm-red">+<?= h($money($o['actual'] - $o['budgeted'], $o['ccy'])) ?></b><span class="mut sm"><?= h(number_format(cm_usagePct($o['actual'], $o['budgeted']), 0)) ?>% used</span></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
  <section class="sl-card cm-list"><div class="cm-ch"><h2 class="sl-ct">Recent alerts</h2><?php if ($dash['pendingApprovals']): ?><a class="sl-pill onway" href="cost_management.php?view=planning&status=pending"><?= (int) $dash['pendingApprovals'] ?> awaiting approval</a><?php endif; ?></div>
    <?php if (!$dash['alerts']): ?><div class="sl-empty">No alert levels crossed yet.</div><?php else: ?>
    <ul class="cm-rows"><?php foreach ($dash['alerts'] as $a): ?><li><a href="cost_management.php?view=plan&id=<?= (int) $a['budget_id'] ?>"><b><?= h($a['budget_name']) ?></b><span class="mut sm"><?= h($a['level_name']) ?> · <?= h(rtrim(rtrim($a['percent'], '0'), '.')) ?>% level · v<?= (int) $a['version_no'] ?></span></a><span class="tr mut sm"><?= h(sl_ago($a['sent_at'])) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
<?php if ($d['ai']): ?><section class="sl-card cm-ai" id="cm-ai" hidden data-cm-ai data-type="<?= (int) $d['f']['type'] ?>" data-role="<?= (int) $d['f']['role'] ?>">
  <div class="cm-ch"><h2 class="sl-ct"><i class="ic ic-sm i-ai" aria-hidden="true"></i> Ask Mr. GEE</h2><button class="sl-btn ghost sm" type="button" data-cm-ai-go>Explain these budgets</button></div>
  <form class="cm-ask" data-cm-ask><?= $csrf ?><input class="sl-in" name="question" maxlength="500" placeholder="Ask about budgets, e.g. “Which budget will run out first?”" aria-label="Ask about budgets"><button class="sl-btn" type="submit"><i class="ic ic-sm i-send" aria-hidden="true"></i>Ask</button></form>
  <div class="cm-ai-out" data-cm-ai-out aria-live="polite" hidden></div>
</section><?php endif; ?>
<?php endif; ?>

<?php elseif ($view === 'planning'): $f = $d['f']; ?>
<form class="sl-card cm-filters" method="get"><input type="hidden" name="view" value="planning">
  <label class="sl-field"><span class="sl-lab">Budget type</span><select class="sl-in" name="type"><option value="">All types</option><?php foreach ($d['types'] as $id => $t): ?><option value="<?= (int) $id ?>" <?= $f['type'] === $id ? 'selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Status</span><select class="sl-in" name="status"><option value="">All statuses</option><?php foreach (['draft', 'pending', 'approved', 'closed'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= h(cm_statusPill($s)[0]) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Department</span><select class="sl-in" name="role"><option value="">All</option><?php foreach ($d['depts'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= $f['role'] === $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field grow"><span class="sl-lab">Search</span><input class="sl-in" type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Name or number"></label>
  <button class="sl-btn ghost" type="submit">Apply</button><?php if ($f['type'] || $f['status'] || $f['role'] || $f['q'] !== ''): ?><a class="sl-btn ghost" href="cost_management.php?view=planning">Clear</a><?php endif; ?>
  <a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a>
</form>
<section class="sl-card cm-table">
  <?php if (!$d['rows']): ?><div class="sl-empty">No budgets<?= $f['type'] || $f['status'] || $f['role'] || $f['q'] !== '' ? ' match these filters' : ' yet' ?>.<?php if ($manage): ?> <a href="cost_management.php?view=new">Create one</a>.<?php endif; ?></div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">#</th><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Status</th><th scope="col" class="num">Budget</th><th scope="col" class="num">Actual</th><th scope="col">Usage</th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): $fig = $r['fig']; ?>
    <tr><td data-l="#" class="nw"><a href="cost_management.php?view=plan&id=<?= (int) $r['id'] ?>"><?= h($r['number']) ?></a></td>
      <td data-l="Name"><a class="cm-strong" href="cost_management.php?view=plan&id=<?= (int) $r['id'] ?>"><?= h($r['name']) ?></a><?php if ($r['dept_name']): ?><span class="sub mut sm"><?= h($r['dept_name']) ?></span><?php endif; ?><?php if ((int) $r['current_version'] > 1): ?><span class="sub mut sm">v<?= (int) $r['current_version'] ?><?= (int) $r['current_version'] !== (int) $r['approved_version'] ? ' (revision in progress)' : '' ?></span><?php endif; ?></td>
      <td data-l="Type"><?= h($r['type_name'] ?? '') ?></td>
      <td data-l="Start" class="nw"><?= h(sl_date($r['start_date'], 'j M Y')) ?></td><td data-l="End" class="nw"><?= h(sl_date($r['end_date'], 'j M Y')) ?></td>
      <td data-l="Status"><?= $pill($r['status']) ?></td>
      <td data-l="Budget" class="num nw"><?= h($money($fig['budget'], $r['currency'])) ?></td>
      <td data-l="Actual" class="num nw"><?= h($money($fig['actual'], $r['currency'])) ?></td>
      <td data-l="Usage"><?= $bar($fig['pct']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="mut sm cm-count"><?= count($d['rows']) ?> budget<?= count($d['rows']) === 1 ? '' : 's' ?></p>
  <?php endif; ?>
</section>

<?php elseif ($view === 'plan'): $b = $d['b']; $sv = $d['shown']; $fig = $sv['fig']; $cur = $d['current']; $ccy = $b['currency']; $st = $d['state']; ?>
<div class="cm-detail-head sl-card">
  <div><a class="mut sm" href="cost_management.php?view=planning">← Budget Planning</a>
    <h2 class="cm-h2"><?= h($b['name']) ?> <?= $pill($b['status']) ?></h2>
    <p class="mut sm"><?= h($b['number']) ?> · <?= h($b['type_name'] ?? '') ?><?= $b['dept_name'] ? ' · ' . h($b['dept_name']) : '' ?> · <?= h(sl_date($b['start_date'], 'j M Y')) ?> – <?= h(sl_date($b['end_date'], 'j M Y')) ?> · <?= h($ccy) ?></p>
    <?php if ($b['description']): ?><p class="cm-desc"><?= nl2br(h($b['description'])) ?></p><?php endif; ?>
  </div>
  <?php if ($manage && $b['status'] !== 'closed'): ?>
  <div class="cm-actions">
    <?php if ($cur && in_array($cur['status'], ['draft', 'rejected'], true)): ?>
      <a class="sl-btn ghost" href="cost_management.php?view=edit&id=<?= (int) $b['id'] ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit v<?= (int) $cur['version_no'] ?></a>
      <form method="post"><?= $csrf ?><input type="hidden" name="op" value="submit"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button class="sl-btn" type="submit"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send for approval</button></form>
      <form method="post" data-sl-confirm="<?= $b['approved_version'] ? 'Discard this draft version? The approved baseline stays.' : 'Delete this draft budget?' ?>"><?= $csrf ?><input type="hidden" name="op" value="discard"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button class="sl-btn ghost" type="submit"><i class="ic ic-sm i-trash" aria-hidden="true"></i><?= $b['approved_version'] ? 'Discard draft' : 'Delete' ?></button></form>
    <?php elseif ($b['status'] === 'approved' && (int) $b['current_version'] === (int) $b['approved_version']): ?>
      <details class="cm-pop"><summary class="sl-btn ghost"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Request adjustment</summary>
        <form method="post" class="cm-pop-body"><?= $csrf ?><input type="hidden" name="op" value="adjust"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <label class="sl-field"><span class="sl-lab">Reason for the adjustment <b class="req">*</b></span><textarea class="sl-in" name="reason" rows="3" required minlength="5" maxlength="500" placeholder="e.g. Fuel prices rose 18% in Q2"><?= h($d['post']['reason'] ?? '') ?></textarea><?= $fe('reason') ?></label>
          <p class="mut sm">A new draft version (v<?= (int) $b['current_version'] + 1 ?>) is created from the approved one. v<?= (int) $b['approved_version'] ?> stays as the baseline until the new version is approved.</p>
          <button class="sl-btn" type="submit">Create v<?= (int) $b['current_version'] + 1 ?></button></form></details>
      <details class="cm-pop"><summary class="sl-btn ghost"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Close</summary>
        <form method="post" class="cm-pop-body"><?= $csrf ?><input type="hidden" name="op" value="close"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <label class="sl-field"><span class="sl-lab">Closing note</span><input class="sl-in" name="reason" maxlength="500" placeholder="e.g. Year end"></label>
          <button class="sl-btn" type="submit">Close budget</button></form></details>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php if ($fig['rate_missing']): ?><div class="sl-banner" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>No exchange rate from <?= h($d['settings']['base_currency']) ?> to <?= h($ccy) ?> is set, so ledger amounts are shown unconverted. Add one in Settings › Currency Rates.</span></div><?php endif; ?>
<?php if ($fig['scope'] === 'company'): ?><div class="sl-banner info" role="status"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>No line is linked to a ledger account, so this budget is measured against all posted expenses in its period.</span></div><?php endif; ?>
<?php if (count($d['versions']) > 1): ?>
<nav class="sl-seg boxed cm-vseg" aria-label="Versions"><?php foreach (array_reverse($d['versions']) as $v): ?><a class="<?= (int) $v['version_no'] === (int) $sv['version_no'] ? 'on' : '' ?>" href="cost_management.php?view=plan&id=<?= (int) $b['id'] ?>&v=<?= (int) $v['version_no'] ?>">v<?= (int) $v['version_no'] ?><?= (int) $v['version_no'] === (int) $b['approved_version'] ? ' · baseline' : '' ?></a><?php endforeach; ?></nav>
<?php endif; ?>
<div class="cm-kpis">
  <div class="sl-card cm-kpi"><span class="cm-kl">Budget (v<?= (int) $sv['version_no'] ?>)</span><b class="cm-kv"><?= h($money($fig['budget'], $ccy)) ?></b><?= $pill($sv['status']) ?></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Actual</span><b class="cm-kv"><?= h($money($sv['var']['actual'], $ccy)) ?></b><span class="mut sm"><?= $sv['var']['frozen'] ? 'Frozen when superseded' : 'Posted expenses' ?></span></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Commitments</span><b class="cm-kv"><?= h($money($fig['commitments'], $ccy)) ?></b><span class="mut sm">Unpaid bills</span></div>
  <div class="sl-card cm-kpi <?= $sv['var']['variance'] < 0 ? 'neg' : '' ?>"><span class="cm-kl">Variance</span><b class="cm-kv"><?= h($money($sv['var']['variance'], $ccy)) ?></b><span class="mut sm"><?= $sv['var']['variance'] < 0 ? 'Over budget' : 'Under budget' ?></span></div>
  <div class="sl-card cm-kpi"><span class="cm-kl">Used</span><b class="cm-kv"><?= h(number_format($sv['var']['pct'], 1)) ?>%</b><?= $bar($sv['var']['pct']) ?><?php $hl = cm_highestLevel($sv['var']['pct'], $d['levels']); if ($hl): ?><span class="mut sm">Level: <?= h($hl['name']) ?> (<?= h(rtrim(rtrim($hl['percent'], '0'), '.')) ?>%)</span><?php endif; ?></div>
</div>
<div class="cm-grid2">
  <section class="sl-card cm-chart"><div class="cm-ch"><h2 class="sl-ct">Spending over time</h2><span class="mut sm">Cumulative actual vs straight-line budget</span></div>
    <?= cm_svgLine($d['monthly']['labels'], [['name' => 'Budget (straight line)', 'color' => '#a7a3d9', 'values' => $d['monthly']['budget'], 'dash' => true], ['name' => 'Actual', 'color' => $sv['var']['over'] ? $pal['over'] : $pal['actual'], 'values' => $d['monthly']['actual'], 'area' => true]], ['ccy' => $ccy, 'title' => 'Cumulative spending']) ?>
  </section>
  <section class="sl-card cm-chart"><div class="cm-ch"><h2 class="sl-ct">By category</h2></div>
    <?= cm_svgBars(array_map(fn($l) => ['label' => $l['category_name'] ?: 'Line', 'values' => [(int) $l['amount'], (int) ($l['actual'] ?? 0)]], $fig['lines']), [['name' => 'Budget', 'color' => $pal['budget']], ['name' => 'Actual', 'color' => $pal['actual']]], ['ccy' => $ccy, 'flagOver' => true, 'title' => 'Budget vs actual per line']) ?>
  </section>
</div>
<section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Allocation · v<?= (int) $sv['version_no'] ?></h2><?php if ($sv['status'] === 'approved'): ?><span class="mut sm"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Approved versions cannot be edited</span><?php endif; ?></div>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Category</th><th scope="col">Ledger account</th><th scope="col" class="num">Budget</th><th scope="col" class="num">Share</th><th scope="col" class="num">Actual</th><th scope="col" class="num">Variance</th><th scope="col">Usage</th></tr></thead><tbody>
  <?php foreach ($fig['lines'] as $l): $a = $l['actual']; ?>
    <tr><td data-l="Category"><b><?= h($l['category_name'] ?? '') ?></b><?php if ($l['note']): ?><span class="sub mut sm"><?= h($l['note']) ?></span><?php endif; ?></td>
      <td data-l="Account"><?= $l['account_id'] ? h($l['account_code'] . ' ' . $l['account_name']) : '<span class="mut">Not linked</span>' ?></td>
      <td data-l="Budget" class="num nw"><?= h($money($l['amount'], $ccy)) ?></td>
      <td data-l="Share" class="num"><?= $fig['budget'] > 0 ? h(number_format($l['amount'] / $fig['budget'] * 100, 1)) . '%' : '—' ?></td>
      <td data-l="Actual" class="num nw"><?= $a === null ? '<span class="mut">—</span>' : h($money($a, $ccy)) ?></td>
      <td data-l="Variance" class="num nw <?= $a !== null && $a > $l['amount'] ? 'cm-red' : '' ?>"><?= $a === null ? '<span class="mut">—</span>' : h($money($l['amount'] - $a, $ccy)) ?></td>
      <td data-l="Usage"><?= $a === null ? '<span class="mut sm">Link an account to track</span>' : $bar(cm_usagePct($a, (int) $l['amount'])) ?></td></tr>
  <?php endforeach; ?></tbody>
  <tfoot><tr><th scope="row" colspan="2">Total</th><td class="num nw"><b><?= h($money($fig['budget'], $ccy)) ?></b></td><td class="num">100%</td><td class="num nw"><b><?= h($money($fig['actual'], $ccy)) ?></b></td><td class="num nw"><b><?= h($money($fig['variance'], $ccy)) ?></b></td><td></td></tr></tfoot></table></div>
</section>
<div class="cm-grid2">
  <section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Versions</h2><a class="mut sm" href="cost_management.php?view=reports&report=adjustments&budget=<?= (int) $b['id'] ?>">Adjustment log →</a></div>
    <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Version</th><th scope="col">Reason</th><th scope="col">Status</th><th scope="col" class="num">Total</th><th scope="col" class="num">Variance</th></tr></thead><tbody>
    <?php foreach ($d['versions'] as $v): ?>
      <tr><td data-l="Version" class="nw"><a href="cost_management.php?view=plan&id=<?= (int) $b['id'] ?>&v=<?= (int) $v['version_no'] ?>"><b>v<?= (int) $v['version_no'] ?></b></a><span class="sub mut sm"><?= h(cm_userName((int) $v['created_by'])) ?> · <?= h(sl_date($v['created_at'], 'j M Y')) ?></span></td>
        <td data-l="Reason"><?= h($v['reason']) ?><?php if ($v['approved_at']): ?><span class="sub mut sm">Approved <?= h(sl_date($v['approved_at'], 'j M Y')) ?> by <?= h(cm_userName((int) $v['approved_by'])) ?></span><?php endif; ?></td>
        <td data-l="Status"><?= $v['superseded_at'] ? sl_pill('Superseded', 'plain') : $pill($v['status']) ?></td>
        <td data-l="Total" class="num nw"><?= h($money($v['total'], $ccy)) ?></td>
        <td data-l="Variance" class="num nw <?= $v['var']['variance'] < 0 ? 'cm-red' : '' ?>"><?= in_array($v['status'], ['approved'], true) ? h($money($v['var']['variance'], $ccy)) . ($v['var']['frozen'] ? ' <i class="ic ic-sm i-lock" title="Frozen at ' . h($money($v['var']['actual'], $ccy)) . ' actual when superseded" aria-label="frozen"></i>' : '') : '<span class="mut">—</span>' ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </section>
  <section class="sl-card cm-appr"><div class="cm-ch"><h2 class="sl-ct">Approval</h2></div>
    <?php if ($st): ?>
      <p class="mut sm">v<?= (int) $cur['version_no'] ?> sent <?= h(sl_ago($cur['submitted_at'])) ?> by <?= h(cm_userName((int) $cur['created_by'])) ?><?= $cur['reason'] ? ' — ' . h($cur['reason']) : '' ?></p>
      <ol class="cm-steps"><?php foreach ($st['steps'] as $s): $dec = $st['decisions'][(int) $s['id']] ?? ''; $isNext = $st['next']['step'] && (int) $st['next']['step']['id'] === (int) $s['id']; ?>
        <li class="<?= $dec ?: ($isNext ? 'next' : '') ?>"><span class="cm-dot"><?= $dec === 'approved' ? '✓' : ($dec === 'rejected' ? '✕' : (int) $s['step_order']) ?></span><span class="grow"><b><?= h($s['name']) ?></b><span class="sub mut sm"><?= $s['approver_user_id'] ? h(cm_userName((int) $s['approver_user_id'])) : ($s['approver_role_id'] ? h($d['depts'][(int) $s['approver_role_id']] ?? 'Role #' . (int) $s['approver_role_id']) : 'Any budget manager') ?></span></span><span class="mut sm"><?= $dec ? h(ucfirst($dec)) : ($isNext ? 'Waiting' : '') ?></span></li>
      <?php endforeach; ?></ol>
      <?php if ($d['canDecide']): ?>
      <form method="post" class="cm-decide"><?= $csrf ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
        <label class="sl-field"><span class="sl-lab">Note (required to reject)</span><input class="sl-in" name="note" maxlength="500" value="<?= h($d['post']['note'] ?? '') ?>"><?= $fe('note') ?></label>
        <div class="row g8"><button class="sl-btn" name="op" value="approve" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve step</button><button class="sl-btn ghost" name="op" value="reject" type="submit"><i class="ic ic-sm i-x" aria-hidden="true"></i>Reject</button></div>
      </form>
      <?php else: ?><p class="mut sm">Waiting for <?= h($st['next']['step']['name'] ?? 'the approver') ?>. You are not the approver for this step.</p><?php endif; ?>
    <?php elseif ($cur && $cur['status'] === 'rejected'): ?><p class="mut">v<?= (int) $cur['version_no'] ?> was rejected. Edit it and send it again.</p>
    <?php elseif ($cur && $cur['status'] === 'draft'): ?><p class="mut">v<?= (int) $cur['version_no'] ?> is a draft. Send it for approval when ready.</p>
    <?php else: ?><p class="mut">No approval is waiting.</p><?php endif; ?>
    <?php if ($d['history']): ?><h3 class="cm-h3">History</h3><ul class="cm-hist"><?php foreach ($d['history'] as $a): ?><li><?= sl_pill(ucfirst($a['decision']), $a['decision'] === 'approved' ? 'delivered' : 'pending') ?> <span><b>v<?= (int) $a['version_no'] ?></b> · <?= h($a['step_name']) ?> · <?= h(cm_userName((int) $a['decided_by'])) ?><?= $a['note'] !== '' ? ' — “' . h($a['note']) . '”' : '' ?></span><span class="mut sm"><?= h(sl_date($a['decided_at'], 'j M Y H:i')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<div class="cm-grid2">
  <section class="sl-card cm-list"><div class="cm-ch"><h2 class="sl-ct">Alerts sent</h2></div>
    <?php if (!$d['alerts']): ?><div class="sl-empty">No alert level crossed<?= $b['approved_version'] ? '' : ' (alerts start once the budget is approved)' ?>.</div><?php else: ?>
    <ul class="cm-rows"><?php foreach ($d['alerts'] as $a): ?><li><span><b><?= h($a['level_name']) ?></b><span class="mut sm"><?= h(rtrim(rtrim($a['percent'], '0'), '.')) ?>% level · v<?= (int) $a['version_no'] ?> · at <?= h(number_format((float) $a['usage_pct'], 1)) ?>% used · <?= (int) $a['notified'] ?> notified</span></span><span class="mut sm"><?= h(sl_date($a['sent_at'], 'j M Y H:i')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="sl-card cm-list"><div class="cm-ch"><h2 class="sl-ct">Audit trail</h2></div>
    <ul class="cm-rows cm-audit"><?php foreach ($d['audit'] as $a): ?><li><span><b><?= h(ucfirst(str_replace('_', ' ', $a['action']))) ?></b><span class="mut sm"><?= h(cm_userName((int) $a['actor']) ?: 'System') ?><?= $a['reason'] !== '' ? ' — ' . h($a['reason']) : '' ?></span></span><span class="mut sm"><?= h(sl_date($a['created_at'], 'j M Y H:i')) ?></span></li><?php endforeach; ?></ul>
  </section>
</div>

<?php elseif ($view === 'new' || $view === 'edit'): $fm = $d['form']; $ctx = $d['ctx']; $locked = $view === 'edit' && !empty($d['b']['approved_version']);
  $lines = $fm['lines'] ?: [['category_id' => '', 'account_id' => '', 'amount' => '', 'note' => '']]; ?>
<form class="cm-form" method="post" action="<?= h(sl_url()) ?>" data-cm-form novalidate>
  <?= $csrf ?><input type="hidden" name="op" value="save_budget"><input type="hidden" name="id" value="<?= (int) ($d['b']['id'] ?? 0) ?>">
  <section class="sl-card cm-fcard">
    <div class="cm-ch"><h2 class="sl-ct"><?= $view === 'new' ? 'New budget' : 'Edit ' . h($d['b']['number']) . ' · v' . (int) $d['cur']['version_no'] ?></h2><?php if ($view === 'edit'): ?><?= $pill($d['cur']['status']) ?><?php endif; ?></div>
    <?php if ($locked): ?><p class="sl-banner info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>This is adjustment v<?= (int) $d['cur']['version_no'] ?> (<?= h($d['cur']['reason']) ?>). Period, currency, type and department stay as approved; change the total and the allocation.</span></p><?php endif; ?>
    <div class="cm-fgrid">
      <label class="sl-field"><span class="sl-lab">Budget code</span><input class="sl-in" name="code" maxlength="40" value="<?= h($fm['code'] ?? '') ?>" placeholder="<?= h($d['nextNumber'] ?? '') ?>" <?= $locked ? 'readonly' : '' ?>><span class="mut sm"><?= $view === 'new' ? 'Leave empty to use the next number' : '' ?></span><?= $fe('code') ?></label>
      <label class="sl-field cm-span2"><span class="sl-lab">Budget name <b class="req">*</b></span><input class="sl-in" name="name" required maxlength="160" value="<?= h($fm['name'] ?? '') ?>" placeholder="e.g. Fleet operations 2027"><?= $fe('name') ?></label>
      <label class="sl-field"><span class="sl-lab">Budget type <b class="req">*</b></span><select class="sl-in" name="type_id" <?= $locked ? 'disabled' : '' ?>><?php foreach ($ctx['types'] as $id => $t): ?><option value="<?= (int) $id ?>" <?= (int) ($fm['type_id'] ?? 0) === $id ? 'selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select><?php if ($locked): ?><input type="hidden" name="type_id" value="<?= (int) $fm['type_id'] ?>"><?php endif; ?><?= $fe('type_id') ?></label>
      <label class="sl-field"><span class="sl-lab">Department</span><select class="sl-in" name="role_id" <?= $locked ? 'disabled' : '' ?>><option value="">Company-wide</option><?php foreach ($ctx['roles'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= (int) ($fm['role_id'] ?? 0) === $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select><?php if ($locked): ?><input type="hidden" name="role_id" value="<?= (int) $fm['role_id'] ?>"><?php endif; ?><?= $fe('role_id') ?></label>
      <label class="sl-field"><span class="sl-lab">Currency <b class="req">*</b></span><input class="sl-in" name="currency" list="cm-ccys" maxlength="3" value="<?= h($fm['currency'] ?? 'GHS') ?>" <?= $locked ? 'readonly' : '' ?>><datalist id="cm-ccys"><?php foreach ($d['currencies'] as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist><?= $fe('currency') ?></label>
      <label class="sl-field"><span class="sl-lab">Start date <b class="req">*</b></span><input class="sl-in" type="date" name="start_date" value="<?= h($fm['start_date'] ?? '') ?>" <?= $locked ? 'readonly' : '' ?>><?= $fe('start_date') ?></label>
      <label class="sl-field"><span class="sl-lab">End date <b class="req">*</b></span><input class="sl-in" type="date" name="end_date" value="<?= h($fm['end_date'] ?? '') ?>" <?= $locked ? 'readonly' : '' ?>><?= $fe('end_date') ?></label>
      <label class="sl-field"><span class="sl-lab">Total budget <b class="req">*</b></span><input class="sl-in num" name="total" inputmode="decimal" value="<?= h($fm['total'] ?? '') ?>" placeholder="0.00" data-cm-total><?= $fe('total') ?></label>
      <label class="sl-field cm-span3"><span class="sl-lab">Description</span><textarea class="sl-in" name="description" rows="2" maxlength="5000"><?= h($fm['description'] ?? '') ?></textarea></label>
    </div>
  </section>
  <section class="sl-card cm-fcard">
    <div class="cm-ch"><h2 class="sl-ct">Allocation by category</h2><div class="row g8 wrap"><button class="sl-btn ghost sm" type="button" data-cm-even><i class="ic ic-sm i-wand" aria-hidden="true"></i>Quick allocate all</button><button class="sl-btn ghost sm" type="button" data-cm-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add line</button></div></div>
    <p class="mut sm">Link a line to an expense account to track its actual spend. The lines must add up to the total.</p>
    <?= $fe('lines') ?>
    <div class="sl-tw"><table class="sl-table cm-alloc"><thead><tr><th scope="col">Category</th><th scope="col">Ledger account</th><th scope="col" class="num">Amount</th><th scope="col" class="num">% of total</th><th scope="col">Note</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
    <tbody data-cm-lines>
    <?php foreach ($lines as $l): ?>
      <tr data-cm-line>
        <td data-l="Category"><select class="sl-in" name="line_category[]" data-cm-cat aria-label="Category"><option value="">Choose…</option><?php foreach ($ctx['categories'] as $id => $c): ?><option value="<?= (int) $id ?>" data-acc="<?= (int) $c['account_id'] ?>" <?= (int) ($l['category_id'] ?? 0) === $id ? 'selected' : '' ?>><?= str_repeat('  ', (int) $c['depth']) . ((int) $c['depth'] ? '└ ' : '') . h($c['name']) ?></option><?php endforeach; ?></select></td>
        <td data-l="Account"><select class="sl-in" name="line_account[]" data-cm-acc aria-label="Ledger account"><option value="">Not linked</option><?php foreach ($ctx['accounts'] as $id => $a): ?><option value="<?= (int) $id ?>" <?= (int) ($l['account_id'] ?? 0) === $id ? 'selected' : '' ?>><?= h($a['code'] . ' ' . $a['name']) ?></option><?php endforeach; ?></select></td>
        <td data-l="Amount" class="num"><input class="sl-in num" name="line_amount[]" inputmode="decimal" value="<?= h($l['amount'] ?? '') ?>" placeholder="0.00" data-cm-amt aria-label="Amount"></td>
        <td data-l="%" class="num" data-cm-pct>—</td>
        <td data-l="Note"><input class="sl-in" name="line_note[]" maxlength="255" value="<?= h($l['note'] ?? '') ?>" aria-label="Note"></td>
        <td class="tr"><button class="sl-btn ghost sm" type="button" data-cm-del aria-label="Remove line">✕</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th scope="row" colspan="2">Allocated</th><td class="num" data-cm-sum>0.00</td><td class="num" data-cm-sumpct>0%</td><td colspan="2" data-cm-bal class="cm-bal"></td></tr></tfoot></table></div>
  </section>
  <div class="cm-formbar sl-card"><a class="sl-btn ghost" href="<?= $view === 'edit' ? 'cost_management.php?view=plan&id=' . (int) $d['b']['id'] : 'cost_management.php?view=planning' ?>">Cancel</a><span class="grow"></span>
    <button class="sl-btn ghost" type="submit">Save draft</button><button class="sl-btn" type="submit" name="and_submit" value="1"><i class="ic ic-sm i-send" aria-hidden="true"></i>Save &amp; send for approval</button></div>
</form>

<?php elseif ($view === 'reports'): $rep = $d['rep']; $f = $d['f']; $r = $d['report']; ?>
<nav class="sl-seg boxed cm-vseg" aria-label="Reports"><?php foreach (cm_reportList() as $k => $label): ?><a class="<?= $r === $k ? 'on' : '' ?>" href="cost_management.php?view=reports&report=<?= h($k) ?>"><?= h($label) ?></a><?php endforeach; ?></nav>
<form class="sl-card cm-filters" method="get"><input type="hidden" name="view" value="reports"><input type="hidden" name="report" value="<?= h($r) ?>">
  <?php if (in_array($r, ['bva', 'department', 'over'], true)): ?>
  <label class="sl-field"><span class="sl-lab">Budget type</span><select class="sl-in" name="type"><option value="">All types</option><?php foreach ($d['types'] as $id => $t): ?><option value="<?= (int) $id ?>" <?= $f['type'] === $id ? 'selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Status</span><select class="sl-in" name="status"><option value="">All</option><?php foreach (['draft', 'pending', 'approved', 'closed'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= h(cm_statusPill($s)[0]) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Department</span><select class="sl-in" name="role"><option value="">All</option><?php foreach ($d['depts'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= $f['role'] === $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
  <?php endif; ?>
  <?php if (in_array($r, ['adjustments', 'transactions'], true)): ?>
  <label class="sl-field"><span class="sl-lab">Budget</span><select class="sl-in" name="budget"><option value="">All budgets</option><?php foreach ($d['budgetsAll'] as $bb): ?><option value="<?= (int) $bb['id'] ?>" <?= $f['id'] === (int) $bb['id'] ? 'selected' : '' ?>><?= h($bb['number'] . ' · ' . $bb['name']) ?></option><?php endforeach; ?></select></label>
  <?php endif; ?>
  <?php if ($r === 'transactions'): ?>
  <label class="sl-field"><span class="sl-lab">Account</span><select class="sl-in" name="account"><option value="">All expense accounts</option><?php foreach ($d['accounts'] as $id => $a): ?><option value="<?= (int) $id ?>" <?= $f['account'] === $id ? 'selected' : '' ?>><?= h($a['code'] . ' ' . $a['name']) ?></option><?php endforeach; ?></select></label>
  <?php endif; ?>
  <label class="sl-field"><span class="sl-lab">From</span><input class="sl-in" type="date" name="from" value="<?= h($f['from']) ?>"></label>
  <label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" type="date" name="to" value="<?= h($f['to']) ?>"></label>
  <button class="sl-btn ghost" type="submit">Apply</button>
  <a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a>
</form>
<section class="sl-card cm-table">
  <div class="cm-ch cm-pad"><h2 class="sl-ct"><?= h(cm_reportList()[$r]) ?></h2><?php if (!empty($rep['note'])): ?><span class="mut sm"><?= h($rep['note']) ?></span><?php endif; ?></div>
  <?php if (!$rep['rows']): ?><div class="sl-empty">No rows for these filters.</div><?php else:
    $cell = function ($row, $k, $type) use ($money) {
        $v = $row[$k] ?? '';
        if ($v === null || $v === '') return '<span class="mut">—</span>';
        if ($type === 'money') return '<span class="' . ((int) $v < 0 ? 'cm-red' : '') . '">' . h($money($v, $row['ccy'] ?? 'GHS')) . '</span>';
        if ($type === 'pct') return h(number_format((float) $v, 1)) . '%';
        if ($type === 'date') return h(sl_date($v, strlen((string) $v) > 10 ? 'j M Y H:i' : 'j M Y') ?: $v);
        return h($v);
    }; ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><?php foreach ($rep['cols'] as $k => [$label, $type]): ?><th scope="col" class="<?= in_array($type, ['money', 'pct', 'int'], true) ? 'num' : '' ?>"><?= h($label) ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($rep['rows'] as $row): ?><tr><?php foreach ($rep['cols'] as $k => [$label, $type]): ?><td data-l="<?= h($label) ?>" class="<?= in_array($type, ['money', 'pct', 'int'], true) ? 'num nw' : '' ?>"><?= $cell($row, $k, $type) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  </tbody><?php if (!empty($rep['totals'])): ?><tfoot><tr><?php foreach ($rep['cols'] as $k => [$label, $type]): ?><td class="<?= in_array($type, ['money', 'pct', 'int'], true) ? 'num nw' : '' ?>"><b><?= isset($rep['totals'][$k]) ? $cell($rep['totals'], $k, $type) : '' ?></b></td><?php endforeach; ?></tr></tfoot><?php endif; ?></table></div>
  <p class="mut sm cm-count"><?= count($rep['rows']) ?> row<?= count($rep['rows']) === 1 ? '' : 's' ?></p>
  <?php endif; ?>
</section>

<?php elseif ($view === 'settings'): $g = $d['group']; $s = $d['settings']; $eid = $d['editId']; ?>
<div class="cm-settings">
  <nav class="sl-card cm-snav" aria-label="Settings groups"><?php foreach (cm_settingsGroups() as $k => $label): ?><a class="<?= $g === $k ? 'on' : '' ?>" href="cost_management.php?view=settings&group=<?= h($k) ?>"<?= $g === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?></a><?php endforeach; ?></nav>
  <div class="cm-sbody">
  <?php if ($g === 'general'): ?>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save">
      <h2 class="sl-ct">Budget numbering</h2>
      <div class="cm-fgrid">
        <label class="sl-field"><span class="sl-lab">Prefix</span><input class="sl-in" name="prefix" maxlength="20" value="<?= h($d['post']['prefix'] ?? $s['prefix']) ?>"><?= $fe('prefix') ?></label>
        <label class="sl-field"><span class="sl-lab">Next number</span><input class="sl-in" type="number" min="1" name="next_number" value="<?= h($d['post']['next_number'] ?? $s['next_number']) ?>"><?= $fe('next_number') ?></label>
        <label class="sl-field"><span class="sl-lab">Number format</span><select class="sl-in" name="number_format"><?php foreach (cm_numberFormats() as $k => $label): ?><option value="<?= h($k) ?>" <?= ($d['post']['number_format'] ?? $s['number_format']) === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select><?= $fe('number_format') ?></label>
        <label class="sl-field"><span class="sl-lab">Base currency (ledger)</span><input class="sl-in" name="base_currency" maxlength="3" value="<?= h($d['post']['base_currency'] ?? $s['base_currency']) ?>"><?= $fe('base_currency') ?></label>
      </div>
      <p class="mut sm">Next budget: <b><?= h(cm_formatNumber((string) $s['prefix'], (int) $s['next_number'], (string) $s['number_format'], date('Y-m-d'))) ?></b></p>
      <div><button class="sl-btn" type="submit">Save</button></div>
    </form>
    <section class="sl-card cm-list"><h2 class="sl-ct">Recent changes</h2><ul class="cm-rows cm-audit"><?php foreach ($d['audit'] as $a): ?><li><span><b><?= h(ucfirst(str_replace('_', ' ', $a['action']))) ?> · <?= h($a['entity']) ?> #<?= (int) $a['entity_id'] ?></b><span class="mut sm"><?= h(cm_userName((int) $a['actor']) ?: 'System') ?><?= $a['reason'] !== '' ? ' — ' . h($a['reason']) : '' ?></span></span><span class="mut sm"><?= h(sl_date($a['created_at'], 'j M Y H:i')) ?></span></li><?php endforeach; ?><?php if (!$d['audit']): ?><li class="mut">No changes yet.</li><?php endif; ?></ul></section>

  <?php elseif ($g === 'integration'): ?>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save">
      <h2 class="sl-ct">Data integration</h2>
      <p class="mut sm">Choose which posted sources count as actual spend. Everything comes from the accounting ledger; manual journals always count.</p>
      <?php foreach (['integrate_expenses' => ['Expenses', 'Expense documents and imported expenses (Accounting › Expenses).'], 'integrate_purchase' => ['Purchases', 'Supplier bills — their expense when posted, and their unpaid balance as commitments.'], 'integrate_payroll' => ['Payroll', 'Journals whose source starts with “payroll”. Payroll is only included once it is posted to the ledger.']] as $k => [$label, $help]): ?>
        <label class="cm-toggle"><input type="checkbox" name="<?= h($k) ?>" value="1" <?= (int) $s[$k] ? 'checked' : '' ?>><span><b><?= h($label) ?></b><span class="sub mut sm"><?= h($help) ?></span></span></label>
      <?php endforeach; ?>
      <div><button class="sl-btn" type="submit">Save</button></div>
    </form>

  <?php elseif ($g === 'types'): $edit = $d['types'][$eid] ?? null; ?>
    <section class="sl-card cm-table"><div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Budget type</th><th scope="col">Description</th><th scope="col">Status</th><th scope="col"></th></tr></thead><tbody>
      <?php foreach ($d['types'] as $id => $t): ?><tr><td data-l="Type"><b><?= h($t['name']) ?></b></td><td data-l="Description"><?= h($t['description']) ?></td><td data-l="Status"><?= (int) $t['active'] ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain') ?></td>
        <td class="tr nw"><a class="sl-btn ghost sm" href="cost_management.php?view=settings&group=types&edit=<?= (int) $id ?>">Edit</a> <form class="inline" method="post" data-sl-confirm="Delete this type?"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $id ?>"><button class="sl-btn ghost sm" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
      <?php if (!$d['types']): ?><tr><td colspan="4" class="sl-empty">No budget types yet.</td></tr><?php endif; ?>
    </tbody></table></div></section>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <h2 class="sl-ct"><?= $edit ? 'Edit type' : 'Add budget type' ?></h2>
      <div class="cm-fgrid"><label class="sl-field"><span class="sl-lab">Name <b class="req">*</b></span><input class="sl-in" name="name" maxlength="120" required value="<?= h($d['post']['name'] ?? $edit['name'] ?? '') ?>"><?= $fe('name') ?></label>
        <label class="sl-field cm-span2"><span class="sl-lab">Description</span><input class="sl-in" name="description" maxlength="255" value="<?= h($d['post']['description'] ?? $edit['description'] ?? '') ?>"></label></div>
      <?php if ($edit): ?><label class="cm-toggle"><input type="checkbox" name="active" value="1" <?= (int) $edit['active'] ? 'checked' : '' ?>><span>Active</span></label><?php endif; ?>
      <div class="row g8"><button class="sl-btn" type="submit">Save</button><?php if ($edit): ?><a class="sl-btn ghost" href="cost_management.php?view=settings&group=types">Cancel</a><?php endif; ?></div>
    </form>

  <?php elseif ($g === 'categories'): $edit = $d['cats'][$eid] ?? null; ?>
    <section class="sl-card cm-table"><div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Category</th><th scope="col">Code</th><th scope="col">Default account</th><th scope="col">Status</th><th scope="col"></th></tr></thead><tbody>
      <?php foreach ($d['cats'] as $id => $c): ?><tr><td data-l="Category"><span style="padding-left:<?= (int) $c['depth'] * 18 ?>px"><?= (int) $c['depth'] ? '└ ' : '' ?><b><?= h($c['name']) ?></b></span></td><td data-l="Code"><?= h($c['code']) ?></td>
        <td data-l="Account"><?= $c['account_id'] && isset($d['accounts'][(int) $c['account_id']]) ? h($d['accounts'][(int) $c['account_id']]['code'] . ' ' . $d['accounts'][(int) $c['account_id']]['name']) : '<span class="mut">—</span>' ?></td>
        <td data-l="Status"><?= (int) $c['active'] ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain') ?></td>
        <td class="tr nw"><a class="sl-btn ghost sm" href="cost_management.php?view=settings&group=categories&edit=<?= (int) $id ?>">Edit</a> <form class="inline" method="post" data-sl-confirm="Delete this category?"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $id ?>"><button class="sl-btn ghost sm" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
      <?php if (!$d['cats']): ?><tr><td colspan="5" class="sl-empty">No categories yet.</td></tr><?php endif; ?>
    </tbody></table></div></section>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <h2 class="sl-ct"><?= $edit ? 'Edit category' : 'Add budget category' ?></h2>
      <div class="cm-fgrid">
        <label class="sl-field"><span class="sl-lab">Name <b class="req">*</b></span><input class="sl-in" name="name" maxlength="120" required value="<?= h($d['post']['name'] ?? $edit['name'] ?? '') ?>"><?= $fe('name') ?></label>
        <label class="sl-field"><span class="sl-lab">Code</span><input class="sl-in" name="code" maxlength="30" value="<?= h($d['post']['code'] ?? $edit['code'] ?? '') ?>"></label>
        <label class="sl-field"><span class="sl-lab">Parent category</span><select class="sl-in" name="parent_id"><option value="">None (top level)</option><?php $pv = (int) ($d['post']['parent_id'] ?? $edit['parent_id'] ?? 0); foreach ($d['cats'] as $id => $c): if ($edit && $id === (int) $edit['id']) continue; ?><option value="<?= (int) $id ?>" <?= $pv === $id ? 'selected' : '' ?>><?= h($c['path']) ?></option><?php endforeach; ?></select><?= $fe('parent_id') ?></label>
        <label class="sl-field"><span class="sl-lab">Default ledger account</span><select class="sl-in" name="account_id"><option value="">None</option><?php $av = (int) ($d['post']['account_id'] ?? $edit['account_id'] ?? 0); foreach ($d['accounts'] as $id => $a): ?><option value="<?= (int) $id ?>" <?= $av === $id ? 'selected' : '' ?>><?= h($a['code'] . ' ' . $a['name']) ?></option><?php endforeach; ?></select><?= $fe('account_id') ?></label>
      </div>
      <?php if ($edit): ?><label class="cm-toggle"><input type="checkbox" name="active" value="1" <?= (int) $edit['active'] ? 'checked' : '' ?>><span>Active</span></label><?php endif; ?>
      <div class="row g8"><button class="sl-btn" type="submit">Save</button><?php if ($edit): ?><a class="sl-btn ghost" href="cost_management.php?view=settings&group=categories">Cancel</a><?php endif; ?></div>
    </form>

  <?php elseif ($g === 'approval'): $edit = null; foreach ($d['steps'] as $st) if ((int) $st['id'] === $eid) $edit = $st; ?>
    <section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Approval steps</h2><span class="mut sm">Steps run in order. With no active step, any budget manager approves.</span></div>
      <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Order</th><th scope="col">Step</th><th scope="col">Approver</th><th scope="col">Status</th><th scope="col"></th></tr></thead><tbody>
      <?php foreach ($d['steps'] as $st): ?><tr><td data-l="Order"><?= (int) $st['step_order'] ?></td><td data-l="Step"><b><?= h($st['name']) ?></b></td>
        <td data-l="Approver"><?= $st['approver_user_id'] ? h(cm_userName((int) $st['approver_user_id'])) : ($st['approver_role_id'] ? 'Role: ' . h($d['depts'][(int) $st['approver_role_id']] ?? '#' . (int) $st['approver_role_id']) : 'Any budget manager') ?></td>
        <td data-l="Status"><?= (int) $st['active'] ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain') ?></td>
        <td class="tr nw"><a class="sl-btn ghost sm" href="cost_management.php?view=settings&group=approval&edit=<?= (int) $st['id'] ?>">Edit</a> <form class="inline" method="post" data-sl-confirm="Remove this step?"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $st['id'] ?>"><button class="sl-btn ghost sm" type="submit">Remove</button></form></td></tr><?php endforeach; ?>
      <?php if (!$d['steps']): ?><tr><td colspan="5" class="sl-empty">No steps: any budget manager can approve.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <h2 class="sl-ct"><?= $edit ? 'Edit step' : 'Add approval step' ?></h2>
      <?php $who = $d['post']['approver'] ?? ($edit ? ($edit['approver_user_id'] ? 'u:' . $edit['approver_user_id'] : ($edit['approver_role_id'] ? 'r:' . $edit['approver_role_id'] : '')) : ''); ?>
      <div class="cm-fgrid">
        <label class="sl-field"><span class="sl-lab">Order</span><input class="sl-in" type="number" min="1" max="99" name="step_order" value="<?= h($d['post']['step_order'] ?? $edit['step_order'] ?? (count($d['steps']) + 1)) ?>"><?= $fe('step_order') ?></label>
        <label class="sl-field"><span class="sl-lab">Step name <b class="req">*</b></span><input class="sl-in" name="name" maxlength="120" required value="<?= h($d['post']['name'] ?? $edit['name'] ?? '') ?>" placeholder="e.g. Finance review"><?= $fe('name') ?></label>
        <label class="sl-field"><span class="sl-lab">Approver</span><select class="sl-in" name="approver"><option value="">Any budget manager</option>
          <optgroup label="Role"><?php foreach ($d['depts'] as $id => $nm): ?><option value="r:<?= (int) $id ?>" <?= $who === 'r:' . $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></optgroup>
          <optgroup label="Person"><?php foreach ($d['staff'] as $u): ?><option value="u:<?= (int) $u['id'] ?>" <?= $who === 'u:' . $u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?></option><?php endforeach; ?></optgroup></select><?= $fe('approver') ?></label>
      </div>
      <?php if ($edit): ?><label class="cm-toggle"><input type="checkbox" name="active" value="1" <?= (int) $edit['active'] ? 'checked' : '' ?>><span>Active</span></label><?php endif; ?>
      <div class="row g8"><button class="sl-btn" type="submit">Save</button><?php if ($edit): ?><a class="sl-btn ghost" href="cost_management.php?view=settings&group=approval">Cancel</a><?php endif; ?></div>
    </form>

  <?php elseif ($g === 'rates'): ?>
    <section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Currency rates</h2><span class="mut sm">1 unit of “from” = rate × “to”. The inverse is used when only the opposite pair exists.</span></div>
      <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">From</th><th scope="col">To</th><th scope="col" class="num">Rate</th><th scope="col">Updated</th><th scope="col"></th></tr></thead><tbody>
      <?php foreach ($d['rates'] as $rt): ?><tr><td data-l="From"><b><?= h($rt['from_ccy']) ?></b></td><td data-l="To"><b><?= h($rt['to_ccy']) ?></b></td><td data-l="Rate" class="num"><?= h(rtrim(rtrim($rt['rate'], '0'), '.')) ?></td><td data-l="Updated"><?= h(sl_date($rt['updated_at'], 'j M Y H:i')) ?> · <?= h(cm_userName((int) $rt['updated_by'])) ?></td>
        <td class="tr"><form class="inline" method="post" data-sl-confirm="Remove this rate?"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $rt['id'] ?>"><button class="sl-btn ghost sm" type="submit">Remove</button></form></td></tr><?php endforeach; ?>
      <?php if (!$d['rates']): ?><tr><td colspan="5" class="sl-empty">No rates yet. Budgets in <?= h($s['base_currency']) ?> need none.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save">
      <h2 class="sl-ct">Set a rate</h2>
      <div class="cm-fgrid"><label class="sl-field"><span class="sl-lab">From</span><input class="sl-in" name="from_ccy" maxlength="3" value="<?= h($d['post']['from_ccy'] ?? $s['base_currency']) ?>"></label>
        <label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" name="to_ccy" maxlength="3" value="<?= h($d['post']['to_ccy'] ?? 'USD') ?>"></label>
        <label class="sl-field"><span class="sl-lab">Rate</span><input class="sl-in" name="rate" inputmode="decimal" value="<?= h($d['post']['rate'] ?? '') ?>" placeholder="0.0650"><?= $fe('rate') ?></label></div>
      <div><button class="sl-btn" type="submit">Save rate</button></div>
    </form>
    <section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Rate change log</h2></div>
      <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">When</th><th scope="col">Pair</th><th scope="col" class="num">Old</th><th scope="col" class="num">New</th><th scope="col">By</th></tr></thead><tbody>
      <?php foreach ($d['rateLog'] as $lg): ?><tr><td data-l="When"><?= h(sl_date($lg['changed_at'], 'j M Y H:i')) ?></td><td data-l="Pair"><?= h($lg['from_ccy'] . ' → ' . $lg['to_ccy']) ?></td><td data-l="Old" class="num"><?= $lg['old_rate'] === null ? '—' : h(rtrim(rtrim($lg['old_rate'], '0'), '.')) ?></td><td data-l="New" class="num"><?= $lg['new_rate'] === null ? 'removed' : h(rtrim(rtrim($lg['new_rate'], '0'), '.')) ?></td><td data-l="By"><?= h(cm_userName((int) $lg['changed_by'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$d['rateLog']): ?><tr><td colspan="5" class="sl-empty">No changes yet.</td></tr><?php endif; ?>
      </tbody></table></div></section>

  <?php elseif ($g === 'alerts'): $edit = null; foreach ($d['levels'] as $lv) if ((int) $lv['id'] === $eid) $edit = $lv; ?>
    <section class="sl-card cm-table"><div class="cm-ch cm-pad"><h2 class="sl-ct">Budget alert levels</h2><span class="mut sm">Each level fires once per approved version when usage reaches it.</span></div>
      <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Level</th><th scope="col" class="num">Usage</th><th scope="col">Recipients</th><th scope="col">Status</th><th scope="col"></th></tr></thead><tbody>
      <?php foreach ($d['levels'] as $lv): $rec = array_filter(array_map('intval', (array) json_decode((string) $lv['recipients'], true))); ?><tr><td data-l="Level"><b><?= h($lv['name']) ?></b></td><td data-l="Usage" class="num"><?= h(rtrim(rtrim($lv['percent'], '0'), '.')) ?>%</td>
        <td data-l="Recipients"><?= $rec ? h(implode(', ', array_map(fn($u) => $d['staff'][$u]['name'] ?? cm_userName($u), $rec))) : '<span class="mut">In-app only</span>' ?></td>
        <td data-l="Status"><?= (int) $lv['active'] ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain') ?></td>
        <td class="tr nw"><a class="sl-btn ghost sm" href="cost_management.php?view=settings&group=alerts&edit=<?= (int) $lv['id'] ?>">Edit</a> <?php if ((int) $lv['active']): ?><form class="inline" method="post"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $lv['id'] ?>"><button class="sl-btn ghost sm" type="submit">Switch off</button></form><?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (!$d['levels']): ?><tr><td colspan="5" class="sl-empty">No alert levels yet.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <form class="sl-card cm-fcard" method="post"><?= $csrf ?><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <h2 class="sl-ct"><?= $edit ? 'Edit alert level' : 'Add alert level' ?></h2>
      <div class="cm-fgrid"><label class="sl-field"><span class="sl-lab">Name <b class="req">*</b></span><input class="sl-in" name="name" maxlength="80" required value="<?= h($d['post']['name'] ?? $edit['name'] ?? '') ?>" placeholder="e.g. Watch"></label>
        <label class="sl-field"><span class="sl-lab">Usage % <b class="req">*</b></span><input class="sl-in" name="percent" inputmode="decimal" value="<?= h($d['post']['percent'] ?? (isset($edit['percent']) ? rtrim(rtrim($edit['percent'], '0'), '.') : '')) ?>" placeholder="75"><?= $fe('percent') ?></label></div>
      <?php $sel = array_map('intval', (array) ($d['post']['recipients'] ?? json_decode((string) ($edit['recipients'] ?? '[]'), true))); ?>
      <fieldset class="cm-recip"><legend class="sl-lab">Email these people</legend><?php foreach ($d['staff'] as $u): ?><label><input type="checkbox" name="recipients[]" value="<?= (int) $u['id'] ?>" <?= in_array($u['id'], $sel, true) ? 'checked' : '' ?>> <?= h($u['name']) ?><?= $u['email'] === '' ? ' <span class="mut sm">(no email)</span>' : '' ?></label><?php endforeach; ?><?php if (!$d['staff']): ?><span class="mut sm">No staff found.</span><?php endif; ?></fieldset>
      <?php if ($edit): ?><label class="cm-toggle"><input type="checkbox" name="active" value="1" <?= (int) $edit['active'] ? 'checked' : '' ?>><span>Active</span></label><?php endif; ?>
      <div class="row g8"><button class="sl-btn" type="submit">Save</button><?php if ($edit): ?><a class="sl-btn ghost" href="cost_management.php?view=settings&group=alerts">Cancel</a><?php endif; ?></div>
    </form>
  <?php endif; ?>
  </div>
</div>
<?php endif; ?>
</div>

<script>
(function () {
  // Allocation table: live totals, % of total, balance, quick allocate, add/remove lines.
  var form = document.querySelector('[data-cm-form]');
  if (form) {
    var body = form.querySelector('[data-cm-lines]'), total = form.querySelector('[data-cm-total]');
    var minor = function (v) { v = String(v || '').replace(/[,\s]/g, ''); if (!/^\d+(\.\d{0,2})?$/.test(v)) return null; var p = v.split('.'); return parseInt(p[0], 10) * 100 + parseInt(((p[1] || '') + '00').slice(0, 2), 10); };
    var fmt = function (m) { return (m / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
    var recalc = function () {
      var t = minor(total.value) || 0, sum = 0;
      body.querySelectorAll('[data-cm-line]').forEach(function (tr) {
        var a = minor(tr.querySelector('[data-cm-amt]').value); sum += a || 0;
        tr.querySelector('[data-cm-pct]').textContent = t > 0 && a !== null ? (a / t * 100).toFixed(1) + '%' : '—';
      });
      form.querySelector('[data-cm-sum]').textContent = fmt(sum);
      form.querySelector('[data-cm-sumpct]').textContent = t > 0 ? (sum / t * 100).toFixed(1) + '%' : '—';
      var bal = form.querySelector('[data-cm-bal]'), diff = t - sum;
      bal.textContent = t === 0 ? '' : diff === 0 ? '✓ Balanced' : (diff > 0 ? fmt(diff) + ' left to allocate' : fmt(-diff) + ' over the total');
      bal.className = 'cm-bal ' + (t && diff === 0 ? 'ok' : t ? 'off' : '');
    };
    form.addEventListener('input', recalc);
    form.addEventListener('change', function (e) {
      if (e.target.matches('[data-cm-cat]')) {
        var acc = e.target.selectedOptions[0] && e.target.selectedOptions[0].getAttribute('data-acc'), sel = e.target.closest('tr').querySelector('[data-cm-acc]');
        if (acc && acc !== '0' && !sel.value) sel.value = acc;
      }
      recalc();
    });
    form.querySelector('[data-cm-add]').addEventListener('click', function () {
      var rows = body.querySelectorAll('[data-cm-line]'), tr = rows[rows.length - 1].cloneNode(true);
      tr.querySelectorAll('input,select').forEach(function (i) { i.value = ''; });
      body.appendChild(tr); tr.querySelector('select').focus(); recalc();
    });
    body.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cm-del]'); if (!b) return;
      var rows = body.querySelectorAll('[data-cm-line]');
      if (rows.length > 1) b.closest('tr').remove(); else b.closest('tr').querySelectorAll('input,select').forEach(function (i) { i.value = ''; });
      recalc();
    });
    form.querySelector('[data-cm-even]').addEventListener('click', function () {
      var t = minor(total.value);
      if (!t) { total.focus(); total.setCustomValidity('Enter the total first'); total.reportValidity(); total.setCustomValidity(''); return; }
      var rows = Array.prototype.filter.call(body.querySelectorAll('[data-cm-line]'), function (tr) { return tr.querySelector('[data-cm-cat]').value; });
      if (!rows.length) { SL.toast('Choose a category on at least one line first.', true); return; }
      var base = Math.floor(t / rows.length), rest = t - base * rows.length;
      rows.forEach(function (tr, i) { tr.querySelector('[data-cm-amt]').value = ((base + (i < rest ? 1 : 0)) / 100).toFixed(2); });
      recalc();
    });
    recalc();
  }
  // AI insights and questions.
  var ai = document.querySelector('[data-cm-ai]');
  if (ai) {
    var out = ai.querySelector('[data-cm-ai-out]'), ask = ai.querySelector('[data-cm-ask]'), go = ai.querySelector('[data-cm-ai-go]');
    var token = ask ? ask.querySelector('[name=_csrf_token]').value : '';
    var call = function (mode, q, btn) {
      if (!out) return;
      out.hidden = false; out.className = 'cm-ai-out busy'; out.textContent = 'Thinking…'; if (btn) btn.disabled = true;
      var fd = new FormData(); fd.append('_csrf_token', token); fd.append('mode', mode); fd.append('question', q || '');
      fd.append('type', ai.getAttribute('data-type')); fd.append('role', ai.getAttribute('data-role'));
      fetch('ajax/sl/cost_management_ai.php', {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-CSRF-Token': token}})
        .then(function (r) { return r.json(); })
        .then(function (j) { out.className = 'cm-ai-out' + (j.success ? '' : ' bad'); out.textContent = j.text || 'No answer.'; })
        .catch(function () { out.className = 'cm-ai-out bad'; out.textContent = 'Mr. GEE could not be reached. Try again.'; })
        .finally(function () { if (btn) btn.disabled = false; });
    };
    if (go) go.addEventListener('click', function () { call('insights', '', go); });
    if (ask) ask.addEventListener('submit', function (e) { e.preventDefault(); var q = ask.question.value.trim(); if (q.length >= 3) call('ask', q, ask.querySelector('button')); });
  }
})();
</script>
