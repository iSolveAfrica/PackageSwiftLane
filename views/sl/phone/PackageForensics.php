<?php
/** M-PkgTrace: one package, every step (package_forensics.php). $d: views/sl/data/phone_admin.php pa_packageTrace() + the period's figures. Read only. */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/admin.js';
$q = $d['q'];
$href = fn($r) => 'package_forensics.php?q=' . rawurlencode($r['trk']) . '&t=' . rawurlencode($r['t']) . '&id=' . (int) $r['id'];
$back = $q !== '' ? 'package_forensics.php' : ($d['full'] ? 'forensics.php' : 'admin_controls.php');
$who = fn($n) => (string) preg_replace('/ \([^)]*\)$/', '', (string) $n);
$at = fn($t) => $t ? sl_date($t, 'D j M H:i') : '';
$csv = 'package_forensics.php?export=csv&from=' . $d['from'] . '&to=' . $d['to'];
?>
<?= sl_lTop('Package trace', $d['rec']['trk'] ?? ($q !== '' ? $q : ''), $back, [['icon' => 'hash', 'label' => 'Number audit', 'sub' => 'Numbers never saved', 'href' => 'number_audit.php'], ['icon' => 'download', 'label' => 'Export this period', 'sub' => 'Spreadsheet, ' . sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M'), 'href' => $csv]]) ?>
<main class="mx-body">
<?= sl_lSearch('package_forensics.php', 'Tracking number', $q) ?>
<?php if ($d['rec']): ?>
<?= sl_lTrace($d, $d['full']) ?>
<?php elseif ($q !== '' && ($d['results'] || $d['events'])): ?>
<?php if ($d['results']): ?>
<?= sl_gSec(pa_n(count($d['results']), 'record')) ?>
<?php if ($d['full']) echo sl_lFound($d['results'], $href); else { ?><section class="mx-card mx-list"><?php foreach (array_slice($d['results'], 0, 40) as $r) echo sl_lRow('box', $r['trk'], implode(' · ', array_filter([$r['customer'], $r['status'], 'saved ' . sl_date($r['date'], 'j M H:i')])), ['air' => 'courier_view.php', 'pickup' => 'pickup_view.php', 'sea' => 'customer_packages_view.php'][$r['t']] . '?id=' . (int) $r['id'], null, null, true); ?></section><?php } ?>
<?php endif; ?>
<?php if ($d['events']) echo sl_gSec(pa_n(count($d['events']), 'event')) . sl_lEvents($d['events'], 80); ?>
<?php elseif ($q !== ''): ?>
<?php if ($d['lost']): $g = $d['lost'][0]; ?>
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>This number was handed out on <?= h(sl_date($g['at'], 'D j M Y') . ' at ' . sl_date($g['at'], 'H:i')) ?><?= ($g['by'] ?? '') !== '' ? ' to ' . h($who($g['by'])) : '' ?>, but nothing was saved under it.</span></div>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('search', 'Nothing found', 'No parcel, load or log line carries this number. Check it, or type only the digits.') ?></section><?php endif; ?>
<?php else: ?>
<?= sl_gSec('Parcels entered', sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M')) ?>
<section class="mx-k c2">
<?= sl_gKpi('box', 'Saved', sl_num($d['records']), ['note' => 'parcels and pickups']) ?>
<?= sl_gKpi('hash', 'Never saved', sl_num(count($d['ghosts'])), ['note' => count($d['ghosts']) ? 'number given, no record' : 'no lost numbers', 'tone' => count($d['ghosts']) ? 'warn' : 'up', 'href' => 'number_audit.php']) ?>
<?= sl_gKpi('alert', 'Refused saves', sl_num(count($d['attempts'])), ['note' => count($d['attempts']) ? 'the form was sent back' : 'none', 'tone' => count($d['attempts']) ? 'warn' : 'up']) ?>
<?= sl_gKpi('trash', 'Removed', sl_num(count($d['removals'])), ['note' => count($d['removals']) ? 'deleted or cancelled' : 'none', 'tone' => count($d['removals']) ? 'warn' : 'up']) ?>
</section>
<?php
$lists = [['Refused saves', $d['attempts'], fn($r) => ['alert', ($r['number'] ?? '') !== '' ? $r['number'] : 'No number on the form', [$who($r['user'] ?? ''), $at($r['at'] ?? ''), $r['customer'] ?? '']]],
    ['Removed', $d['removals'], fn($r) => ['trash', $r['record'] ?? ($r['number'] ?? 'Record'), [$who($r['user'] ?? ''), $at($r['at'] ?? ''), $r['what'] ?? '']]],
    ['Printed, then gone', $d['prints'], fn($r) => ['print', 'Record #' . $r['id'], [$who($r['user'] ?? ''), $at($r['at'] ?? '')]]],
    ['Used more than once', $d['dupes'], fn($r) => ['layers', $r['number'], [$r['count'] . ' records', $r['type']]]]];
foreach ($lists as [$t, $rows, $f]): if (!$rows) continue; ?>
<?= sl_gSec($t, count($rows) > 10 ? 'newest 10 of ' . sl_num(count($rows)) : '') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($rows, 0, 10) as $r) { [$ic, $title, $sub] = $f($r); echo sl_lRow($ic, sl_lText($title), sl_lText(implode(' · ', array_filter(array_map('strval', $sub))))); } ?></section>
<?php endforeach; ?>
<?php endif; ?>
<p class="mx-note">Read only. Nothing here can change a record.</p>
</main>
