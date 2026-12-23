<?php
/** T-PublicTrack: one tracking number for anybody, with the air line on a map. The same masked data as the web page (sl_trackData); GET order_track. */
require __DIR__ . '/_signed.php';
require_once __DIR__ . '/_map.php';
$found = !empty($d['found']);
$in = !empty($d['loggedIn']);
$known = fn($v) => !in_array(trim((string) $v), ['', '—', '–', '-', 'Not set'], true);
$steps = (array) ($d['steps'] ?? []);
$idx = (int) ($d['stepIndex'] ?? 0);
$last = $idx >= count($steps) - 1;
$pct = (int) ($d['pct'] ?? 0);
$map = $d['map'] ?? null;
$sc = $d['scene'] ?? null;
$place = fn($s) => trim((string) preg_replace('/\s*\(.*$/', '', (string) $s));
$line = function (array $e): string { $o = []; foreach (explode(' · ', (string) ($e['s'] ?? '')) as $x) if (trim($x) !== '' && strcasecmp(trim($x), (string) ($e['t'] ?? '')) !== 0) foreach (explode(', ', $x) as $y) if (strcasecmp($y, (string) ($e['t'] ?? '')) !== 0) $o[$y] = $y; return implode(', ', $o); };
$code = (string) ($d['code'] ?? '');
$eta = $pct < 100 && $known($d['eta'] ?? '') ? trim((string) $d['eta']) : '';
if (preg_match('/\b\d{4}\b/', $eta) && strtotime($eta)) $eta = sl_date($eta, 'j F'); // a delivery time such as "24 - 48 Hours" stays as it is
if (isset($d['weight'])) $d['weight'] = preg_replace('/\blbs\b/', 'lb', (string) $d['weight']);
?>
<main class="tc fit so-t"><header class="rowx so-h"><a href="<?= h($in ? sl_route('Main') : sl_route('Login')) ?>" aria-label="Home"><?= so_logo() ?></a><span class="push"></span><?php if ((float) ($d['rate'] ?? 0) > 0): ?><span class="so-fx"><small>$1</small> <b>GH₵<?= h(number_format((float) $d['rate'], 2)) ?></b></span><?php endif; ?><?= so_dark() ?><a class="tbtn" href="<?= h(sl_route('QuoteCalculator')) ?>"><?= so_ic('dollar') ?>Get a price</a><?php if ($in): ?><a class="tbtn pri" href="<?= h(sl_route('Main')) ?>">My account</a><?php else: ?><a class="tbtn" href="<?= h(sl_route('SignUp')) ?>">Create an account</a><a class="tbtn pri" href="<?= h(sl_route('Login')) ?>?form=1">Sign in</a><?php endif; ?></header>
<form method="get" action="<?= h(sl_route('PublicTracking')) ?>" role="search" class="so-q"><label><?= so_ic('search') ?><input type="search" name="order_track" aria-label="Tracking number" value="<?= h($code) ?>" placeholder="Tracking number" required pattern="[A-Za-z0-9-]+" autocapitalize="characters" autocomplete="off" enterkeyhint="search"></label><button type="submit" class="tbtn red">Track</button></form>
<?php if (!$found): $say = !empty($d['throttled']) ? ['clock', 'Too many searches', 'Wait a minute, then try again.'] : (!empty($d['searched']) ? ['search', 'No parcel with number ' . $code, 'Check the number on your receipt. New parcels appear after our warehouse registers them.'] : ['box', 'Where is my parcel?', 'Type the number on your receipt.']); ?>
<?php [$bg, $a, $b] = so_pic('login'); ?><div class="so-nf"><div class="mx-auth-hero so-p"<?= $bg ?>><span></span><div><?php if ($a !== ''): ?><small><?= h($a) ?></small><?php endif; ?><p class="mx-hl"><?= h($b) ?></p></div></div><section class="pn so-no"<?= !empty($d['throttled']) || !empty($d['searched']) ? ' role="alert"' : '' ?>><span class="so-ico"><?= so_ic($say[0]) ?></span><h1><?= h($say[1]) ?></h1><p><?= h($say[2]) ?></p><div class="rowx wrapx"><a class="tbtn" href="<?= h($in ? sl_route('MyNotifications') : sl_route('Login') . '?form=1') ?>"><?= so_ic('whatsapp') ?>Updates on WhatsApp</a></div></section></div>
<?php else: ?><div class="so-r"><section class="so-m<?= $map ? '' : ' sea' ?>" aria-label="Where it is"><?php if ($map):
    [$ax, $ay] = sl_tbXY((float) $map['from']['lat'], (float) $map['from']['lon']); [$bx, $by] = sl_tbXY((float) $map['to']['lat'], (float) $map['to']['lon']);
    $cx = ($ax + $bx) / 2 + 40; $cy = ($ay + $by) / 2 - 130; $t = min(1, max(0, (float) $map['frac']));
    $qx = $ax + ($cx - $ax) * $t; $qy = $ay + ($cy - $ay) * $t;
    $px = (1 - $t) ** 2 * $ax + 2 * $t * (1 - $t) * $cx + $t * $t * $bx; $py = (1 - $t) ** 2 * $ay + 2 * $t * (1 - $t) * $cy + $t * $t * $by;
    $f = fn($n) => round($n, 1); $r = fn($x, $y, $c, $i = '') => '<span class="' . $c . '" style="left:' . round($x / 10, 2) . '%;top:' . round($y / 4.926, 2) . '%">' . $i . '</span>'; ?>
<div class="so-atl"><svg viewBox="0 0 1000 492.6" aria-hidden="true"><use class="l" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/atlantic.svg')) ?>#land"/><path class="w" d="M<?= $f($ax) . ' ' . $f($ay) . 'Q' . $f($cx) . ' ' . $f($cy) . ' ' . $f($bx) . ' ' . $f($by) ?>"/><?php if ($t > 0): ?><path class="d" d="M<?= $f($ax) . ' ' . $f($ay) . 'Q' . $f($qx) . ' ' . $f($qy) . ' ' . $f($px) . ' ' . $f($py) ?>"/><?php endif; ?></svg><?= $r($ax, $ay, 'a') . $r($bx, $by, 'b') . ($t > 0 && $t < 1 ? $r($px, $py, 'p', so_ic('plane')) : '') ?></div>
<?php elseif ($sc): ?><img src="<?= h(cdp_asset($sc['img'])) ?>" alt="<?= h($sc['title'] . ': ' . $sc['text']) ?>"><?php endif; ?>
<div class="tl1"><small><?= $eta !== '' ? 'Expected' : ($sc ? h($sc['text']) : 'Now') ?></small><b><?= h($eta !== '' ? $eta : ($sc['title'] ?? $d['st'])) ?></b><?php if (!empty($d['flight']) && $pct < 100): ?><small>Flight <?= h($d['flight']) ?></small><?php endif; ?></div><span class="sl-pill <?= h($d['cls'] ?? '') ?>"><?= h($d['st'] ?? '') ?></span>
<?php if ($map): ?><div class="bl1"><small>From</small><b><?= h($place($map['from']['label'])) ?></b></div><div class="br1"><small>To</small><b><?= h($place($map['to']['label'])) ?></b></div><?php endif; ?></section>
<section class="pn pad scr so-s" aria-label="Steps"><div class="ph"><h2><?= h($d['number'] ?? '') ?></h2><button type="button" class="mx-ib so-ib" data-sl-copy="<?= h($d['number'] ?? '') ?>" aria-label="Copy the number"><?= so_ic('copy') ?></button></div>
<div class="stp"><?php foreach ($steps as $i => $s): $c = $i < $idx || $last ? 'ok' : ($i === $idx ? 'now' : ''); ?><div class="<?= $c ?>"><i><?= so_ic($c === 'ok' ? 'check' : (string) preg_replace('/^i-/', '', (string) $s['i'])) ?></i><div><b><?= h($s['l']) ?></b><?php if ($i === $idx && !empty($d['events'][0])): ?><small><?= h($line($d['events'][0])) ?></small><?php elseif ($i === 0): ?><small><?= h($d['registered'] ?? '') ?></small><?php elseif ($i > $idx && $i === count($steps) - 1 && $known($d['eta'] ?? '')): ?><small>Expected <?= h($d['eta']) ?></small><?php endif; ?></div></div><?php endforeach; ?></div>
<?php if (count((array) ($d['events'] ?? [])) > 1): ?><h3>All updates</h3><?php foreach ($d['events'] as $e): ?><div class="lr"><span class="rx-i plain"><?= so_ic((string) preg_replace('/^i-/', '', (string) ($e['ic'] ?? 'check'))) ?></span><span class="tx wr"><b><?= h($e['t'] ?? '') ?></b><small><?= h($line($e)) ?></small></span></div><?php endforeach; endif; ?></section>
<section class="pn pad scr so-k" aria-label="Parcel"><div class="kv"><?php foreach ([['Recipient', 'recipient'], ['By', 'mode'], ['Weight', 'weight'], ['Contents', 'contents'], ['Registered', 'registered'], ['Pieces', 'pieces'], ['Size', 'dims'], ['Store', 'store'], ['Carrier number', 'carrierNo'], ['In load', 'consolidation'], ['From', 'from'], ['To', 'to'], ['Payment', 'pay']] as [$l, $k]) if ($known($d[$k] ?? '')) echo '<div><small>' . $l . '</small><b>' . h($k === 'pieces' ? (string) (int) $d[$k] : $d[$k]) . '</b></div>'; ?></div>
<?php if (count((array) ($d['items'] ?? [])) > 1): ?><h3>In the box</h3><?php foreach ($d['items'] as $it): ?><div class="lr"><span class="rx-i gold"><?= so_ic('box') ?></span><span class="tx"><b><?= h($it['n'] ?? '') ?></b><small><?= (int) ($it['q'] ?? 1) ?><?= ($it['w'] ?? '') !== '' ? ', ' . h($it['w']) : '' ?></small></span></div><?php endforeach; endif; ?>
<div class="rowx so-ta"><a class="tbtn" href="<?= h($in ? sl_route('MyBills') : sl_route('Login') . '?form=1') ?>">Pay or deliver</a><a class="tbtn" href="<?= h($in ? sl_route('MyNotifications') : sl_route('Login') . '?form=1') ?>">Tell me</a></div></section></div><?php endif; ?></main>
