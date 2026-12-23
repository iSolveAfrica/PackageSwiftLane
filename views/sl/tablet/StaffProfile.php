<?php
/** T-StaffProfile: one person's page (staff_profile.php?user=ID, or your own). $d = views/sl/data/staff_profile.php; the same detail as beside the staff list. */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
$p = $d;
$ptab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'overview';
$puser = false;
$mine = !empty($d['self']);
$more = mg_more([$mine ? ['icon' => 'shield', 'label' => 'Password and sign-in', 'href' => sl_route('AccountSecurity')] : null, $mine ? ['icon' => 'calendar', 'label' => 'My HR', 'href' => 'my_hr.php'] : null, $d['canHr'] ? ['icon' => 'users', 'label' => 'Open in HR', 'href' => 'hrm.php?view=employees&sel=' . (int) $d['id']] : null,
    ['icon' => 'clock', 'label' => 'Attendance', 'href' => sl_route('Attendance') . ($mine ? '?view=me' : '?view=daily&staff=' . (int) $d['id'])]]);
?>
<?= mg_css() . sl_phoneChartCss() ?>
<?= sl_tabletTop($mine ? 'My staff page' : 'Staff', '', $more, $mine ? sl_route('Workspace') : ($user->cdp_hasPermission('view_user_list') ? 'users_list.php?sel=' . (int) $d['id'] : sl_route('Main'))) ?>
<main class="tc fit"><section class="pn clip mg-sp" style="flex:0 1 auto;min-height:0"><?php include __DIR__ . '/_staff_detail.php'; ?></section></main>
