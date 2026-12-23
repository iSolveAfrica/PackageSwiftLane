<?php
/** T-CAccount (my_account.php): who the customer is, what is missing and how much they shipped. $d['home'] = sl_userHomeData() with the extras of my_account.php. The other account pages open in the side panel. */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$m = (array) $d['home'];
$uid = (int) $_SESSION['userid'];
$fin = !empty($m['finance']);
$lock = (string) $d['locker'];
$unit = (string) ($core->weight_p ?? 'lb');
$u = $GLOBALS['userData'];
$edit = 'customers_profile_edit.php?edit=1';
$sec = sl_route('AccountSecurity');
$steps = [['phone', 'WhatsApp number', (string) $m['phone'], trim((string) $m['phone']) !== '', $edit], ['mail', 'Email', (string) $m['email'], trim((string) $m['email']) !== '', $edit], ['pin', 'Address', $m['address'], $m['address'] !== '', $edit],
    ['image', 'Your photo', $m['avatar'] !== '' ? 'Added' : '', $m['avatar'] !== '', 'my_photo.php'], ['shield', 'ID number', !empty($u->document_number) ? 'Added' : '', !empty($u->document_number), $sec], ['card', $m['idBack'] === null ? 'Photo of your ID' : 'Front of your ID', $m['idFront'] ? 'Added' : '', (bool) $m['idFront'], $sec]];
if ($m['idBack'] !== null) $steps[] = ['card', 'Back of your ID', $m['idBack'] ? 'Added' : '', (bool) $m['idBack'], $sec];
$ok = count(array_filter(array_column($steps, 3)));
usort($steps, fn($a, $b) => $a[3] <=> $b[3]);
// weight of the last twelve months, air and sea
$w = [];
$b = [':u' => $uid, ':a' => date('Y-m-01', strtotime('first day of -11 months'))];
foreach (['By air' => 'SELECT DATE_FORMAT(order_date, \'%Y-%m\') AS mo, SUM(total_weight) AS kg FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= :a GROUP BY mo', 'By sea' => 'SELECT DATE_FORMAT(order_date, \'%Y-%m\') AS mo, SUM(total_weight) AS kg FROM cdb_customers_packages WHERE sender_id = :u AND order_date >= :a GROUP BY mo'] as $l => $q) foreach (sl_rows($q, $b) as $r) $w[$l][(string) $r->mo] = (float) $r->kg;
$mon = array_map(fn($i) => date('Y-m', strtotime('first day of -' . $i . ' months')), range(11, 0));
$ser = [];
foreach (['By air' => 1, 'By sea' => 2] as $l => $c) if (!empty($w[$l])) $ser[] = [$l, $c, array_map(fn($x) => round($w[$l][$x] ?? 0, 1), $mon)];
$sum = array_sum(array_map(fn($s) => array_sum($s[2]), $ser));
$tl = (array) ($m['timeline'] ?? []);
$menu = [['user', 'Overview', '', 0], ['edit', 'Details', $edit, 1], ['shield', 'Sign-in and ID', $sec, 1], ['key', 'Fingerprint sign-in', 'passkeys.php', 1], ['users', 'People', sl_route('RecipientsMine'), 0], ['globe', 'Shipping addresses', sl_route('UserHome') . '#addresses', 1], ['sliders', 'What we send', sl_route('CustomerNotifications'), 1], ['folder', 'Files', sl_route('FileSharing'), 1], ['file', 'Terms', 'terms.php', 1], ['x', 'Close account', 'close_account.php', 1]];
$tiles = [['box', 'Parcels', sl_num($m['count']), sl_route('MyParcels') . '?filter=all'], $fin ? ['card', 'Paid in ' . date('Y'), sl_money($m['paidYear']), sl_route('MyPayments')] : ['check', 'Delivered', sl_num($m['delivered']), sl_route('MyParcels', ['filter' => 'delivered'])]];
if ($d['points'] !== null) $tiles[] = ['star', 'Points', sl_num($d['points']), sl_route('MyRewards')];
$tiles[] = ['message', 'Open requests', sl_num($m['openReq']), 'support.php?view=requests'];
?>
<?= sl_tabletTop('My account', $m['since'] !== '' ? 'With us since ' . $m['since'] : '', '<a class="tbtn" href="' . h(sl_route('MyNotifications')) . '"><i class="ic i-bell" aria-hidden="true"></i>Messages</a><a class="tbtn" href="logout.php"><i class="ic i-logout" aria-hidden="true"></i>Sign out</a>') ?>
<main class="tc fit"><div class="cu-ac">
<nav class="pn scr cu-am1" aria-label="My account"><div class="cu-who"><a class="cu-ph" href="my_photo.php" data-tb-pane aria-label="Change my photo"<?= $m['avatar'] !== '' ? ' style="background-image:url(\'' . h($m['avatar']) . '\')"' : '' ?>><?= $m['avatar'] !== '' ? '' : h($d['ini']) ?><i><i class="ic ic-sm i-image" aria-hidden="true"></i></i></a><b><?= h($d['name']) ?></b><?php if ($d['tier'] !== ''): ?><small><?= h($d['tier']) ?> member</small><?php endif; ?></div>
<?php foreach ($menu as [$i, $l, $hr, $pane]): ?><a class="cu-mi<?= $hr === '' ? ' on' : '' ?><?= $i === 'x' ? ' bad' : '' ?>"<?= $hr === '' ? ' aria-current="page"' : '' ?> href="<?= h($hr === '' ? sl_route('MyAccount') : $hr) ?>"<?= $pane ? ' data-tb-pane' : '' ?>><i class="ic i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></a><?php endforeach; ?>
<div class="cu-sg" role="radiogroup" aria-label="Light or dark"><?php foreach (['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Auto'] as $k => $l): ?><button type="button" role="radio" aria-checked="false" data-v2-theme-set="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div></nav>
<div class="cu-am2"><?php if ($lock !== ''): ?><section class="cu-lok" aria-label="Your locker"><div><small>Your locker</small><b><?= h($lock) ?></b><small>Write it in every shipping address</small></div><button type="button" class="tbtn" data-sl-copy="<?= h($lock) ?>"><i class="ic i-copy" aria-hidden="true"></i>Copy</button></section><?php endif; ?>
<div class="cu-t4"><?php foreach ($tiles as [$i, $l, $v, $hr]): ?><a class="pn" href="<?= h($hr) ?>"><small><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= h($l) ?></small><b><?= h($v) ?></b></a><?php endforeach; ?></div>
<div class="cu-a2"><section class="pn cu-ap" aria-label="Your account"><div class="rowx"><b class="cu-h3" style="flex:1"><?= $ok === count($steps) ? 'Your account is complete' : 'Finish your account' ?></b><b><?= $ok ?> of <?= count($steps) ?></b></div><div class="bar" aria-hidden="true"><i class="gn" style="width:<?= round($ok * 100 / count($steps)) ?>%"></i></div>
<div><?php foreach ($steps as [$i, $l, $v, $y, $hr]): ?><div class="cu-ad"><span class="gi<?= $y ? ' green' : '' ?>"><i class="ic i-<?= $y ? 'check' : $i ?>" aria-hidden="true"></i></span><span style="flex:1;min-width:0"><b><?= $l ?></b><small><?= h($y ? $v : 'Missing') ?></small></span><?php if (!$y): ?><a class="tbtn" href="<?= h($hr) ?>" data-tb-pane aria-label="Add: <?= $l ?>">Add</a><?php endif; ?></div><?php endforeach; ?></div></section>
<div class="cu-col"><section class="pn cu-ap" aria-label="Weight shipped"><div class="rowx"><b class="cu-h3" style="flex:1">Weight shipped</b><b><?= sl_num($sum) . ' ' . h($unit) ?> in 12 months</b></div><?= $ser ? sl_phoneSquareTable(['x' => array_map(fn($x) => date('M', strtotime($x . '-01')), $mon), 'xl' => array_map(fn($x) => date('F Y', strtotime($x . '-01')), $mon), 'suf' => ' ' . $unit, 'title' => 'Weight shipped by month', 'series' => $ser, 'last' => true]) : '<div class="none"><i class="ic i-box" aria-hidden="true"></i><b>No parcels yet</b></div>' ?></section>
<section class="pn cu-ap" aria-label="How you ship"><b class="cu-h3">How you ship</b><div><?= sl_cuLine('This month', sl_num($m['month']) . ' parcel' . ((int) $m['month'] === 1 ? '' : 's') . ', ' . $m['monthKg'] . ' ' . $unit) ?><?php if ($m['favMode'] !== '') echo sl_cuLine('Mostly', 'By ' . $m['favMode'] . ', ' . sl_num($m['favN']) . ' of ' . sl_num($m['allN'])); if ($m['allN']) echo sl_cuLine('Usual parcel', number_format($m['avgKg'], 1) . ' ' . $unit . ($fin ? ', ' . sl_money($m['avgAmt']) : '')); echo sl_cuLine('Last parcel', $m['lastShip']); if ($fin) echo sl_cuLine('Billed in ' . date('Y'), sl_money($m['billedYear'])) . sl_cuLine('Still to pay', sl_money($m['owedYear'])); echo sl_cuLine('People you ship to', sl_num($m['recips'])) . sl_cuLine('We write by', $m['alerts']); ?></div></section></div></div>
<section class="pn cu-ap" aria-label="What happened" data-tb-part="feed"><div class="rowx wrapx"><b class="cu-h3" style="flex:1">What happened</b><nav class="chips" aria-label="About"><?php foreach (['' => 'All', 'parcel' => 'Parcels', 'money' => 'Money', 'msg' => 'Messages', 'account' => 'Account'] as $k => $l): if ($k !== '' && !isset($tl['groups'][$k])) continue; $on = ($tl['k'] ?? '') === $k; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['k' => $k === '' ? null : $k])) ?>" data-tb-swap><?= $l ?></a><?php endforeach; ?></nav></div>
<div class="cu-fe"><?php $n = 0; foreach ((array) ($tl['days'] ?? []) as [$day, $ev]) foreach ($ev as $e): if ($n++ >= 8) break 2; ?><div class="cu-ad"><span class="gi"><i class="ic <?= h($e['ic'] ?? 'i-activity') ?>" aria-hidden="true"></i></span><span style="flex:1;min-width:0"><b><?= h($e['t']) ?></b><?php if (!empty($e['s'])): ?><small><?= h($e['s']) ?></small><?php endif; ?></span><small><?= h(in_array($day, ['Today', 'Yesterday'], true) ? $day : sl_date($e['ts'], 'j M')) ?></small></div><?php endforeach; if (!$n): ?><div class="none"><i class="ic i-clock" aria-hidden="true"></i><b>Nothing yet</b></div><?php endif; ?></div></section></div>
</div></main>
