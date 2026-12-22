<?php
/**
 * M-CShared: what another business account shares with this customer (customer_shared.php?contact=). Read only, like the web
 * page, with the same $d: company, shipments, bills and tickets (null = not shared). The controller checks the share on every visit.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$tone = fn(string $s): string => preg_match('/^(delivered|collected|handed|picked)/i', $s) ? 'delivered' : (preg_match('/hold|held|cancel|return/i', $s) ? 'overdue' : (preg_match('/transit|way|flight|vessel/i', $s) ? 'transit' : 'plain'));
$case = ['new' => ['New', 'pending'], 'open' => ['Open', 'onway'], 'pending_customer' => ['Waiting for the customer', 'sorting'], 'pending_internal' => ['With our team', 'sorting'], 'on_hold' => ['On hold', 'plain'], 'resolved' => ['Solved', 'delivered'], 'closed' => ['Closed', 'plain']];
$owing = $d['bills'] === null ? 0 : count(array_filter($d['bills'], fn($b) => !$b['settled']));
$openT = $d['tickets'] === null ? 0 : count(array_filter($d['tickets'], fn($t) => !in_array($t->status, ['resolved', 'closed'], true)));
$none = $d['shipments'] === null && $d['bills'] === null && $d['tickets'] === null;
$shared = array_filter([$d['shipments'] !== null ? 'shipments' : '', $d['bills'] !== null ? 'bills' : '', $d['tickets'] !== null ? 'support cases' : '']);
$tile = fn(string $icon, string $label, int $n, string $note, string $to): string => '<a class="mx-kt" href="' . $to . '"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . $icon . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . $n . '</b><em>' . h($note) . '</em></a>';
$find = fn(string $id, string $what, int $n): string => $n > 10 ? '<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="' . h($what) . '" aria-label="' . h($what) . '" data-r3-q="#' . $id . '"></label></div>' : '';
$more = '<p class="mx-note r3-none" data-r3-none hidden>Nothing matches your search.</p><button type="button" class="r3-more" data-r3-more hidden>Show more</button>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-g.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r3.css')) ?>">
<?= sl_phoneTop($d['company'] ?: 'Shared account', 'Shared with you', ['back' => sl_route('CustomerWorkspace')], sl_custMore('Shared account', [['icon' => 'user', 'label' => 'My account details', 'href' => sl_route('CustomerWorkspace')]])) ?>
<main class="mx-body">
<?php if ($none): ?>
<?= sl_mxEmpty('lock', 'Nothing is shared right now', 'The owner of this account has switched everything off. Ask them if you need to see it again.', 'My account details', sl_route('CustomerWorkspace')) ?>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>You can look at the <?= h(count($shared) > 1 ? implode(', ', array_slice(array_values($shared), 0, -1)) . ' and ' . end($shared) : (string) end($shared)) ?> of this account. You cannot change anything here.</span></div>
<?php if (count($shared) > 1): ?><div class="mx-k c2">
<?= $d['shipments'] !== null ? $tile('box', 'Shipments', count($d['shipments']), count($d['shipments']) >= 100 ? 'the latest 100' : 'on file', '#cs-ship') : '' ?>
<?= $d['bills'] !== null ? $tile('receipt', 'Bills', count($d['bills']), $owing ? $owing . ' still to pay' : 'nothing to pay', '#cs-bill') : '' ?>
<?= $d['tickets'] !== null ? $tile('ticket', 'Support cases', count($d['tickets']), $openT ? $openT . ' open' : 'none open', '#cs-case') : '' ?>
</div><?php endif; ?>
<?php if ($d['shipments'] !== null): $n = count($d['shipments']); ?>
<div class="mx-sec" id="cs-ship"><h2>Shipments</h2><small>Newest first</small></div>
<?= $find('cs-ship-l', 'Find a shipment by number or status', $n) ?>
<?php if ($n): ?><section class="mx-card mx-list r3-wrap" id="cs-ship-l" data-r3-list><?php foreach ($d['shipments'] as $r): $st = trim(str_replace('_', ' ', (string) $r->status_label)); $no = $r->order_prefix . $r->order_no; ?>
<div class="mx-row" data-r3-item="<?= h($no . ' ' . $r->mode . ' ' . $st) ?>"><span class="mx-li"><i class="ic i-<?= $r->mode === 'Sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($no) ?></b><small><?= h($r->mode . ' · ' . sl_date($r->order_date, 'j M Y')) ?></small></span><span class="mx-rr"><?= sl_pill($st, $tone($st)) ?></span></div>
<?php endforeach; ?><?= $more ?></section><?php else: ?><section class="mx-card"><?= sl_mxEmpty('box', 'No shipments yet', 'New shipments of this account show up here.') ?></section><?php endif; ?>
<?php endif; ?>
<?php if ($d['bills'] !== null): $n = count($d['bills']); ?>
<div class="mx-sec" id="cs-bill"><h2>Bills</h2><?php if ($owing): ?><small><?= $owing ?> still to pay</small><?php endif; ?></div>
<?= $find('cs-bill-l', 'Find a bill by number', $n) ?>
<?php if ($n): ?><section class="mx-card mx-list r3-wrap" id="cs-bill-l" data-r3-list><?php foreach ($d['bills'] as $r): ?>
<div class="mx-row" data-r3-item="<?= h($r['no'] . ' ' . ($r['settled'] ? 'paid' : 'to pay')) ?>"><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($r['no']) ?></b><small><?= $r['settled'] ? 'Nothing left to pay' : h(($r['ghs'] ? 'GHS ' . number_format((float) $r['balance'], 2) : sl_money($r['balance'])) . ' left to pay') ?></small></span><span class="mx-rr"><?= $r['settled'] ? sl_pill('Paid', 'delivered') : sl_pill('To pay', 'pending') ?></span></div>
<?php endforeach; ?><?= $more ?></section><?php else: ?><section class="mx-card"><?= sl_mxEmpty('receipt', 'No bills yet', 'Bills of this account show up here.') ?></section><?php endif; ?>
<?php endif; ?>
<?php if ($d['tickets'] !== null): $n = count($d['tickets']); ?>
<div class="mx-sec" id="cs-case"><h2>Support cases</h2></div>
<?= $find('cs-case-l', 'Find a case by number or subject', $n) ?>
<?php if ($n): ?><section class="mx-card mx-list r3-wrap" id="cs-case-l" data-r3-list><?php foreach ($d['tickets'] as $r): [$l, $cls] = $case[$r->status] ?? [ucfirst(str_replace('_', ' ', (string) $r->status)), 'plain']; ?>
<div class="mx-row" data-r3-item="<?= h($r->ref . ' ' . $r->subject . ' ' . $l) ?>"><span class="mx-li"><i class="ic i-ticket" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->subject) ?></b><small><?= h($r->ref . ' · ' . sl_ago($r->updated_at)) ?></small></span><span class="mx-rr"><?= sl_pill($l, $cls) ?></span></div>
<?php endforeach; ?><?= $more ?></section><?php else: ?><section class="mx-card"><?= sl_mxEmpty('ticket', 'No support cases', 'Requests of this account show up here.') ?></section><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</main>
