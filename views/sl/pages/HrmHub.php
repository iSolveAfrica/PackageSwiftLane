<?php
/** HrmHub - HR & Payroll section (hrm.php?view=…). The view body is filled by dataJs/hrm_hub.js from ajax/hrm/hrm_ajax.php. */
if (!isset($d)) { $d = []; }
$v = $d['view'] ?? 'my';
?>
<?php
$hrGroups = [
    'Overview' => ['dashboard', 'insights'],
    'People' => ['employees', 'attendance', 'leave', 'time'],
    'Pay' => ['payroll', 'approvals', 'loans'],
    'Growth' => ['performance', 'training'],
    'Cases & exits' => ['cases', 'exits'],
    'Reports & settings' => ['reports', 'settings'],
    'Me' => ['my'],
];
$hrIcons = ['dashboard' => 'grid', 'insights' => 'spark', 'employees' => 'users', 'attendance' => 'pin', 'leave' => 'calendar', 'time' => 'clock', 'payroll' => 'dollar',
    'approvals' => 'check', 'loans' => 'card', 'performance' => 'star', 'training' => 'book', 'cases' => 'flag', 'exits' => 'logout', 'reports' => 'chart', 'settings' => 'cog', 'my' => 'user'];
$hrSec = array_column((array) ($d['sections'] ?? []), 'label', 'key');
?>
<div class="hrm-shell">
<?php if (count($hrSec) > 1): ?>
<nav class="hrm-subnav" aria-label="HR &amp; Payroll sections">
  <a class="hrm-subnav-head" href="hrm.php"><i class="ic i-users" aria-hidden="true"></i><span>HR &amp; Payroll</span></a>
  <?php foreach ($hrGroups as $gLabel => $keys): $keys = array_values(array_filter($keys, fn($k) => isset($hrSec[$k]))); if (!$keys) continue; ?>
  <div class="hrm-subnav-group"><span class="hrm-subnav-g"><?= h($gLabel) ?></span>
    <?php foreach ($keys as $k): ?><a href="hrm.php?view=<?= h($k) ?>" class="<?= $k === $v ? 'on' : '' ?>"<?= $k === $v ? ' aria-current="page"' : '' ?>><i class="ic ic-sm i-<?= h($hrIcons[$k] ?? 'grid') ?>" aria-hidden="true"></i><span><?= h($hrSec[$k]) ?></span></a><?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="ops hrm" data-hrm-view="<?= h($v) ?>">
<div class="hrm-hero"><div><p class="hrm-kicker">HR &amp; Payroll</p><h1><?= h($d['label'] ?? 'HR & Payroll') ?></h1><p><?= h($d['lede'] ?? '') ?></p></div>
<div class="hrm-actions" id="hrm_actions"></div></div>
<?php if (empty($d['ready'])): ?><div class="swl-ops-banner is-danger">The HR &amp; Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql and 2026_12_01_hrm_people_ops.sql (the database user needs the CREATE privilege).</div><?php endif; ?>
<section class="swl-ops-pane" id="hr_pane_<?= h($v) ?>" aria-live="polite"><div data-pane-body="<?= h($v) ?>"><p class="swl-ops-muted">Loading…</p></div></section>
<dialog class="hrm-dialog" id="hrm_dialog" aria-labelledby="hrm_dialog_title"><div class="hrm-dialog__head"><h2 id="hrm_dialog_title">…</h2><button type="button" class="hrm-x" data-close aria-label="Close">×</button></div><div class="hrm-dialog__body ops"></div></dialog>
</div>
</div>
