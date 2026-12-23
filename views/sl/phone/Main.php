<?php
/**
 * M-Home: the staff home screen on a phone. $d = views/sl/data/overview.php, plus views/sl/data/phone_home.php.
 * The top of the screen is the role home of the design (M-HSuper, M-HAdmin, M-HBranch, M-HOps, M-HWh, M-HDispatch,
 * M-HCs, M-HFin, M-HCash, M-HHr, M-HDev, M-HAgent, helpers/sl_role_home.php): your name and role, workspace line, the next
 * flight or vessel (.v2-next), the desk card with what needs this person, four role KPIs, more work, quick actions,
 * the numbers of the operation behind tabs (_operation.php) and live activity. Managers get charts of every
 * area instead of the operation, which is on their Shipments screen.
 */
include __DIR__ . '/_home.php';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-home.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rv.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneMeTop($rv['label'], sl_phoneIcon('search', 'Search', sl_route('LockerSearch')) . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), $ph['unread'])) ?>
<main class="mx-body">
<button type="button" class="v2-ws" data-sheet="ws" aria-haspopup="dialog" aria-label="<?= h('Workspace ' . $site . ', ' . $wsPlace . '. More about where you work') ?>"><i class="ic ic-sm i-warehouse" aria-hidden="true"></i><span><b><?= h($site) ?></b> · <?= h($wsPlace) ?></span><i class="ic ic-sm i-down" aria-hidden="true"></i></button>
<?php if ($ph['fx'] !== ''): ?>
<div class="mx-fx"><i class="ic ic-sm i-globe" aria-hidden="true"></i><span>USD <b><?= h($ph['fx']) ?></b></span><small>GH₵ · our rate</small></div>
<?php endif; ?>
<?php if ($next): ?>
<a class="mx-card v2-next" href="<?= h(sl_route('FreightSchedule', ['id' => (int) $next->id])) ?>" aria-label="<?= h(($next->mode === 'sea' ? 'Vessel ' : 'Flight ') . $next->voyage_no . ' ' . $nextSay) ?>"><?= sl_phoneRoute($nextSteps, $nextAt) ?><div class="v2-last"><i class="ic ic-sm i-<?= $next->mode === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i><span><b><?= h($next->voyage_no . ' ' . $nextSay) ?>.</b> <?= h($next->origin . ' to ' . $next->destination . ', ' . $nextBooked . $nextWhen) ?>.</span></div></a>
<?php endif; ?>
<section class="dk-card"><div class="dk-top"><div class="dk-ring" role="img" aria-label="<?= h($done . ' of ' . $deskAll . ' done today') ?>"><svg viewBox="0 0 64 64" aria-hidden="true"><circle class="t" cx="32" cy="32" r="27"></circle><circle class="v" cx="32" cy="32" r="27" stroke-dasharray="169.6" stroke-dashoffset="<?= round(169.6 * (1 - $ring), 1) ?>"></circle></svg><b><?= (int) $done ?><?php if ($deskAll < 100): ?><small>/<?= (int) $deskAll ?></small><?php endif; ?></b></div><div class="dk-t"><small>Your desk · <?= h(date('D j M')) ?></small><b><?= $nNeeds ? h($nNeeds . ' thing' . ($nNeeds === 1 ? '' : 's') . ' need' . ($nNeeds === 1 ? 's' : '') . ' you') : 'Nothing needs you' ?></b><span><?= h($done . ' done today' . ($shift && $shift->end_time ? ' · shift ends ' . substr((string) $shift->end_time, 0, 5) : '')) ?></span></div></div>
<?php if ($deskTop): ?><div class="dk-items"><?php foreach ($deskTop as [$di, $dt, $ds, $dp, $dbad, $dh]): ?><a href="<?= h($dh) ?>"><span class="dk-ic<?= $dbad ? ' bad' : '' ?>"><i class="ic i-<?= h($di) ?>" aria-hidden="true"></i></span><span class="dk-tx"><b><?= h($dt) ?></b><?php if ($ds !== ''): ?><small><?= h($ds) ?></small><?php endif; ?></span><em class="<?= $dbad ? 'bad' : '' ?>"><?= h($dp) ?></em></a><?php endforeach; ?></div><?php endif; ?>
<div class="dk-foot"><a class="dk-go" href="<?= h($deskHref) ?>">Open my desk<i class="ic ic-sm i-right" aria-hidden="true"></i></a><a class="dk-sec" href="<?= sl_navAllowed('ops:member', []) ? 'attendance.php' : h(sl_route('Workspace')) ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i><?= h($shiftL) ?></a></div></section>
<?php if ($rv['kpis']): ?>
<section class="mx-k c2">
<?php foreach ($rv['kpis'] as $k): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($k['icon']) ?>" aria-hidden="true"></i></span><small><?= h($k['label']) ?></small></div><b><?= h($k['value']) ?></b><?php if ($k['note'] !== ''): ?><em class="<?= h($k['trend']) ?>"><?= h($k['note']) ?></em><?php endif; ?><?= $k['spark'] ? $spark($k['spark']) : '' ?></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?= $charts ? sl_phoneChartDeck($charts) : '' ?>
<?php if ($moreWork): ?>
<div class="mx-sec"><h2>Your work today</h2></div>
<section class="mx-card mx-list">
<?php foreach ($moreWork as $w): ?>
<a class="mx-row" href="<?= h($w['href']) ?>"><span class="mx-li"><i class="ic i-<?= h($w['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($w['title']) ?></b><?php if ($w['sub'] !== ''): ?><small><?= h($w['sub']) ?></small><?php endif; ?></span><span class="mx-rr"><span class="sl-pill <?= h($w['cls']) ?>"><?= h($w['pill']) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($brief): ?>
<div class="mx-pc">
<?php foreach (array_slice($brief, 0, 6) as $b): $pl = $pill[$b['lvl']] ?? $pill['in']; ?>
<div><span class="sl-pill <?= h($pl[0]) ?>"><?= h($pl[1]) ?></span><b><?= h($b['big'] . ' ' . $b['bigS']) ?></b><small><?= h($b['d']) ?></small><a class="mx-lnk" href="<?= h($b['href']) ?>"><?= h($b['cta']) ?> →</a></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($quick): ?>
<div class="mx-sec"><h2>Quick actions</h2></div>
<section class="mx-act c4">
<?php foreach ($quick as $a): ?><a href="<?= h($a[2]) ?>"><span><i class="ic i-<?= h($a[0]) ?>" aria-hidden="true"></i></span><small><?= h($a[1]) ?></small></a><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!$manager && !in_array($rv['key'], ['developer', 'hr'], true)) include __DIR__ . '/_operation.php'; ?>
<div class="mx-sec"><h2><?= $can('view_activity_logs') ? 'Live activity' : 'Your recent activity' ?></h2><?php if ($can('view_activity_logs')): ?><a href="<?= h(sl_route('ActivityLogs')) ?>">All</a><?php endif; ?></div>
<?php if ($ph['activity']): ?>
<section class="mx-card mx-list">
<?php foreach ($ph['activity'] as $a): ?>
<div class="mx-row<?= $a['bad'] ? ' bad' : '' ?>"><span class="mx-ava"><?= h($a['ini']) ?></span><span class="mx-rm"><b><?= h(ucfirst($a['what'])) ?></b><small><?= h($a['who'] . ($a['sub'] !== '' ? ' · ' . $a['sub'] : '')) ?></small></span><span class="mx-rr"><small><?= h(str_replace(' ago', '', $a['at'])) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('activity', 'Nothing recorded yet', 'Work done in the system shows up here as it happens.') ?></section>
<?php endif; ?>
</main>
