<?php
/** M-DevPerf: performance targets (dev_performance.php). The phone targets are goals: nothing here measures a phone, so they stay "Not measured". The server's own answer times are real (helpers/dev_metrics.php). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Health';
$targets = [['rocket', 'Open the app', '3 s or less'], ['refresh', 'Come back to it', '1 s or less'], ['bolt', 'A tap answers', '0.1 s or less'], ['layers', 'Open a saved tab', '0.3 s or less'], ['globe', 'First page on 4G', '2 s or less'], ['activity', 'Slow frames', 'Under 5% in a list of 1,000 parcels']];
$p = $d['page'];
$a = $d['ajax'];
$mark = (int) $d['mark'];
$ms = fn($v) => $v === null ? 'Not measured' : ($v >= 60000 ? floor($v / 60000) . ' min ' . round(fmod($v, 60000) / 1000) . ' s' : ($v >= 1000 ? sl_num($v / 1000, 1) . ' s' : sl_dvxMs($v)));
$pill = fn($v) => $v === null ? ['Not measured', 'plain'] : ($v <= $mark ? ['Fast', 'delivered'] : ['Slow', 'pending']);
$bars = sl_phDevBars(array_column($d['days'], 'p95'), array_map(fn($x) => date('j M', strtotime((string) ($x['day'] ?? $x['d'] ?? 'now'))), $d['days']), 7, 'max');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Performance targets', '', ['back' => 'dev_more.php'], sl_phDevMore('Open metrics')) ?>
<main class="mx-body ndp">
<div class="mx-ban warn"><i class="ic ic-sm i-gauge" aria-hidden="true"></i><span>These are targets. Nothing has been measured on a real phone yet.</span></div>
<section class="mx-card mx-list">
<?php foreach ($targets as [$i, $t, $s]): ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($s) ?></small></span><span class="mx-rr"><span class="sl-pill plain">Not measured</span></span></div><?php endforeach; ?>
</section>
<?= sl_mxSec('Measured on the server', 'Metrics', sl_route('DevMetrics')) ?>
<?php if (empty($p['samples']) && empty($a['samples'])): ?>
<section class="mx-card"><?= sl_mxEmpty('activity', empty($d['cov']['enabled']) ? 'Recording is switched off' : 'Nothing recorded yet', empty($d['cov']['enabled']) ? 'The server is set not to record request times.' : 'Answer times appear here as the site is used.') ?></section>
<?php else: ?>
<section class="mx-card mx-list">
<?php foreach ([['file', 'A page is ready', $p], ['refresh', 'A button or list answers', $a]] as [$i, $t, $w]): [$word, $cls] = $pill($w['p95']); ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= empty($w['samples']) ? 'No request recorded' : 'Half within ' . h($ms($w['p50'])) . ', 95 of 100 within ' . h($ms($w['p95'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $cls ?>"><?= h($word) ?></span></span></div>
<?php endforeach; ?>
</section>
<p class="mx-note">Last 7 days, from <?= h(sl_num((int) $p['samples'] + (int) $a['samples'])) ?> recorded requests. Fast means 95 of 100 within <?= h(sl_dvxMs($mark)) ?>. This is the time the server takes, without the network or the phone.</p>
<?php if ($bars): ?><section class="mx-card mx-bars"><div class="mx-bh"><b>Slowest 5 in 100, by day</b></div><?= sl_phDevBarsHtml($bars, fn($v) => sl_dvxMs($v)) ?></section><?php endif; ?>
<?php if ($d['slow']): ?><?= sl_mxSec('Slowest pages', 'Traces', sl_route('DevTraces')) ?>
<section class="mx-card mx-list"><?php foreach ($d['slow'] as $r): [$word, $cls] = $pill($r['p95']); ?><a class="mx-row" href="<?= h(sl_route('DevTraces')) ?>"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['route']) ?></b><small><?= h(sl_num($r['n'])) ?> requests, 95 of 100 within <?= h($ms($r['p95'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $cls ?>"><?= h($word) ?></span></span></a><?php endforeach; ?></section><?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('How we will measure') ?>
<section class="mx-card">
<?= sl_phdChk('phone', '', 'Two older phones', 'One Android, one iPhone, with the installed app') ?>
<?= sl_phdChk('refresh', '', '30 runs each', 'Phone, system and network written down') ?>
<?= sl_phdChk('globe', '', 'A bad connection too', '400 kbps, then no signal') ?>
</section>
</main>
