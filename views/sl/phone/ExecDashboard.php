<?php
/**
 * M-Exec: management center. Same $d as the web page (views/sl/data/exec.php sl_execData; GET mode, per).
 * Money values arrive already hidden ('••••') for roles that may not see them.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$sp = function (array $bars): string {
    if (!$bars) return '';
    $out = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $i => $b) $out .= '<i class="' . ($i === count($bars) - 1 ? 'now' : '') . '" style="' . h($b['s']) . '"></i>';
    return $out . '</div>';
};
require_once __DIR__ . '/_ca_more.php';
$num = fn(string $s) => sl_caNum($s); // money as the settings print it (1,234.50 or 1.234,50)
$brMax = max(1, ...array_map(fn($b) => $num($b['s']), $d['br'] ?: [['s' => '0']]));
$nb = count($d['bars']);
$fx = function_exists('sl_exchangeRateValue') ? (float) sl_exchangeRateValue() : (float) sl_scalar('SELECT exchange_rate FROM cdb_settings LIMIT 1', [], 0);
$deep = array_filter([
    ['id' => 'masterview', 'chart', 'Master view', 'Every branch side by side'],
    ['id' => 'reports', 'file', 'Reports', 'Every report of the system'],
    ['id' => 'datacenter', 'database', 'Data centre', 'Volume, quotes, routes'],
], fn($x) => sl_deskPage($x['id']) !== '');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('Management center', $d['modeL'], ['back' => 'menu.php'], sl_deskMore()) ?>
<main class="mx-body">
<?php if ($fx > 0): ?>
<div class="mx-fx"><i class="ic ic-sm i-globe" aria-hidden="true"></i><span>USD <b><?= h(number_format($fx, 2)) ?></b></span><small>GH₵ · our rate</small></div>
<?php endif; ?>
<div class="mx-seg" role="tablist" aria-label="Period">
<?php foreach ($d['pers'] as $p): ?>  <a role="tab" aria-selected="<?= $p['cls'] === 'on' ? 'true' : 'false' ?>" class="<?= h($p['cls']) ?>" href="<?= h(sl_url(['per' => $p['f']])) ?>"><?= h($p['label']) ?></a>
<?php endforeach; ?>
</div>
<div class="mx-chips"><?php foreach ($d['modes'] as $m): ?><a class="<?= h($m['cls']) ?>" href="<?= h(sl_url(['mode' => $m['f']])) ?>"<?= $m['cls'] === 'on' ? ' aria-current="true"' : '' ?>><?= h($m['label']) ?></a><?php endforeach; ?></div>
<section class="mx-k c2">
<?php foreach (array_slice($d['kpis'], 0, 4) as $k): $ks = (string) $k['s']; $tr = (str_contains($ks, '▲') || str_starts_with($ks, '+')) ? 'up' : ((str_contains($ks, '▼') || str_starts_with($ks, '-')) ? 'down' : ''); ?>
  <div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm <?= h($k['icon']) ?>" aria-hidden="true"></i></span><small><?= h($k['l']) ?></small></div><b><?= h($k['v']) ?></b><em class="<?= $tr ?>"><?= h($k['s']) ?></em><?= $sp($k['sp']) ?></div>
<?php endforeach; ?>
</section>
<section class="mx-card mx-bars">
  <div class="mx-bh"><b><?= h($d['chartT']) ?></b><small>Peak <?= h($d['peak']) ?></small></div>
  <div class="mx-bc"><?php foreach ($d['bars'] as $i => $b): ?><span class="<?= $i === $nb - 1 ? 'now' : '' ?>" title="<?= h($b['t']) ?>"><i style="<?= h($b['h']) ?>"></i><small><?= $i === $nb - 1 ? 'Now' : ($i % 3 === 0 ? '-' . ($nb - 1 - $i) . 'w' : '') ?></small></span><?php endforeach; ?></div>
</section>
<?= sl_mxSec('By branch') ?>
<?php if ($d['br']): ?>
<section class="mx-card mx-mts">
<?php foreach ($d['br'] as $b): ?>
  <div class="mx-mt"><div><span><?= h($b['n']) ?> · <?= h($b['s']) ?> shipments</span><b><?= h($b['r']) ?></b></div><span class="mx-trk"><i class="ok" style="width:<?= (int) round($num($b['s']) / $brMax * 100) ?>%"></i></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('warehouse', 'No branch activity in this period') ?>
<?php endif; ?>
<?= sl_mxSec('What changed') ?>
<section class="mx-card mx-list pc-wrap">
<?php foreach ($d['watch'] as $w): ?>
<<?= sl_phoneTag($w['href']) ?> class="mx-row"><span class="mx-li"><i class="ic i-<?= $w['d'] === '' ? 'check' : 'alert' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($w['t']) ?></b><small><?= h($w['s']) ?></small></span><?php if ($w['d'] !== ''): ?><span class="mx-rr"><span class="sl-pill <?= $w['d'] === 'e' ? 'overdue' : 'onway' ?>">Watch</span></span><?php else: ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php endif; ?></<?= sl_phoneTagEnd($w['href']) ?>>
<?php endforeach; ?>
<?php foreach ($d['ins'] as $i): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-spark" aria-hidden="true"></i></span><span class="mx-rm"><small><?= h($i) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php if ($d['reps']): ?>
<?= sl_mxSec('Reports for this period', 'More', sl_route('Reports')) ?>
<section class="mx-card mx-list">
<?php foreach ($d['reps'] as $r): ?>
<<?= sl_phoneTag($r['href']) ?> class="mx-row"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['t']) ?></b><small><?= h($r['s']) ?></small></span><span class="mx-rr"><small><?= h($r['f']) ?></small></span></<?= sl_phoneTagEnd($r['href']) ?>>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($deep): ?>
<?= sl_mxSec('Dig deeper') ?>
<section class="mx-card mx-list">
<?php foreach ($deep as $x): ?>
<a class="mx-row" href="<?= h(sl_deskPage($x['id'])) ?>"><span class="mx-li"><i class="ic i-<?= $x[0] ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x[1]) ?></b><small><?= h($x[2]) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
