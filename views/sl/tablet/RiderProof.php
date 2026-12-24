<?php
/** T-RProof: hand over the next stop (or ?id= one of the rider's own stops on the way), and the proofs of the last 30 days. $d = rk_proofData(). */
require __DIR__ . '/_rapp.php';
require __DIR__ . '/_rapp_hand.php';
$slPhone['tab'] = 'Proof';
if (empty($d['isRider'])) { rx_notRider('Hand over'); return; }
$all = rx_stops($d);
$ready = array_merge($d['nextProof'] ? [$d['nextProof']] : [], $d['alsoReady']);
$key = (string) ($_GET['id'] ?? '');
$s = null;
foreach ($ready as $x) if ($x['key'] === $key) $s = rx_find($all, $key);
if (!$s && $d['nextProof']) $s = rx_find($all, $d['nextProof']['key']);
$rows = '';
foreach ($d['proofs'] as $p) {
    $has = !in_array($p['photo'], ['', 'missing'], true);
    $rows .= '<a class="lr" data-v2-item="' . h($p['ref'] . ' ' . $p['name']) . '" href="' . h(sl_route('RiderDone', ['id' => $p['key']])) . '" data-tb-pane>' . ($has ? '<img class="rx-i" src="' . h($p['photo']) . '" alt="" loading="lazy">' : '<span class="rx-i">' . rx_ic($p['photo'] === '' ? 'user' : 'image') . '</span>') . '<span class="tx"><b>' . h($p['name'] ?: $p['ref']) . '</b><small>' . h($p['ref'] . ' · ' . rx_when($p['at'])) . '</small></span><span class="sl-pill ' . ($p['photo'] === '' ? 'plain' : ($has ? 'delivered' : 'pending')) . '">' . ($p['photo'] === '' ? 'Name only' : ($has ? 'Photo' : 'Photo not found')) . '</span></a>';
}
$links = [['icon' => 'upload', 'label' => 'Waiting to send', 'href' => rk_url('sync')]];
if ($d['failed']) $links[] = ['icon' => 'reply', 'label' => 'Back to the hub', 'sub' => count($d['failed']) . ' with dispatch', 'href' => rk_url('return')];
$seg = rx_seg([['Hand over', 'rider_proof.php', true], ['Collect at hub', 'rider_collect.php', false]], 'Proof');
if ($s) {
    $pick = '';
    foreach ($ready as $x) { $y = rx_find($all, $x['key']); if ($y) $pick .= rx_row($y, 'rider_proof.php?id=' . $y['key'], $y['key'] === $s['key'], ''); }
    if (count($ready) > 1) sl_phoneSheet('stops', 'On the way', $pick);
    sl_phoneSheet('proofs', 'My proofs', '<div class="kv c3">' . implode('', array_map(fn($k) => '<div><small>' . $k[0] . '</small><b>' . (int) $k[1] . '</b></div>', [['Today', $d['pk']['today']], ['Since Monday', $d['pk']['week']], ['With a photo', $d['pk']['photo']]])) . '</div>' . implode('', array_map('sl_phoneSheetRow', $links)) . $rows);
    $sub = $s['rp'] ? 'Stop ' . (int) $s['rp']['seq'] . ' of ' . count(rx_plan()['stops']) . ($s['rp']['status'] === 'arrived' ? ', you are here' : '') : $s['ref'];
    echo sl_tabletTop('Hand over', $sub, (count($ready) > 1 ? '<button type="button" class="tbtn" data-sheet="stops" aria-haspopup="dialog">' . rx_ic('users') . 'Other stop</button>' : '') . sl_tabletIcon('image', 'My proofs', '', 'data-sheet="proofs" aria-haspopup="dialog"') . $seg);
    echo '<main class="tc fit">' . rx_hand($s) . '</main>';
    return;
}
echo sl_tabletTop('Hand over', 'Nothing on the way', $seg); ?>
<main class="tc fit"><?= sl_tabletTiles([['check', 'Today', (string) $d['pk']['today']], ['calendar', 'Since Monday', (string) $d['pk']['week']], ['image', 'With a photo', $d['pk']['photo'] . ' of ' . count($d['proofs'])]], true) ?>
<div class="sp2"><section class="pn rx-em"><div class="none"><?= rx_ic('image') ?><b>Nothing to hand over now</b><span><?= $d['new'] ? 'Start a delivery and it opens here.' : 'A delivery on the way opens here.' ?></span><a class="tbtn pri" href="<?= h(sl_route('RiderQueue')) ?>">See my jobs</a></div><?= implode('', array_map('sl_phoneSheetRow', $links)) ?></section>
<section class="pn tl"><div class="top"><div class="ph in"><h2>My proofs</h2><small>30 days</small></div><?php if (count($d['proofs']) > 6): ?><label class="srch"><?= rx_ic('search') ?><input type="search" data-v2-filter="#rx-proofs" data-v2-none="#rx-none" aria-label="Name or number" placeholder="Name or number" autocomplete="off"></label><?php endif; ?></div><div class="rows" id="rx-proofs"><?= $rows ?><?php if ($rows === ''): ?><div class="none"><?= rx_ic('image') ?><b>No proof in the last 30 days</b></div><?php endif; ?></div><div class="none" id="rx-none" hidden><?= rx_ic('search') ?><b>Nothing matches</b></div></section></div></main>
