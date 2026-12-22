<?php
/**
 * M-Monitor (monitor.php): who is on the platform now, past visits and the pages used most today. Rows come from
 * ajax/sl/hm_admin.php (view_system_logs) through dataJs/sl/phone/monitor.js. $d: ok, user, name, retention, who, past.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/monitor.js';
$past = !empty($d['past']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Activity monitor', $d['user'] ? $d['name'] : '', ['back' => $d['user'] ? 'monitor.php' : 'admin_controls.php'], sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'file', 'label' => 'Log centre', 'href' => 'log_center.php'], ['icon' => 'phone', 'label' => 'Everything', 'href' => 'menu.php']])) ?>
<main class="mx-body" data-mon data-user="<?= (int) $d['user'] ?>">
<?php if (!$d['ok']): ?>
<?= sl_phoneState('alert', 'The monitor has no tables yet', 'The database user needs the right to create tables once. Ask whoever runs the server.', [['Back to controls', 'admin_controls.php', true]], 'bad') ?>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>Refreshes every 5 seconds. What people type in a box is never recorded.</span></div>
<?php if (!$d['user']): ?><div class="mx-seg" role="tablist" aria-label="Visits" data-v2-tabs><button type="button" role="tab" id="mt-now" aria-controls="mp-now" aria-selected="<?= $past ? 'false' : 'true' ?>" class="<?= $past ? '' : 'on' ?>">Open now <span data-mon-n></span></button><button type="button" role="tab" id="mt-past" aria-controls="mp-past" aria-selected="<?= $past ? 'true' : 'false' ?>" class="<?= $past ? 'on' : '' ?>">Past visits</button></div><?php endif; ?>
<div id="mp-now" class="v2-rest" role="tabpanel" aria-label="Here now"<?= $past ? ' hidden' : '' ?>>
<section class="mx-card mx-list" data-mon-live aria-busy="true"><div class="mx-row"><span class="mx-rm"><small>Loading who is here…</small></span></div></section>
</div>
<div id="mp-past" class="v2-rest" role="tabpanel" aria-label="Past visits"<?= $past ? '' : ' hidden' ?>>
<?php if (!$d['user']): ?><form class="mx-srch" role="search" data-mon-search data-no-discard><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Search visits by name or page" placeholder="Name or page" autocomplete="off"></label></form><?php endif; ?>
<section class="mx-card mx-list" data-mon-past></section>
<div class="mx-btns" data-mon-more hidden><button type="button" class="mx-btn sec">Show more visits</button></div>
</div>
<div class="mx-sec"><h2>Most used today</h2></div>
<section class="mx-card mx-mts" data-mon-top><small class="mx-note" style="margin:0">Loading…</small></section>
<section class="mx-card mx-kv q-kv"><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Kept for</span><b><?= (int) $d['retention'] ?> days</b></div><div><span><i class="ic ic-sm i-users" aria-hidden="true"></i>Who can see this</span><b><?= h($d['who'] ? implode(', ', $d['who']) : 'People with access to system logs') ?></b></div></section>
<?php endif; ?>
</main>
