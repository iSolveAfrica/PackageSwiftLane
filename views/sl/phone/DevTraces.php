<?php
/**
 * M-DevTraces: request traces. Same $d as the web DevTraces (sl_engTracesData: latest 100 recorded requests of
 * the last 24 h, ?q= route filter, ?errors=1). KPIs come from the request recorder (cdp_reqmWindow / cdp_reqmSeries),
 * as the console home does. Each trace opens the Logs screen filtered to that route, like the web page.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Traces';
$rows = $d['rows'];
$w24 = function_exists('cdp_reqmWindow') ? cdp_reqmWindow(time() - 86400, time() + 1) : ['n' => count($rows), 'p95' => null, 'err5' => 0];
$pts = sl_phDevSeries('24h')['points'] ?? [];
$peak = null;
foreach ($rows as $r) { if ($r->mem_kb !== null && ($peak === null || (int) $r->mem_kb > (int) $peak->mem_kb)) $peak = $r; }
$err5 = (int) ($w24['err5'] ?? 0);
if (!$err5) { foreach ($rows as $r) { if ((int) $r->status >= 500) $err5++; } }
$max = max(array_merge([1], array_map(fn($r) => (int) $r->ms, $rows)));
$tiles = [
    ['activity', 'Requests · 24 h', sl_num((int) ($w24['n'] ?? 0)), 'Latest ' . count($rows) . ' shown', '', sl_phDevSpark(array_column($pts, 'n'))],
    ['clock', 'p95', ($w24['p95'] ?? null) !== null ? sl_dvxMs($w24['p95']) : '—', '', '', sl_phDevSpark(array_column($pts, 'p95'))],
    ['alert', '5xx errors', sl_num($err5), 'Last 24 hours', $err5 ? 'warn' : '', sl_phDevSpark(array_column($pts, 'err'))],
    ['cpu', 'Peak memory', $peak ? sl_devBytes((int) $peak->mem_kb * 1024) : '—', $peak ? $peak->route : 'Nothing recorded', '', []],
];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Request traces', '', ['back' => sl_route('DevOverview')], sl_phDevMore()) ?>
<main class="mx-body ndp">
<section class="mx-k c2">
<?php foreach ($tiles as [$icon, $t, $v, $note, $cls, $sp]): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($icon) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></div><b><?= h($v) ?></b><?php if ($note !== ''): ?><em class="<?= h($cls) ?>"><?= h($note) ?></em><?php endif; ?><?= sl_phDevSparkHtml($sp) ?></div>
<?php endforeach; ?>
</section>
<form method="get" id="tr-form" style="display:contents">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" maxlength="120" aria-label="Filter route" placeholder="Filter route" enterkeyhint="search"></label></div>
<section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Errors only</b><small>Status 400 and above</small></span><button type="button" class="mx-sw<?= $d['errors'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $d['errors'] ? 'true' : 'false' ?>" aria-label="Errors only" data-input="#tr-errors"></button><input type="hidden" name="errors" id="tr-errors" value="<?= $d['errors'] ? '1' : '' ?>"></div></section>
</form>
<section class="mx-card mx-list nd-trs" aria-label="Latest requests">
<?php foreach ($rows as $r): $st = (int) $r->status; ?>
<a class="nd-tr" href="<?= h(sl_route('DevLogs', ['source' => 'requests', 'q' => $r->route, 'window' => 1440])) ?>"><span class="nd-trh"><span class="mono nd-mut">#<?= (int) $r->id ?></span><span class="mono nd-mut"><?= h($r->method) ?></span><b class="mono"><?= h($r->route) ?></b><span class="sl-pill <?= $st >= 500 ? 'overdue' : ($st >= 400 ? 'pending' : 'delivered') ?>"><?= $st ?></span></span><span class="nd-trm"><span class="nd-met"><i class="<?= $st >= 500 ? 'bad' : '' ?>" style="width:<?= max(1, round(100 * (int) $r->ms / $max)) ?>%"></i></span><b class="mono"><?= h(sl_num((int) $r->ms)) ?> ms</b><small class="mono"><?= $r->mem_kb !== null ? h(sl_devBytes((int) $r->mem_kb * 1024)) : '—' ?> · <?= h(substr((string) $r->ts, 11, 8)) ?></small></span></a>
<?php endforeach; ?>
<?php if (!$rows): ?><?= sl_mxEmpty('activity', 'No recorded requests match these filters', 'The recorder keeps the last 24 hours.') ?><?php endif; ?>
</section>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Measured application request spans. Cross-service spans need an OpenTelemetry integration; they are not guessed from logs.</span></div>
<div class="mx-btns"><button type="submit" form="tr-form" class="mx-btn"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Apply filters</button><a class="mx-btn sec" href="<?= h(sl_route('DevMetrics')) ?>">Metrics</a></div>
</main>
