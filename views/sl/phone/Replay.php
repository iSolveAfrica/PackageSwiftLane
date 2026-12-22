<?php
/**
 * M-Replay (monitor.php?replay=ID): one visit, its recording and what happened. Data: ajax/sl/hm_admin.php
 * (action=session and action=rec, view_system_logs); player: assets/vendor/rrweb; script dataJs/sl/phone/monitor.js.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'assets/vendor/rrweb/rrweb-player-2.2.2.min.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/monitor.js';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/vendor/rrweb/rrweb-player-2.2.2.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Visit replay', 'Loading the visit…', ['back' => 'monitor.php'], sl_phoneMore([['icon' => 'eye', 'label' => 'Activity monitor', 'href' => 'monitor.php'], ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')]])) ?>
<main class="mx-body" data-rep="<?= (int) $d['sid'] ?>">
<div data-rep-gone hidden><?= sl_phoneState('clock', 'This visit is not on record', 'Visits are kept for ' . (int) $d['retention'] . ' days, then removed.', [['Back to the monitor', 'monitor.php']], 'wait') ?></div>
<div class="v2-rest" data-rep-main>
<section class="mx-card mx-kv q-kv" data-rep-who hidden></section>
<label class="mx-f" data-rep-pages hidden><small>Page</small><select class="mx-in mx-inp" aria-label="Page of this visit"></select></label>
<section class="mx-card v2-next">
<div class="q-box" data-rep-box><p role="status">Loading the recording…</p></div>
<div class="mx-mt"><div><span data-rep-at>0:00</span><b data-rep-all>0:00</b></div><span class="q-trk"><span class="mx-trk"><i data-rep-bar style="width:0"></i></span><input type="range" min="0" max="1000" value="0" aria-label="Position in the recording" data-rep-seek disabled></span></div>
<div class="mx-two"><button type="button" class="mx-btn" data-rep-play disabled><i class="ic ic-sm i-play" aria-hidden="true"></i><span>Play</span></button><button type="button" class="mx-btn sec" data-rep-skip aria-pressed="false" disabled>Skip quiet parts</button></div>
</section>
<div class="mx-sec"><h2>What happened</h2></div>
<section class="mx-card"><ol class="mx-tl q-tl" data-rep-tl></ol></section>
<div class="mx-btns" data-rep-more hidden><button type="button" class="mx-btn sec">Show more</button></div>
</div>
<div class="mx-ban info"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>Everything typed, codes and passwords included, is covered in replays. The rest of the page is shown as the person saw it, so keep it private.</span></div>
</main>
