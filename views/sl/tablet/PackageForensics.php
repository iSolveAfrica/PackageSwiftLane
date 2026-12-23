<?php
/** T-PkgTrace: one parcel step by step, or what went missing in the period (package_forensics.php). $d: pa_packageTrace() and the figures of the period. Read only. */
require_once CDP_ROOT . '/views/sl/data/phone_admin.php';
require_once CDP_ROOT . '/views/sl/phone/_l.php';
require_once __DIR__ . '/_mg.php';
$GLOBALS['userData'] ??= $user->cdp_getUserData(); // the page itself does not load who is signed in, the side bar needs the name
require_once __DIR__ . '/_mg_trace.php';
$slPhone['nav'] = 'admin';
array_push($slPhone['scripts'], 'dataJs/sl/phone/admin.js', 'dataJs/sl/tablet/manage.js');
$q = $d['q'];
$king = function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE';
$href = fn($r) => $d['full'] ? 'package_forensics.php?q=' . rawurlencode($r['trk']) . '&t=' . rawurlencode($r['t']) . '&id=' . (int) $r['id'] : ['air' => 'courier_view.php', 'pickup' => 'pickup_view.php', 'sea' => 'customer_packages_view.php'][$r['t']] . '?id=' . (int) $r['id'];
$who = fn($n) => (string) preg_replace('/ \([^)]*\)$/', '', (string) $n);
$named = fn(string $t) => preg_match('/_files?_\w*\.php$/', $t) ? 'Attached file' : (preg_match('/\.php$/', $t) ? 'Record' : $t); // the log names the script when it has no record number
$at = fn($t) => $t ? sl_date($t, 'D j M H:i') : '';
$span = sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M');
$bar = sl_tabletIcon('hash', 'Number check', 'number_audit.php') . '<a class="tbtn" href="' . h('package_forensics.php?export=csv&from=' . $d['from'] . '&to=' . $d['to']) . '" download><i class="ic i-download" aria-hidden="true"></i>Export</a>';
?>
<?= mg_css() ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-l.css')) ?>">
<?= sl_tabletTop('Trace a parcel', $q === '' ? $span : '', $bar, $d['full'] ? 'forensics.php' : '') ?>
<main class="tc">
<form action="package_forensics.php" method="get" role="search" class="mg-big"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Tracking number" placeholder="Tracking number" autocomplete="off" enterkeyhint="search"></label></form>
<?php if ($d['rec']): ?><div class="mg-stack"><?= mg_trace($d, $d['full'], '<section class="mg-ai"><button type="button" class="tbtn" data-lx-ai="' . h(json_encode(['scope' => 'record', 't' => $d['rec']['t'], 'id' => (int) $d['rec']['id']])) . '"><i class="ic i-ai" aria-hidden="true"></i>Ask ' . h($king) . ' to sum up</button><div class="lx-ans" id="lx-ai" aria-live="polite" hidden></div></section>') ?></div>
<?php elseif ($q !== '' && ($d['results'] || $d['events'])): ?><div class="mg-stack">
<?php if ($d['results']): ?><?= mg_card(pa_n(count($d['results']), 'record'), '<div class="mg-two">' . implode('', array_map(fn($r) => mg_row(['air' => 'plane', 'pickup' => 'truck', 'sea' => 'ship'][$r['t']] ?? 'layers', $r['trk'], implode(' · ', array_filter([$r['customer'], $r['status']])), ['href' => $href($r), 'tone' => 'plain', 'right' => '<span class="rt">' . h(sl_date($r['date'], 'j M Y')) . '</span>']), array_slice($d['results'], 0, 40))) . '</div>') ?><?php endif; ?>
<?php if ($d['events']): ?><article class="pn clip"><div class="ph in"><h2><?= h(pa_n(count($d['events']), 'event')) ?></h2></div><div class="mg-ev" style="padding:0 20px 18px"><?= sl_lEvents($d['events'], 80) ?></div></article><?php endif; ?></div>
<?php elseif ($q !== ''): $g = $d['lost'][0] ?? null; ?><section class="pn"><?= $g ? mg_none('alert', 'This number was given out, but nothing was saved', $at($g['at']) . (($g['by'] ?? '') !== '' ? ', to ' . $who($g['by']) : '')) : mg_none('search', 'Nothing found', 'Check the number, or type only the digits.') ?></section>
<?php else: ?>
<?= sl_tabletTiles([['box', 'Saved', sl_num($d['records']), 'note' => 'parcels and pickups'], ['hash', 'Never saved', sl_num(count($d['ghosts'])), 'note' => count($d['ghosts']) ? 'number given, no record' : 'no lost number', 'tone' => count($d['ghosts']) ? 'warn' : 'up', 'href' => 'number_audit.php'], ['alert', 'Refused', sl_num(count($d['attempts'])), 'note' => count($d['attempts']) ? 'the form came back' : 'none', 'tone' => count($d['attempts']) ? 'warn' : 'up'], ['trash', 'Removed', sl_num(count($d['removals'])), 'note' => count($d['removals']) ? 'deleted or cancelled' : 'none', 'tone' => count($d['removals']) ? 'warn' : 'up']]) ?>
<section class="g"><?php $k = 0; foreach ([['Refused saves', $d['attempts'], fn($r) => ['alert', ($r['number'] ?? '') !== '' ? $r['number'] : 'No number on the form', [$who($r['user'] ?? ''), $r['customer'] ?? ''], $r['at'] ?? '']],
    ['Removed', $d['removals'], fn($r) => ['trash', $named((string) ($r['record'] ?? ($r['number'] ?? 'Record'))), [$who($r['user'] ?? ''), $r['what'] ?? ''], $r['at'] ?? '']], ['Printed, then gone', $d['prints'], fn($r) => ['print', 'Record #' . $r['id'], [$who($r['user'] ?? '')], $r['at'] ?? '']],
    ['Used more than once', $d['dupes'], fn($r) => ['layers', $r['number'], [$r['count'] . ' records', $r['type']], '']]] as [$t, $rows, $f]) if ($rows) { $k++; echo mg_card($t, implode('', array_map(function ($r) use ($f, $at) { [$ic, $title, $sub, $w] = $f($r); return mg_row($ic, sl_lText($title), sl_lText(implode(' · ', array_unique(explode(' · ', implode(' · ', array_filter(array_map('strval', $sub))))))), ['tone' => 'plain', 'right' => '<span class="rt">' . h($at($w)) . '</span>']); }, array_slice($rows, 0, 10))), 's6', [], '<small>' . (count($rows) > 10 ? 'Newest 10 of ' : '') . sl_num(count($rows)) . '</small>'); } if (!$k) echo '<article class="pn s12">' . mg_none('check', 'Nothing is missing') . '</article>'; ?></section>
<?php endif; ?></main>
