<?php
/**
 * M-StaffHub: Staff & branches on a phone (staff_hub.php, ops rank 2+ as checked by the controller).
 * The web page loads its panes by AJAX; the phone screen reads the same helpers directly
 * (helpers/staffops.php cdp_staffBranches / cdp_staffShifts, scoped to the viewer's branches).
 * Planning and cancelling a shift post to ajax/staffops/staffops_ajax.php (save_shift, cancel_shift), which checks the rights again.
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$hub = !empty($d['ready']) ? sl_ppStaffHub((int) ($_GET['branch'] ?? 0)) : ['branches' => [], 'branch' => 0, 'rows' => [], 'on' => 0, 'late' => 0, 'total' => 0];
$canPlan = !empty($d['ready']) && cdp_staffCan('shifts.manage');
$plan = $canPlan ? array_values(array_filter($hub['branches'], fn($b) => cdp_staffCan('shifts.manage', $b['id']))) : [];
if ($canPlan && $plan) {
    $opt = fn($v, $l, $on = false) => '<option value="' . h((string) $v) . '"' . ($on ? ' selected' : '') . '>' . h($l) . '</option>';
    $people = ''; foreach (cdp_staffDirectory() as $p) if ((int) $p->active) $people .= $opt((int) $p->id, trim($p->fname . ' ' . $p->lname) ?: $p->username);
    $places = ''; foreach ($plan as $b) $places .= $opt($b['id'], $b['name'], $b['id'] === $hub['branch']);
    sl_phoneSheet('shift', 'Plan a shift', '<form class="v2-shb" id="sh-form">'
        . '<label class="mx-f"><small>Staff member</small><select class="mx-in" name="user_id" required><option value="">Choose</option>' . $people . '</select></label>'
        . '<label class="mx-f"><small>Branch</small><select class="mx-in" name="branch_id" required>' . $places . '</select></label>'
        . '<label class="mx-f"><small>Date</small><input class="mx-in" type="date" name="shift_date" value="' . date('Y-m-d') . '" required></label>'
        . '<div class="mx-two"><label class="mx-f"><small>Start</small><input class="mx-in" type="time" name="start_time" value="08:00" required></label><label class="mx-f"><small>End</small><input class="mx-in" type="time" name="end_time" value="17:00" required></label></div>'
        . '<label class="mx-f"><small>Note</small><input class="mx-in" name="note" maxlength="190" placeholder="optional"></label>'
        . '<div class="mx-btns"><button type="submit" class="mx-btn">Save shift</button></div></form>');
    sl_phoneSheet('shift-off', 'Cancel this shift?', '<div class="v2-shb"><p class="mx-note" id="sh-off-t"></p><div class="mx-btns"><button type="button" class="mx-btn bad" id="sh-off">Cancel the shift</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Staff & branches', '', 'menu.php', [$user->cdp_hasPermission('view_user_list') || cdp_opsRank($user) >= 3 ? ['icon' => 'key', 'label' => 'Accounts and roles', 'href' => sl_route('StaffRoles')] : null]) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The staff tables could not be created. The database user needs the CREATE privilege once.</span></div><?php endif; ?>
<?php if ($hub['branches']): ?>
<nav class="mx-seg" aria-label="Branch">
  <a class="<?= !$hub['branch'] ? 'on' : '' ?>" href="<?= h(sl_url(['branch' => null])) ?>">All branches</a>
<?php foreach ($hub['branches'] as $b): ?>
  <a class="<?= $b['id'] === $hub['branch'] ? 'on' : '' ?>" href="<?= h(sl_url(['branch' => $b['id']])) ?>"<?= $b['id'] === $hub['branch'] ? ' aria-current="true"' : '' ?>><?= h($b['name']) ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<?php $bw = $hub['branch'] ? ' AND s.branch_id = ' . (int) $hub['branch'] : ''; $scope = !empty($d['ready']) ? cdp_staffScopeSql('s.branch_id') . $bw : '0'; ?>
<section class="mx-k c2">
  <?= sl_gKpi('users', 'On shift', (string) (int) $hub['on'], ['note' => 'of ' . (int) $hub['total'] . ' planned', 'spark' => sl_ppDays("cdb_staff_shifts s WHERE $scope AND s.check_in_at IS NOT NULL AND s.shift_date <= CURDATE()", 's.shift_date')]) ?>
  <?= sl_gKpi('clock', 'Checked in late', (string) (int) $hub['late'], ['note' => $hub['late'] ? 'after the start time' : '', 'tone' => 'warn', 'spark' => sl_ppDays("cdb_staff_shifts s WHERE $scope AND s.shift_date <= CURDATE() AND s.check_in_at >= TIMESTAMP(s.shift_date, s.start_time) + INTERVAL 1 MINUTE", 's.shift_date')]) ?>
</section>
<div class="mx-sec"><h2>Today</h2></div>
<?php if ($hub['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($hub['rows'] as $r): ?>
  <div class="mx-row"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h($r['sub']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['pill'][1]) ?>"><?= h($r['pill'][0]) ?></span></span><?php if ($r['open'] && $plan && cdp_staffCan('shifts.manage', $r['branch'])): ?><button type="button" class="mx-ib" data-sheet="shift-off" data-shift="<?= (int) $r['id'] ?>" data-who="<?= h($r['name']) ?>" aria-haspopup="dialog" aria-label="Cancel the shift of <?= h($r['name']) ?>"><i class="ic ic-sm i-x" aria-hidden="true"></i></button><?php endif; ?></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('clock', 'No shifts planned today', $plan ? 'Plan one below and it shows here.' : ($hub['branches'] ? 'A branch manager plans the shifts.' : 'Add a branch first, then plan shifts.')) ?>
<?php endif; ?>
<?php if ($plan): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="shift" aria-haspopup="dialog">Plan a shift</button></div><?php endif; ?>
</main>
<?php if ($plan): ?>
<script>
window.addEventListener('load', function () {
  var url = 'ajax/staffops/staffops_ajax.php?action=', f = document.getElementById('sh-form'), off = document.getElementById('sh-off'), id = 0;
  function send(action, data, ok, btn) {
    btn.disabled = true;
    SL.post(url + action, data).then(function (j) {
      if (j && j.ok) { SL.toast(ok); setTimeout(function () { location.replace(location.href); }, 700); return; }
      SL.toast((j && (j.error || j.message)) || 'Could not save', true); btn.disabled = false;
    }).catch(function () { SL.toast('No connection. Try again.', true); btn.disabled = false; });
  }
  f.addEventListener('submit', function (e) { e.preventDefault(); if (f.reportValidity()) send('save_shift', new FormData(f), 'Shift saved', f.querySelector('[type=submit]')); });
  document.getElementById('sheet-shift-off').addEventListener('v2:open', function (e) { var b = e.detail.from; id = b.getAttribute('data-shift'); document.getElementById('sh-off-t').textContent = b.getAttribute('data-who') + ' is taken off today’s plan.'; });
  off.addEventListener('click', function () { send('cancel_shift', { id: id }, 'Shift cancelled', off); });
});
</script>
<?php endif; ?>
