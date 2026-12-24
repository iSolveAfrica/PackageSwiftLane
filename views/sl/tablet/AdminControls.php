<?php
/**
 * T-Manage: what waits for a decision, the Finance switch, the branches, and every place managers open.
 * $d: views/sl/data/phone_admin.php pa_controls() + pa_management(), as on the phone. The switch keeps the phone's rule and endpoint.
 */
require_once CDP_ROOT . '/views/sl/phone/_l.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_mg.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Manage';
array_push($slPhone['scripts'], 'dataJs/sl/phone/charts.js', 'dataJs/sl/phone/settings.js', 'dataJs/sl/phone/admin.js');
$f = $d['finance'];
if ($d['canSwitch']) sl_phoneSheet('ph-confirm', $f ? 'Switch Finance off?' : 'Switch Finance on?', '<div class="v2-shb"><p class="mx-note" data-ph-ask></p><div class="mx-btns"><button type="button" class="mx-btn' . ($f ? ' bad' : '') . '" data-ph-yes>Continue</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it as it is</button></div></div>');
$ask = $f ? 'Prices, bills and payments disappear for everyone, customers included, at once. Nothing is deleted.' : 'Prices, bills and payments show again for everyone who may see them, customers included.';
$decide = pa_mayApprove($user);
$items = $decide ? array_values(array_filter(pa_approvals($user)['items'], fn($i) => !$i['own'])) : [];
$people = pa_people($user);
$kpi = array_column($d['kpi'], null, 1);
$tick = $kpi['Open tickets'] ?? null;
$row = fn(string $ic, string $l, string $s, string $u, string $tone, ?array $pill = null) => $u !== '' ? mg_row($ic, $l, $s, ['href' => $u, 'tone' => $tone, 'pill' => $pill]) : '';
$atWork = $people['on'] !== null ? sl_num($people['on']) . ' of ' . sl_num($people['total']) . ' at work' : pa_n($people['total'], 'person', 'people');
$access = $row('users', 'People', $atWork, 'admin_people.php', '') . $row('clock', 'Attendance', $people['late'] ? sl_num($people['late']) . ' late today' : 'Who came in', sl_deskPage('attendance'), '', $people['late'] ? [sl_num($people['late']), 'onway'] : null)
    . $row('warehouse', 'Branches', pa_n(count($people['branches']), 'branch', 'branches'), sl_deskPage('staffhub'), '') . $row('shield', 'Roles and permissions', pa_n($d['roles'], 'role'), $d['permHref'], '');
$work = $row('ticket', 'Support', $tick ? $tick[2] . ' open' : 'Tickets', sl_deskPage('tickets'), 'green', $tick && $tick[3]['tone'] === 'warn' ? [strtok($tick[3]['note'], ' ') . ' late', 'overdue'] : null)
    . $row('user', 'Customers', 'Accounts and lockers', sl_deskPage('cust'), 'green') . $row('gauge', 'Master view', 'All branches at once', sl_deskPage('masterview'), 'green')
    . $row('dollar', 'Finance', 'Money in and out', cdp_financeEnabled() ? sl_deskPage('fin') : '', 'green') . $row('chart', 'Reports', 'Figures to read or download', sl_deskPage('reports'), 'green');
$watch = implode('', array_map(fn($x) => $row($x[0], $x[1], $x[2], $x[3], 'blue', $x[4]), $d['watch']));
$setup = $row('sliders', 'Modules', sl_num($d['modOn']) . ' on, ' . sl_num($d['modOff']) . ' off', $d['modHref'], 'plain') . implode('', array_map(fn($x) => $row($x[1] === 'Mr. GEE models' ? 'ai' : $x[0], $x[1] === 'Mr. GEE models' ? 'Mr. GEE models' : $x[1], str_replace(' · ', ', ', $x[2]), $x[3], 'plain', $x[4]), $d['setup']));
$cols = array_filter(['People and access' => $access, 'Work and money' => $work, 'Watch and recover' => $watch, 'Set up' => $setup]);
$find = mg_may(sl_route('SetSearch') === '#' ? 'settings_search.php' : sl_route('SetSearch'));
if ($find === '' && $d['all']) sl_phoneSheet('find', 'Find a setting', implode('', array_map(fn($x) => sl_phoneSheetRow(['icon' => $x[0], 'label' => $x[1], 'href' => $x[2]]), $d['all'])));
$bar = $find !== '' ? '<a class="find" aria-label="Find a setting" href="' . h($find) . '"><i class="ic i-search" aria-hidden="true"></i><span>Find a setting</span></a>' : ($d['all'] ? sl_tabletIcon('search', 'Find a setting', '', 'data-sheet="find" aria-haspopup="dialog"') : '');
$w = count($cols) === 4 ? 's3 p6' : (count($cols) === 3 ? 's4 p6' : 's6 p6');
?>
<?= mg_css() . sl_phoneChartCss() ?>
<?= sl_tabletTop('Manage', $d['scope'], $bar) ?>
<main class="tc">
<section class="g">
<?php if ($decide): ?><?= mg_card('Waiting for you', $items ? implode('', array_map(fn($i) => mg_row($i['icon'], $i['title'], $i['sub'], ['href' => 'approvals.php?sel=' . $i['key'], 'right' => $i['at'] !== '' ? '<span class="rt">' . h(str_replace(' ago', '', sl_ago($i['at']))) . '</span>' : null]), array_slice($items, 0, 4))) : mg_none('check', 'Nothing is waiting'), 's5 p7', $items ? ['All ' . count($items), 'approvals.php'] : []) ?><?php endif; ?>
<?= mg_card('Branches', $people['branches'] ? implode('', array_map(fn($b) => mg_row('warehouse', $b[0], $b[1] ? pa_n($b[1], 'person', 'people') : 'No staff linked yet', ['href' => $people['staffHub'], 'tone' => 'plain', 'right' => $b[2] !== null ? '<span class="sl-pill ' . ($b[3] > $b[2] ? 'pending' : 'delivered') . '">' . sl_num($b[2]) . ' of ' . sl_num($b[3]) . ' in</span>' : null]), array_slice($people['branches'], 0, 4))) : mg_none('warehouse', 'No branches yet'), $decide ? 's4 p5' : 's7 p6', $people['staffHub'] !== '' ? ['Open', $people['staffHub']] : []) ?>
<article class="pn clip <?= $decide ? 's3' : 's5 p6' ?>"><div class="ph in"><h2>On and off</h2><?php if ($d['modHref'] !== ''): ?><a class="lk" href="<?= h($d['modHref']) ?>">Modules</a><?php endif; ?></div><div class="mg-rows mg-onoff">
<div class="mg-sw"><span class="tx wr"><b>Finance</b><small><?= $d['pinned'] ? 'Fixed by the server settings' : ($f ? 'Off hides all money' : 'All money is hidden') ?></small></span><?php if ($d['canSwitch'] && !$d['pinned']): ?><button type="button" class="mx-sw<?= $f ? ' on' : '' ?>" role="switch" aria-checked="<?= $f ? 'true' : 'false' ?>" aria-label="Finance" data-sl-save="ajax/sl/finance_switch_ajax.php" data-key="finance_enabled" data-ph-confirm="<?= h($ask) ?>"></button><?php else: ?><span class="sl-pill <?= $f ? 'delivered' : 'plain' ?>"><?= $f ? 'On' : 'Off' ?></span><?php endif; ?></div>
<div class="mg-sw"><span class="tx"><b>Modules on</b></span><b><?= sl_num($d['modOn']) ?></b></div><div class="mg-sw"><span class="tx"><b>Modules off</b></span><b><?= sl_num($d['modOff']) ?></b></div>
</div></article>
<?php foreach ($cols as $t => $rows) echo mg_card($t, $rows, $w); ?>
</section>
<?= sl_phoneChartDeck($d['charts']) ?>
</main>
