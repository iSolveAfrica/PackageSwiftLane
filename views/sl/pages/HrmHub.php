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
<?php if (count($hrSec) > 1):
    $hrLedes = array_column((array) ($d['sections'] ?? []), 'lede', 'key');
    $hrBadge = (array) ($d['badges'] ?? []);
    $hrMeName = trim(($userData->fname ?? '') . ' ' . ($userData->lname ?? '')) ?: (string) ($userData->username ?? '');
    $hrMeRole = '';
    try { $hrMeRole = (string) sl_scalar('SELECT role_name FROM cdb_user_roles WHERE role_id = :r', [':r' => (int) ($userData->userlevel ?? 0)], ''); } catch (Throwable $e) {}
    $hrMeAv = !empty($userData->avatar) && stripos((string) $userData->avatar, 'blank') === false ? (function_exists('cdp_avatarUrl') ? cdp_avatarUrl($userData->avatar) : 'assets/' . ltrim((string) $userData->avatar, '/')) : '';
?>
<aside class="hrm-side" aria-label="HR &amp; Payroll">
  <a class="hrm-brand" href="hrm.php"><span class="hrm-brand-ic"><i class="ic i-users" aria-hidden="true"></i></span><span class="col"><b>HR &amp; Payroll</b><small><?= h($core->site_name ?? 'Swift Lane') ?></small></span></a>
  <label class="hrm-find"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Find a section" aria-label="Find an HR section" data-hrm-find autocomplete="off"></label>
  <nav class="hrm-subnav" aria-label="HR &amp; Payroll sections">
  <?php foreach ($hrGroups as $gLabel => $keys): $keys = array_values(array_filter($keys, fn($k) => isset($hrSec[$k]))); if (!$keys) continue; ?>
  <div class="hrm-subnav-group" data-hrm-group><span class="hrm-subnav-g"><?= h($gLabel) ?></span>
    <?php if ($gLabel === 'People'): ?><a href="attendance.php" title="Devices, phone check-in, late and absent reports" data-hrm-item="attendance time clock biometric zkteco check-in late absent"><span class="hrm-si"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><span class="grow">Time clock &amp; devices</span><i class="ic ic-sm i-right" aria-hidden="true" style="opacity:.35"></i></a><?php endif; ?>
    <?php foreach ($keys as $k): $n = (int) ($hrBadge[$k] ?? 0); ?><a href="hrm.php?view=<?= h($k) ?>" class="<?= $k === $v ? 'on' : '' ?>"<?= $k === $v ? ' aria-current="page"' : '' ?> title="<?= h($hrLedes[$k] ?? '') ?>" data-hrm-item="<?= h(strtolower($hrSec[$k] . ' ' . ($hrLedes[$k] ?? ''))) ?>"><span class="hrm-si"><i class="ic ic-sm i-<?= h($hrIcons[$k] ?? 'grid') ?>" aria-hidden="true"></i></span><span class="grow"><?= h($hrSec[$k]) ?></span><?php if ($n): ?><b class="hrm-badge" aria-label="<?= $n ?> waiting"><?= $n > 99 ? '99+' : $n ?></b><?php endif; ?></a><?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <p class="hrm-none" data-hrm-none hidden>No section matches.</p>
  </nav>
  <a class="hrm-me" href="hrm.php?view=my"><span class="hrm-me-av"<?= $hrMeAv ? ' style="background-image:url(\'' . h($hrMeAv) . '\')"' : '' ?>><?= $hrMeAv ? '' : h(sl_initials($hrMeName ?: 'Me')) ?></span><span class="col grow" style="min-width:0"><b><?= h($hrMeName ?: 'My HR') ?></b><small><?= h($hrMeRole ?: 'Payslips, leave and more') ?></small></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a>
</aside>
<script>(function(){var f=document.querySelector('[data-hrm-find]');if(!f)return;f.addEventListener('input',function(){var q=f.value.trim().toLowerCase(),any=false;document.querySelectorAll('[data-hrm-group]').forEach(function(g){var vis=0;g.querySelectorAll('[data-hrm-item]').forEach(function(a){var m=!q||a.dataset.hrmItem.indexOf(q)>-1;a.hidden=!m;if(m)vis++;});g.hidden=!vis;if(vis)any=true;});document.querySelector('[data-hrm-none]').hidden=any;});f.addEventListener('keydown',function(e){if(e.key==='Enter'){var a=document.querySelector('[data-hrm-item]:not([hidden])');if(a)location.href=a.href;}});})();</script>
<?php endif; ?>
<div class="ops hrm" data-hrm-view="<?= h($v) ?>">
<div class="hrm-hero">
  <span class="hrm-hero-ic t-<?= h(['dashboard' => 'blue', 'insights' => 'violet', 'employees' => 'blue', 'attendance' => 'green', 'leave' => 'amber', 'time' => 'violet', 'payroll' => 'green', 'approvals' => 'orange', 'loans' => 'amber', 'performance' => 'violet', 'training' => 'blue', 'cases' => 'pink', 'exits' => 'orange', 'reports' => 'blue', 'settings' => 'violet', 'my' => 'green'][$v] ?? 'blue') ?>"><i class="ic i-<?= h($hrIcons[$v] ?? 'grid') ?>" aria-hidden="true"></i></span>
  <div class="grow" style="min-width:0"><nav class="hrm-crumbs" aria-label="Breadcrumb"><a href="hrm.php">HR &amp; Payroll</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span><?= h($d['label'] ?? '') ?></span></nav><h1><?= h($d['label'] ?? 'HR & Payroll') ?></h1><p><?= h($d['lede'] ?? '') ?></p></div>
  <div class="hrm-actions" id="hrm_actions"></div>
</div>
<?php if (empty($d['ready'])): ?><div class="swl-ops-banner is-danger">The HR &amp; Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql and 2026_12_01_hrm_people_ops.sql (the database user needs the CREATE privilege).</div><?php endif; ?>
<section class="swl-ops-pane" id="hr_pane_<?= h($v) ?>" aria-live="polite"><div data-pane-body="<?= h($v) ?>"><p class="swl-ops-muted">Loading…</p></div></section>
<dialog class="hrm-dialog" id="hrm_dialog" aria-labelledby="hrm_dialog_title"><div class="hrm-dialog__head"><h2 id="hrm_dialog_title">…</h2><button type="button" class="hrm-x" data-close aria-label="Close">×</button></div><div class="hrm-dialog__body ops"></div></dialog>
</div>
</div>
