<?php
/**
 * M-CsReports: service reports on a phone. Same $d as the web page (sl_csReportsData); the period segments are
 * the web page's ?days=7|30|90. Tickets per day: last 7 days (views/sl/data/phone_desk.php).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_desk.php';
include_once __DIR__ . '/_cs_more.php';
$r = $d['report'] ?? null;
$k = $d['kpi'] ?? [];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_phoneTop('Service reports', '', ['back' => sl_route('CsInbox')], cs_more('CsReports', $r ? [['icon' => 'download', 'label' => 'Download as a table', 'sub' => 'CSV file of this period', 'href' => $d['exportHref'], 'attrs' => 'download']] : [])) ?>
<main class="mx-body">
<nav class="mx-seg" aria-label="Period"><?php foreach ([7 => 'Week', 30 => 'Month', 90 => 'Quarter'] as $n => $l): ?><a class="<?= $d['days'] === $n ? 'on' : '' ?>" href="<?= h(sl_url(['days' => $n])) ?>"<?= $d['days'] === $n ? ' aria-current="page"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav>
<?php if (!$r): ?>
<?= sl_mxEmpty('chart', 'No reports yet', 'The helpdesk tables are missing; ask an administrator to run the support migration.') ?>
<?php else: ?>
<?php
$fr = na_daily('cdb_cs_tickets', "SELECT DATE(created_at) d, AVG(TIMESTAMPDIFF(MINUTE, created_at, human_first_response_at)) n FROM cdb_cs_tickets WHERE human_first_response_at IS NOT NULL AND created_at >= :f GROUP BY DATE(created_at)");
$sv = na_daily('cdb_cs_tickets', "SELECT DATE(resolved_at) d, COUNT(*) n FROM cdb_cs_tickets WHERE resolved_at >= :f AND DATE(resolved_at) = DATE(created_at) GROUP BY DATE(resolved_at)");
$hp = na_daily('cdb_cs_tickets', "SELECT DATE(csat_at) d, AVG(csat_score) n FROM cdb_cs_tickets WHERE csat_score IS NOT NULL AND csat_at >= :f GROUP BY DATE(csat_at)");
$same = (int) sl_scalar("SELECT COUNT(*) FROM cdb_cs_tickets WHERE resolved_at IS NOT NULL AND DATE(resolved_at) = DATE(created_at) AND created_at BETWEEN :f AND :t AND disposition IN ('none','archived')", [':f' => $d['from'] . ' 00:00:00', ':t' => $d['to'] . ' 23:59:59'], 0);
$all = (int) $r['tickets'];
?>
<section class="mx-k c2">
<?= na_kpi('ticket', 'Tickets', $k['tickets'], array_column(sl_pdTicketsPerDay(8), 'n'), 'last ' . $d['days'] . ' days') ?>
<?= na_kpi('clock', 'First reply', $k['first'], $fr, $k['firstSub']) ?>
<?= na_kpi('check', 'Solved same day', $all ? round($same / $all * 100) . '%' : '—', $sv, $same . ' of ' . $all . ' tickets') ?>
<?= na_kpi('star', 'Happy', $k['csatN'] ? $k['csatPct'] . '%' : '—', $hp, $k['csatN'] ? $k['csatN'] . ' rating' . ($k['csatN'] == 1 ? '' : 's') . ' · ' . $k['csat'] . ' of 5' : 'No ratings yet') ?>
</section>
<?php $bars = sl_pdTicketsPerDay(7); $max = max(1, max(array_column($bars, 'n'))); ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Tickets per day</b><small>Last 7 days</small></div><div class="mx-bc" role="img" aria-label="Tickets per day: <?= h(implode(', ', array_map(fn($b) => $b['l'] . ' ' . $b['n'], $bars))) ?>"><?php foreach ($bars as $b): ?><span class="<?= $b['now'] ? 'now' : '' ?>"><i style="height:<?= max(3, (int) round($b['n'] / $max * 100)) ?>%"></i><small><?= h($b['l']) ?></small></span><?php endforeach; ?></div></section>
<?= sl_mxSec('Top reasons') ?>
<?php $tot = max(1, array_sum(array_column($d['topics'], 'n'))); ?>
<?php if ($d['topics']): ?>
<section class="mx-card mx-mts"><?php foreach (array_slice($d['topics'], 0, 5) as $tp): $p = (int) round($tp['n'] / $tot * 100); ?><div class="mx-mt"><div><span><?= h($tp['label']) ?></span><b><?= $p ?>%</b></div><span class="mx-trk"><i class="<?= stripos($tp['label'], 'claim') !== false || stripos($tp['label'], 'complaint') !== false ? 'warn' : '' ?>" style="width:<?= $p ?>%"></i></span></div><?php endforeach; ?></section>
<?php else: ?>
<?= sl_mxEmpty('chart', 'No tickets in this period', 'Pick a longer period above.') ?>
<?php endif; ?>
<?php endif; ?>
</main>
