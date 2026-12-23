<?php
/** T-RChat: customers of the open jobs and dispatch, ready messages, and the stop on a map. Messages open in WhatsApp or as a text on this device: the system keeps no rider chat. $d = sl_riderChatData(). GET f, q, to. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Chat';
if (empty($d['isRider'])) { rx_notRider('Chat'); return; }
$people = [];
$stops = array_values(array_filter(rx_stops(ro_data($user, $core)), fn($s) => in_array($s['grp'], ['route', 'way', 'start'], true)));
usort($stops, fn($a, $b) => $b['next'] <=> $a['next']);
foreach ($stops as $s) $people[$s['key']] = ['g' => 'customers', 'name' => $s['who'], 'sub' => $s['addr'] !== '' ? strtok($s['addr'], ',') : $s['ref'], 'tel' => $s['tel'], 'wa' => $s['wa'], 'ini' => $s['ini'] ?? sl_initials($s['who']), 'tag' => $s['next'] ? 'Next' : ($s['no'] ? 'Stop ' . $s['no'] : ''), 's' => $s];
foreach ($d['dispatch'] as $i => $c) $people['t' . $i] = ['g' => 'dispatch', 'name' => $c['label'], 'sub' => $c['phone'], 'tel' => $c['tel'], 'wa' => $c['wa'], 'ini' => '', 'tag' => '', 's' => null];
if ($d['email'] !== '') $people['mail'] = ['g' => 'dispatch', 'name' => 'Office email', 'sub' => $d['email'], 'tel' => '', 'wa' => '', 'ini' => '', 'tag' => '', 's' => null, 'mail' => $d['email']];
$n = array_count_values(array_column($people, 'g'));
$f = in_array($_GET['f'] ?? '', ['customers', 'dispatch'], true) ? $_GET['f'] : 'all';
$q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
$rows = array_filter($people, fn($p) => ($f === 'all' || $p['g'] === $f) && ($q === '' || str_contains(mb_strtolower($p['name'] . ' ' . $p['sub'] . ' ' . ($p['s']['ref'] ?? '')), $q)));
$k = (string) ($_GET['to'] ?? '');
if (!isset($people[$k])) $k = (string) (array_key_first($rows) ?? '');
$p = $people[$k] ?? null;
$s = $p['s'] ?? null;
$quick = $p && $p['g'] === 'dispatch' ? ['I am at the hub', 'Running late on my route', 'The customer does not answer', 'I need help with a stop', 'I am back online'] : $d['quick'];
$sms = $p && $p['tel'] !== '' ? 'sms:' . substr($p['tel'], 4) : '';
$to = fn(string $t) => $p['wa'] !== '' ? $p['wa'] . '?text=' . rawurlencode($t) : ($sms !== '' ? $sms . '?&body=' . rawurlencode($t) : '');
$face = fn($p) => $p['g'] === 'dispatch' ? '<span class="rx-n">' . rx_ic(isset($p['mail']) ? 'mail' : 'truck') . '</span>' : '<span class="rx-n">' . h($p['ini']) . '</span>';
$via = !$p ? '' : ($p['wa'] !== '' ? 'WhatsApp' : ($sms !== '' ? 'your text messages' : ''));
echo sl_tabletTop('Chat', count($stops) . ' customer' . (count($stops) === 1 ? '' : 's') . ' on open jobs', sl_tabletIcon('bell', 'Alerts', sl_route('Notifications'), '', (int) ($d['unread'] ?? 0)) . rx_sos()); ?>
<main class="tc fit"><div class="rx-cx">
<section class="pn tl rx-lt" aria-label="People" data-tb-part="list"><div class="top"><nav class="chips" aria-label="Show"><?php foreach (['all' => 'All', 'customers' => 'Customers', 'dispatch' => 'Dispatch'] as $x => $l): ?><a class="<?= $x === $f ? 'on' : '' ?>" href="<?= h(sl_url(['f' => $x, 'to' => null])) ?>" data-tb-swap><?= $l ?><em><?= $x === 'all' ? count($people) : (int) ($n[$x] ?? 0) ?></em></a><?php endforeach; ?></nav>
<form method="get" action="<?= h(sl_route('RiderChat')) ?>" role="search" data-tb-swap><input type="hidden" name="f" value="<?= h($f) ?>"><label class="srch"><?= rx_ic('search') ?><input type="search" name="q" value="<?= h((string) ($_GET['q'] ?? '')) ?>" aria-label="Name or place" placeholder="Name or place" autocomplete="off"></label></form></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($rows as $x => $r): ?><a class="lr<?= $x === $k ? ' on' : '' ?>" href="<?= h(sl_url(['to' => $x])) ?>" data-tb-swap<?= $x === $k ? ' aria-current="true"' : '' ?>><?= $face($r) ?><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($r['sub']) ?></small></span><span class="rt"><?= h($r['tag']) ?></span></a><?php endforeach; if (!$rows): ?><div class="none"><?= rx_ic('search') ?><b><?= $q !== '' ? 'Nobody matches' : ($f === 'dispatch' ? 'No dispatch number is set' : 'Nobody here') ?></b></div><?php endif; ?></div></section>
<section class="pn clip rx-cv" aria-label="Message" data-tb-part="talk"><?php if ($p): ?><div class="rx-hd"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><?= rx_ic('left') ?></button><?= $face($p) ?><div class="tx wr"><h2><?= h($p['name']) ?></h2><small><?= h($s ? $s['phone'] : $p['sub']) ?></small></div><?php if ($p['tel'] !== ''): ?><a class="mx-ib rx-o rx-rb" href="<?= h($p['tel']) ?>" aria-label="Call <?= h($p['name']) ?>"><?= rx_ic('phone') ?></a><?php endif; ?><?php if ($p['wa'] !== ''): ?><a class="mx-ib rx-o rx-rb" href="<?= h($p['wa']) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= h($p['name']) ?>"><?= rx_ic('whatsapp') ?></a><?php endif; ?></div>
<div class="rx-tk" data-tb-scroll="talk"><?php if ($s && $s['note'] !== ''): ?><div class="msg in"><?= h($s['note']) ?><small>Note on the delivery</small></div><?php endif; ?>
<?php if ($via !== ''): foreach ($quick as $t): ?><a class="rx-qk" href="<?= h($to($t)) ?>"<?= $p['wa'] !== '' ? ' target="_blank" rel="noopener"' : '' ?>><span><?= h($t) ?></span><?= rx_ic('send', 'ic-sm') ?></a><?php endforeach; elseif (isset($p['mail'])): ?><a class="tbtn pri rx-big" href="mailto:<?= h($p['mail']) ?>"><?= rx_ic('mail') ?>Write an email</a><?php else: ?><div class="none"><?= rx_ic('phone') ?><b>No phone number on this job</b><span>Ask dispatch how to reach them.</span></div><?php endif; ?></div>
<?php if ($via !== ''): ?><form class="rx-wr1" data-rx-write data-wa="<?= h($p['wa']) ?>" data-sms="<?= h($sms) ?>"><textarea name="t" rows="1" maxlength="900" aria-label="Message <?= h($p['name']) ?>" placeholder="Message <?= h($s ? strtok($p['name'], ' ') : 'dispatch') ?>" required></textarea><button type="submit" class="mx-ib" aria-label="Open in <?= h($via) ?>"><?= rx_ic('send') ?></button><small>Opens in <?= h($via) ?></small></form><?php endif; ?>
<?php else: ?><div class="none"><?= rx_ic('message') ?><b>Nobody to message</b><span>Customers of your open jobs appear here.</span></div><?php endif; ?></section>
<?php if ($s): [$big, $small] = rx_time($s); $pt = rx_point($s); ?><section class="pn clip rx-cs" aria-label="The stop" data-tb-part="stop"><?= $pt ? rx_map([['next' => true] + $pt], 'Map of ' . $s['who'], ['depot' => $s['geo']['from'] ?? null, 'class' => 'rx-cm1']) : '<div class="rx-nomap rx-cm1">' . rx_ic('pin') . '</div>' ?>
<div class="bd"><b class="rx-am"><?= h($s['km'] !== null ? $s['km'] . ' km' : $big) ?></b><small><?= h($s['addr'] !== '' ? $s['addr'] : $s['ref']) ?></small><?= rx_pill($s) ?>
<div class="kv c1"><div><small><?= $s['collect'] ? 'Collect' : 'Your pay' ?></small><b><?= h($s['collect'] ? $s['feeTxt'] : $s['payTxt']) ?></b></div><div><small><?= $s['n'] === 1 ? 'Parcel' : 'Parcels' ?></small><b><?= h(implode(', ', array_slice(array_column($s['parcels'], 'trk'), 0, 2)) ?: $s['nTxt']) ?></b></div></div>
<div class="ac"><a class="tbtn rx-big" href="<?= h(rk_url('issue', $s['key'])) ?>" aria-label="Report a problem"><?= rx_ic('alert') ?><span class="only-ls">Report a problem</span></a><?php if ($s['nav'] !== ''): ?><a class="tbtn pri rx-big" href="<?= h($s['nav']) ?>" target="_blank" rel="noopener"><?= rx_ic('route') ?>Navigate</a><?php endif; ?></div></div></section>
<?php else: ?><section class="pn pad rx-cs" aria-label="Help" data-tb-part="stop"><div class="ph"><h2>Help</h2></div><?= rx_li('shield', 'Safety', 'Emergency numbers', '', sl_route('RiderSafety'), '', 'red') . rx_li('alert', 'Report a problem', 'Refused, damaged, nobody home', '', rk_url('issue')) . rx_li('card', 'Wallet', '', '', sl_route('RiderWallet')) . rx_li('bell', 'Alerts', '', '', sl_route('Notifications')) ?></section><?php endif; ?>
</div></main>
