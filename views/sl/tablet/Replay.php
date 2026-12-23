<?php
/** T-Replay (monitor.php?replay=ID): one visit, its recording and what happened beside it. Data: ajax/sl/hm_admin.php through dataJs/sl/phone/monitor.js; player: assets/vendor/rrweb. */
require_once __DIR__ . '/_mg.php';
array_push($slPhone['scripts'], 'assets/vendor/rrweb/rrweb-player-2.2.2.min.js', 'dataJs/sl/phone/monitor.js');
?>
<?= mg_css() ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/vendor/rrweb/rrweb-player-2.2.2.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<div class="mx-ttl" hidden><small></small></div>
<?= sl_tabletTop('One visit', 'Typing, codes and passwords are covered', '<a class="tbtn" href="monitor.php"><i class="ic i-eye" aria-hidden="true"></i>Who is online</a>', 'monitor.php') ?>
<main class="tc fit" data-rep="<?= (int) $d['sid'] ?>">
<section class="pn" data-rep-gone hidden><?= mg_none('clock', 'This visit is not on record', 'Visits are kept for ' . (int) $d['retention'] . ' days.', '<a class="tbtn" href="monitor.php">Who is online</a>') ?></section>
<div class="sp2 mg-log mg-rep" data-rep-main><section class="pn mg-body"><section class="mx-kv q-kv mg-who" data-rep-who hidden></section><label class="fld mg-pg" data-rep-pages hidden><select aria-label="Page of this visit"></select></label>
<div class="q-box" data-rep-box><p role="status">Loading the recording…</p></div><div class="mx-mt"><div><span data-rep-at>0:00</span><b data-rep-all>0:00</b></div><span class="q-trk"><span class="mx-trk"><i data-rep-bar style="width:0"></i></span><input type="range" min="0" max="1000" value="0" aria-label="Position in the recording" data-rep-seek disabled></span></div>
<div class="mg-btns"><button type="button" class="tbtn pri" data-rep-play disabled><i class="ic ic-sm i-play" aria-hidden="true"></i><span>Play</span></button><button type="button" class="tbtn" data-rep-skip aria-pressed="false" disabled>Skip quiet parts</button></div></section>
<section class="pn clip mg-sp" aria-label="What happened"><div class="ph in"><h2>What happened</h2></div><div class="mg-body"><ol class="mx-tl q-tl" data-rep-tl></ol><div data-rep-more hidden><button type="button" class="tbtn wide">Show more</button></div></div></section></div></main>
