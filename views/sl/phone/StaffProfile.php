<?php
/**
 * M-StaffProfile: one staff member on a phone (staff_profile.php?user=ID; own profile without ?user, also "My HR").
 * $d = views/sl/data/staff_profile.php (same data as the web page, already permission-scoped: hrSee, paySee, canEdit…).
 * Sections in the design's order: profile card, section tabs, Contact, Role & permissions, Attendance · last 30 days,
 * Pay, Activity, Documents, actions.
 */
$slPhone['scripts'][] = 'dataJs/sl/phone_hrm.js';
$tab = in_array($_GET['tab'] ?? '', ['overview', 'performance', 'attendance', 'records', 'access', 'activity'], true) ? $_GET['tab'] : 'overview';
$self = !empty($d['self']);
$title = $self ? 'My profile' : (string) $d['name'];
require_once __DIR__ . '/_g.php';
// Edit screens with their own rules: riders' accounts (drivers_edit.php: permission drivers_edit, others only for an administrator), staff (users_edit.php: own profile, or edit_user as an administrator).
$editUrl = $d['isDriver'] ? 'drivers_edit.php' : 'users_edit.php';
$mayEdit = $d['isDriver'] ? $user->cdp_hasPermission('drivers_edit') && ($self || $user->cdp_is_Admin()) : ($self || ($user->cdp_hasPermission('edit_user') && $user->cdp_is_Admin()));
$editUrl = $mayEdit ? $editUrl . '?user=' . (int) $d['id'] : ($self ? 'my_photo.php' : '');
$editLabel = $mayEdit ? 'Edit account' : 'Photo and name';
$back = $self ? sl_route('Main') : ($user->cdp_hasPermission('view_user_list') ? sl_route('StaffRoles') : sl_route('Main'));
$emp = array_column((array) $d['empInfo'], 'v', 'l');
$sub = trim(($d['title'] ?: $d['role']) . ' · ' . ($d['branch'] !== '—' ? $d['branch'] : implode(', ', array_column((array) $d['depts'], 'name'))), ' ·');
$kpiBy = array_column((array) $d['kpis'], null, 'l');
$ann = null;
foreach ((array) $d['leave'] as $l) if (stripos((string) $l['name'], 'annual') !== false) { $ann = $l; break; }
if (!$ann && $d['leave']) $ann = $d['leave'][0];
$leaveLeft = $ann ? rtrim(rtrim(number_format((float) $ann['balance'], 1), '0'), '.') . ' d' : '—';
$att = (array) ($d['attSum'] ?? []);
$sinceRaw = $emp['Hired'] ?? ($d['joined'] !== '—' ? $d['joined'] : '');
$since = $sinceRaw ? date('M Y', strtotime($sinceRaw)) : '—';
$payType = $emp['Pay'] ?? '';
$payType = $payType !== '' ? ucfirst(trim(explode('·', $payType)[0])) : ($d['isDriver'] ? 'Rider' : '—');
$payType = ['Salary' => 'Salaried', 'Hourly' => 'Hourly', 'Daily' => 'Daily-rated'][$payType] ?? $payType;
$phoneHref = $d['phone'] !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', (string) $d['phone']) : '';
$waHref = $d['phone'] !== '' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', (string) $d['phone']) : '';
$modOn = array_sum(array_map(fn($m) => (int) $m['on'], (array) $d['byModule']));
$allowedMods = array_map(fn($m) => sl_permModuleInfo($m['n'])[0], array_slice(array_filter((array) $d['byModule'], fn($m) => (int) $m['on'] > 0), 0, 4));
$removed = array_map(fn($o) => $o['name'], array_filter((array) $d['overrides'], fn($o) => !$o['on']));
$added = array_map(fn($o) => $o['name'], array_filter((array) $d['overrides'], fn($o) => $o['on']));
$lastLogin = $d['logins'] ? $d['logins'][0] : null;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?= sl_gTop($title, '', $back, [
    $d['canEdit'] && $editUrl !== '' ? ['icon' => 'edit', 'label' => $editLabel, 'href' => $editUrl] : null,
    $d['canAccess'] ? ['icon' => 'key', 'label' => 'Permissions', 'href' => 'permission_catalogue.php?user=' . (int) $d['id']] : null,
    ['icon' => 'clock', 'label' => 'Attendance', 'href' => sl_route('Attendance') . ($self ? '?view=me' : '?view=daily&staff=' . (int) $d['id'])],
    $self ? ['icon' => 'shield', 'label' => 'Security', 'href' => sl_route('AccountSecurity')] : null,
]) ?>
<main class="mx-body">
<section class="mx-card nc-pf">
<div class="nc-pfh"><span class="nc-pic"><?= h($d['ini']) ?><?php if ($d['online']): ?><i aria-label="Online"></i><?php endif; ?></span>
<div class="mx-rm"><b><?= h($d['name']) ?></b><small><?= h($sub) ?></small>
<div class="nc-badges"><?= sl_pill($d['badge']['label'] ?: $d['role'], 'transit') ?><?php if ($emp['Grade'] ?? ''): ?><?= sl_pill('Grade ' . $emp['Grade'], 'plain') ?><?php elseif ($d['rid']): ?><?= sl_pill('Level ' . (int) $d['rid'], 'plain') ?><?php endif; ?><?= sl_pill($d['status'][0], $d['status'][1]) ?><?php if ($self): ?><?= sl_pill('You', 'plain') ?><?php endif; ?></div>
</div></div>
<div class="nc-3"><span><small>Employee no.</small><b><?= h($d['empNo'] ?: '—') ?></b></span><span><small>Since</small><b><?= h($since) ?></b></span><span><small>Pay type</small><b><?= h($payType) ?></b></span></div>
<?php if (!$self && $phoneHref !== ''): ?>
<div class="mx-two"><a class="mx-btn sec" href="<?= h($phoneHref) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i>Call</a><a class="mx-btn sec" href="<?= h($waHref) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i>WhatsApp</a></div>
<?php elseif ($self): ?>
<div class="mx-two"><a class="mx-btn sec" href="<?= h($editUrl) ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i><?= h($editLabel) ?></a><a class="mx-btn sec" href="<?= h(sl_route('AccountSecurity')) ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Security</a></div>
<?php endif; ?>
</section>
<div class="mx-seg nc-seg" role="tablist" data-mx-seg>
<?php foreach (['overview' => 'Overview', 'performance' => 'Performance', 'attendance' => 'Attendance & leave', 'records' => 'Records', 'access' => 'Access & security', 'activity' => 'Activity'] as $k => $l): ?>
<button type="button" role="tab" class="<?= $k === $tab ? 'on' : '' ?>" aria-selected="<?= $k === $tab ? 'true' : 'false' ?>" data-mx-panel="<?= $k ?>"><?= h($l) ?></button>
<?php if ($k === 'attendance' && $d['paySee']): ?><a href="<?= $self ? 'my_hr.php' : 'hrm.php?view=payroll' ?>">Pay</a><?php endif; ?>
<?php endforeach; ?>
</div>

<div data-mx-panel-of="overview"<?= $tab !== 'overview' ? ' hidden' : '' ?>>
<?= sl_mxSec('Contact') ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Phone</span><b><?= $d['phone'] !== '' ? '<a class="mx-lnk" href="' . h($phoneHref) . '">' . h($d['phone']) . '</a>' : '—' ?></b></div>
<div><span><i class="ic ic-sm i-mail" aria-hidden="true"></i>Email</span><b><?= $d['email'] ? '<a class="mx-lnk" href="mailto:' . h($d['email']) . '">' . h($d['email']) . '</a>' : '—' ?></b></div>
<div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Office</span><b><?= h($d['branch']) ?></b></div>
<?php if ($emp['Line manager'] ?? ''): ?><div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Line manager</span><b><?= h($emp['Line manager']) ?></b></div><?php endif; ?>
<?php if ($emp['Department'] ?? ''): ?><div><span><i class="ic ic-sm i-layers" aria-hidden="true"></i>Department</span><b><?= h($emp['Department']) ?></b></div><?php endif; ?>
<?php if ($emp['Ghana Card'] ?? ''): ?><div><span><i class="ic ic-sm i-card" aria-hidden="true"></i>Ghana Card</span><b><?= h($emp['Ghana Card']) ?></b></div><?php endif; ?>
<?php if ($emp['Contract'] ?? ''): ?><div><span><i class="ic ic-sm i-file" aria-hidden="true"></i>Contract</span><b><?= h($emp['Contract']) ?><?= ($emp['Contract ends'] ?? '') ? ' · ends ' . h($emp['Contract ends']) : '' ?></b></div><?php endif; ?>
</section>
<?= sl_mxSec('Role & permissions', $d['canAccess'] ? 'Edit' : '', $d['canAccess'] ? 'permission_catalogue.php?user=' . (int) $d['id'] : '') ?>
<section class="mx-card mx-list">
<?= sl_mxRow('key', 'Role: ' . $d['role'], $d['badge']['source'] ? 'Badge from ' . $d['badge']['source'] : 'Automatic (department → role → access)', $d['canAccess'] ? '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' : '', $d['canAccess'] ? 'permission_catalogue.php?user=' . (int) $d['id'] : '') ?>
<?= sl_mxRow('check', 'Allowed', $d['wild'] ? 'Everything (' . sl_num($d['permTotal']) . ' actions)' : ($allowedMods ? implode(', ', $allowedMods) . (count($d['byModule']) > 4 ? ' · ' . sl_num($d['permCount']) . ' of ' . sl_num($d['permTotal']) . ' actions' : '') : 'No permissions yet'), $d['money'] ? sl_pill('Sees money', 'plain') : '') ?>
<?php if ($removed): ?><?= sl_mxRow('ban', 'Removed for ' . $d['first'], implode(', ', array_slice($removed, 0, 4)) . (count($removed) > 4 ? ' · +' . (count($removed) - 4) : '')) ?><?php endif; ?>
<?php if ($added): ?><?= sl_mxRow('plus', 'Added for ' . $d['first'], implode(', ', array_slice($added, 0, 4)) . (count($added) > 4 ? ' · +' . (count($added) - 4) : '')) ?><?php endif; ?>
<?= sl_mxRow('lock', 'Last sign-in', $d['lastLogin'] . ($lastLogin ? ' · ' . strtolower($lastLogin['dev']) . ($lastLogin['ip'] ? ' · ' . $lastLogin['ip'] : '') : ($d['lastIp'] ? ' · ' . $d['lastIp'] : '')), '<small>' . ($d['devices'] ? (int) $d['devices'] . ' trusted device' . ((int) $d['devices'] === 1 ? '' : 's') : 'password changed ' . h($d['pwChanged'])) . '</small>') ?>
</section>
<?php if ($att || $d['att'] || $d['leave']): ?>
<?= sl_mxSec('Attendance · last 30 days', 'Attendance', sl_route('Attendance') . ($self ? '?view=me' : '?view=daily&staff=' . (int) $d['id'])) ?>
<section class="mx-card nc-pfs"><div class="nc-3 nc-4"><span><small>Check-ins</small><b><?= (int) ($att['days'] ?? 0) ?></b></span><span><small>Late</small><b><?= (int) ($att['late'] ?? 0) ?></b></span><span><small>Active hours</small><b><?= h($kpiBy['Active time']['v'] ?? sl_spDur((int) ($att['mins'] ?? 0) * 60)) ?></b></span><span><small>Leave left</small><b><?= h($leaveLeft) ?></b></span></div></section>
<?php endif; ?>
<?php if ($d['paySee'] && ($d['slips'] || $d['loans'])): ?>
<?= sl_mxSec('Pay', 'Payroll', $self ? 'my_hr.php' : 'hrm.php?view=payroll') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['slips'], 0, 3) as $s): ?>
<?= sl_mxRow('receipt', 'Payroll ' . sl_date($s['period'] . '-01', 'M Y'), $s['run'] === 'Locked' ? ($s['paid'] === 'Paid' ? 'Paid' . (($emp['Mobile money'] ?? '') ? ' to ' . explode(' ', $emp['Mobile money'])[0] . ' MoMo' : (($emp['Bank'] ?? '') ? ' to ' . explode(' ', $emp['Bank'])[0] : '')) : 'Locked · payment ' . strtolower($s['paid'])) : 'Gross ' . substr($s['gross'], 4) . ' · SSNIT ' . substr($s['ssnit'], 4) . ' · PAYE ' . substr($s['paye'], 4), '<b>GH₵' . h(substr($s['net'], 4)) . '</b><small>' . h($s['run'] === 'Locked' ? $s['paid'] : $s['run']) . '</small>', 'ajax/hrm/hrm_ajax.php?action=payslip_pdf&id=' . (int) $s['id']) ?>
<?php endforeach; ?>
<?php foreach (array_slice((array) $d['loans'], 0, 2) as $l): $bal = (int) $l->balance; ?>
<?= sl_mxRow('dollar', $l->kind === 'advance' ? 'Salary advance' : 'Staff loan', in_array($l->status, ['active', 'approved'], true) ? 'GH₵' . number_format((int) $l->instalment / 100) . ' a month' : ucfirst((string) $l->status), '<b>GH₵' . number_format(($l->status === 'settled' ? 0 : ($l->status === 'pending' ? (int) $l->principal : $bal)) / 100) . '</b><small>' . h(['pending' => 'requested', 'approved' => 'approved', 'active' => 'outstanding', 'settled' => 'repaid', 'rejected' => 'declined'][$l->status] ?? $l->status) . '</small>') ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Activity', $d['hasLog'] && $user->cdp_hasPermission('view_activity_logs') ? 'All' : '', 'activity_logs.php?user=' . (int) $d['id']) ?>
<?php if ($d['recent']): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['recent'], 0, 3) as $r): ?>
<?= sl_mxRow(['create' => 'plus', 'update' => 'edit', 'delete' => 'trash'][$r['verb']] ?? 'activity', $r['text'], trim($r['mod'] . ($r['ref'] !== '' ? ' · ' . $r['ref'] : '')), '<small>' . h($r['ago']) . '</small>') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('activity', 'No activity in the last 30 days') ?>
<?php endif; ?>
<?php if ($d['hrSee']): ?>
<?= sl_mxSec('Documents') ?>
<?php if ($d['docs']): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['docs'], 0, 5) as $dc): ?>
<?= sl_mxRow(stripos($dc['type'], 'card') !== false || stripos($dc['type'], 'photo') !== false ? 'image' : 'file', $dc['title'], $dc['type'] . ' · ' . ($dc['state'] === 'No expiry' ? 'no expiry' : strtolower($dc['state']) . ' ' . $dc['exp']), $dc['state'] === 'Valid' || $dc['state'] === 'No expiry' ? '' : sl_pill($dc['state'], $dc['cls'])) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('file', 'No documents on file', 'Ghana Card, SSNIT card and contract are added in HR & Payroll › Employees.', $d['canHr'] ? 'Open in HR' : '', 'hrm.php?view=employees') ?>
<?php endif; ?>
<?php endif; ?>
</div>

<div data-mx-panel-of="performance"<?= $tab !== 'performance' ? ' hidden' : '' ?>>
<?= sl_mxSec('Last 30 days') ?>
<section class="mx-k c2">
<?php foreach (array_slice((array) $d['kpis'], 0, 6) as $k): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm <?= h($k['i']) ?>" aria-hidden="true"></i></span><small><?= h($k['l']) ?></small></div><b><?= h((string) $k['v']) ?></b><em class=""><?= h($k['s']) ?></em></div>
<?php endforeach; ?>
</section>
<?php if ($d['ins']): ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['ins'] as $i): ?><?= sl_mxRow(substr($i['i'], 2), $i['t'], $i['d']) ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['appraisals']): ?>
<?= sl_mxSec('Appraisals') ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['appraisals'] as $a): ?><?= sl_mxRow('star', $a['cycle'], trim($a['rating'] . ($a['inc'] !== '' ? ' · increment ' . $a['inc'] : '')), '<b>' . ($a['score'] !== null ? h((string) $a['score']) : '—') . '</b><small>' . h($a['status']) . '</small>') ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['training']): ?>
<?= sl_mxSec('Training') ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['training'] as $t): ?><?= sl_mxRow('book', $t['title'], trim($t['when'] . ($t['cert'] !== '' ? ' · certificate to ' . $t['cert'] : '')), sl_pill($t['status'], 'plain')) ?><?php endforeach; ?>
</section>
<?php endif; ?>
</div>

<div data-mx-panel-of="attendance"<?= $tab !== 'attendance' ? ' hidden' : '' ?>>
<?= sl_mxSec('Office sign-ins', 'Attendance', sl_route('Attendance') . ($self ? '?view=me' : '?view=daily&staff=' . (int) $d['id'])) ?>
<?php if ($d['att']): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['att'], 0, 10) as $a): ?><?= sl_mxRow('calendar', $a['date'], $a['in'] . ' → ' . $a['out'] . ' · ' . $a['mins'] . ($a['late'] ? ' · late' : '') . ' · ' . $a['branch'], sl_pill($a['late'] ? 'Late' : $a['status'], $a['late'] ? 'pending' : ($a['status'] === 'Open' ? 'transit' : 'delivered'))) ?><?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('pin', 'No office sign-ins recorded', $self ? 'Check in from HR & Payroll › Attendance › My check-in.' : '') ?>
<?php endif; ?>
<?= sl_mxSec('Leave balances', $self ? 'Apply' : '', 'my_hr.php') ?>
<?php if ($d['leave']): ?>
<section class="mx-card mx-mts">
<?php foreach ((array) $d['leave'] as $l): $of = (float) $l['entitlement'] + (float) $l['adjustments']; $left = max(0, (float) $l['balance']); ?>
<div class="mx-mt"><div><span><?= h($l['name']) ?></span><b><?= h(rtrim(rtrim(number_format($left, 1), '0'), '.') . ' of ' . rtrim(rtrim(number_format($of, 1), '0'), '.') . ' days left') ?></b></div><span class="mx-trk"><i class="<?= $of > 0 && $left / $of < 0.2 ? 'warn' : 'ok' ?>" style="width:<?= $of > 0 ? (int) round($left / $of * 100) : 0 ?>%"></i></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['leaveReq']): ?>
<?= sl_mxSec('Leave requests') ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['leaveReq'] as $r): ?><?= sl_mxRow('calendar', $r['type'] . ' · ' . $r['days'] . ' day' . ($r['days'] === '1' ? '' : 's'), $r['when'] . ($r['reason'] !== '' ? ' · ' . $r['reason'] : ''), sl_pill($r['status'], $r['cls'])) ?><?php endforeach; ?>
</section>
<?php elseif (!$d['leave']): ?>
<?= sl_mxEmpty('calendar', 'No leave record', $d['hrReady'] ? 'Leave appears once this person is an employee in HR & Payroll.' : 'HR & Payroll is not set up yet.') ?>
<?php endif; ?>
</div>

<div data-mx-panel-of="records"<?= $tab !== 'records' ? ' hidden' : '' ?>>
<?php if ($d['empInfo']): ?>
<?= sl_mxSec('Employment') ?>
<section class="mx-card mx-kv">
<?php $ei = ['Employee no.' => 'tag', 'Department' => 'layers', 'Job title' => 'user', 'Branch / office' => 'pin', 'Work location' => 'pin', 'Probation ends' => 'calendar', 'Pay group' => 'users', 'Date of birth' => 'calendar', 'Employment status' => 'check', 'Line manager' => 'users', 'Hired' => 'calendar', 'Contract' => 'file', 'Contract ends' => 'calendar', 'Pay' => 'dollar', 'Ghana Card' => 'card', 'SSNIT' => 'shield', 'Bank' => 'card', 'Mobile money' => 'phone', 'Grade' => 'star'];
foreach ((array) $d['empInfo'] as $kv): ?><div><span><i class="ic ic-sm i-<?= $ei[$kv['l']] ?? 'file' ?>" aria-hidden="true"></i><?= h($kv['l']) ?></span><b><?= h($kv['v']) ?></b></div><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['history']): ?>
<?= sl_mxSec('History') ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['history'] as $hh): ?><?= sl_mxRow('activity', $hh['kind'], trim($hh['change'] . ($hh['note'] !== '' ? ' · ' . $hh['note'] : '')), '<small>' . h($hh['when']) . '</small>') ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['cases']): ?>
<?= sl_mxSec('Cases') ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['cases'] as $c): ?><?= sl_mxRow('flag', $c['title'], $c['kind'] . ' · ' . $c['sev'] . ' · ' . $c['when'], sl_pill($c['status'], 'plain')) ?><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!$d['empInfo'] && !$d['history'] && !$d['cases']): ?>
<?= sl_mxEmpty('file', 'No HR records to show', $d['hrSee'] ? '' : 'HR records are visible to HR and to the person themself.') ?>
<?php endif; ?>
</div>

<div data-mx-panel-of="access"<?= $tab !== 'access' ? ' hidden' : '' ?>>
<?= sl_mxSec('Modules', $d['canAccess'] ? 'Edit' : '', $d['canAccess'] ? 'permission_catalogue.php?user=' . (int) $d['id'] : '') ?>
<section class="mx-card mx-mts">
<?php foreach (array_slice((array) $d['byModule'], 0, 12) as $m): if (!$m['all']) continue; ?>
<div class="mx-mt"><div><span><?= h(sl_permModuleInfo($m['n'])[0]) ?></span><b><?= (int) $m['on'] ?> of <?= (int) $m['all'] ?></b></div><span class="mx-trk"><i class="<?= $m['on'] === $m['all'] ? 'ok' : '' ?>" style="width:<?= sl_pct($m['on'], $m['all']) ?>%"></i></span></div>
<?php endforeach; ?>
</section>
<?= sl_mxSec('Sign-ins') ?>
<?php if ($d['logins']): ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['logins'] as $lg): ?><?= sl_mxRow($lg['ok'] ? 'lock' : 'alert', $lg['ok'] ? 'Signed in' : 'Failed sign-in', $lg['dev'] . ($lg['ip'] ? ' · ' . $lg['ip'] : ''), '<small>' . h($lg['at']) . '</small>') ?><?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('lock', $d['invited'] ? 'Never signed in' : 'No sign-ins recorded') ?>
<?php endif; ?>
</div>

<div data-mx-panel-of="activity"<?= $tab !== 'activity' ? ' hidden' : '' ?>>
<?= sl_mxSec('Recent actions', $d['hasLog'] && $user->cdp_hasPermission('view_activity_logs') ? 'All' : '', 'activity_logs.php?user=' . (int) $d['id']) ?>
<?php if ($d['recent']): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['recent'], 0, 25) as $r): ?><?= sl_mxRow(['create' => 'plus', 'update' => 'edit', 'delete' => 'trash'][$r['verb']] ?? 'activity', $r['text'], trim($r['mod'] . ($r['ref'] !== '' ? ' · ' . $r['ref'] : '')), '<small>' . h($r['at']) . '</small>') ?><?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('activity', 'No activity in the last 30 days') ?>
<?php endif; ?>
</div>

<div class="mx-btns">
<?php if ($d['canEdit'] && $editUrl !== ''): ?><a class="mx-btn" href="<?= h($editUrl) ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i><?= h($editLabel) ?></a><?php endif; ?>
<?php if ($d['canHr']): ?><a class="mx-btn sec" href="hrm.php?view=employees">Open in HR</a><?php elseif ($self): ?><a class="mx-btn sec" href="my_hr.php">My HR</a><?php endif; ?>
</div>
</main>
