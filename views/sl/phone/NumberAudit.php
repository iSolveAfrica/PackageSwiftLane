<?php
/** M-NumberAudit: numbers handed out but never saved. $d: views/sl/data/phone_admin.php pa_numbers() (helpers/package_forensics.php). */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Controls';
$p = $d['p'];
$word = ['week' => 'this week', 'month' => 'this month', 'year' => 'this year'][$p];
$short = fn(string $n) => trim((string) preg_replace('/ \([^)]*\)$/', '', $n));
$open = array_filter($d['gaps'], fn($g) => isset($d['held'][$g['raw_no']]));
$gaps = array_filter($d['gaps'], fn($g) => !isset($d['held'][$g['raw_no']]));
$ng = count($gaps); $nd = count($d['dupes']);
$max = max(1, max(array_column($d['people'], 1) ?: [0]));
$trace = fn(string $n) => 'package_forensics.php?q=' . rawurlencode($n);
?>
<?= sl_lTop('Number audit', '', 'admin_controls.php', [['icon' => 'track', 'label' => 'Trace a package', 'sub' => 'One number, every step', 'href' => 'package_forensics.php'], cdp_canExportData() ? ['icon' => 'download', 'label' => 'Export the audit', 'sub' => 'Spreadsheet, ' . $word, 'attrs' => 'href="' . h('package_forensics.php?export=csv&from=' . $d['from'] . '&to=' . $d['to']) . '"', 'href' => 'package_forensics.php?export=csv&from=' . $d['from'] . '&to=' . $d['to']] : []]) ?>
<main class="mx-body">
<?= sl_lSeg('Period', [['This week', 'number_audit.php?p=week', $p === 'week'], ['Month', 'number_audit.php?p=month', $p === 'month'], ['Year', 'number_audit.php?p=year', $p === 'year']]) ?>
<section class="mx-k c2">
<?= sl_gKpi('hash', 'Used ' . $word, sl_num($d['used']), ['note' => 'parcels and loads']) ?>
<?= sl_gKpi('alert', 'Gaps', sl_num($ng), ['note' => $ng ? 'reserved, never saved' : 'every number is saved', 'tone' => $ng ? 'warn' : 'up']) ?>
</section>
<?php if ($gaps || $open): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($gaps, 0, 60) as $g) echo sl_lRow('hash', $g['number'], 'Reserved ' . sl_date($g['given_at'], 'D j M H:i') . ($g['by'] !== '' ? ' by ' . $short($g['by']) : '') . ($g['probably_now'] !== '' ? ' · probably saved as ' . $g['probably_now'] : ''), $trace($g['number']), ['Not used', 'plain'], null, true); ?>
<?php foreach ($open as $g) echo sl_lRow('hash', $g['number'], 'Held by an open form' . ($g['by'] !== '' ? ' of ' . $short($g['by']) : '') . ' since ' . sl_date($g['given_at'], 'H:i'), '', ['In use', 'onway'], null, true); ?>
</section>
<?php if ($ng > 60): ?><p class="mx-note">The newest 60 of <?= h(sl_num($ng)) ?>. The export has them all.</p><?php endif; ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'No gaps', 'Every number that was handed out ' . $word . ' belongs to a saved record.') ?></section><?php endif; ?>
<?php if ($nd): ?>
<?= sl_gSec('Used more than once', 'any date') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($d['dupes'], 0, 30) as $x) echo sl_lRow('layers', $x['number'], strtolower($x['type']) . ' · last ' . sl_date($x['last_at'], 'j M Y'), $trace((string) $x['number']), [sl_num($x['count']) . ' records', 'overdue'], null, true); ?></section>
<?php endif; ?>
<?php if ($d['people']): ?>
<?= sl_gSec('Numbers by person', $d['more'] ? 'top 8 of ' . sl_num($d['more'] + 8) : '') ?>
<?= sl_lMeters(array_map(fn($x) => [$x[0], $x[1] / $max * 100, sl_num($x[1])], $d['people'])) ?>
<?php endif; ?>
<p class="mx-note">A gap means the number was held for a form that was never saved. It is not used again.</p>
</main>
