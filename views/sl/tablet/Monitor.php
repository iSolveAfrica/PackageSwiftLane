<?php
/**
 * T-Live: who is online and past visits, the chosen visit beside them (monitor.php?replay=ID in a frame). Rows: ajax/sl/hm_admin.php
 * through dataJs/sl/phone/monitor.js. $d: ok, user, name, retention, who, past.
 */
require_once __DIR__ . '/_mg.php';
array_push($slPhone['scripts'], 'dataJs/sl/phone/monitor.js', 'dataJs/sl/tablet/manage.js');
$past = !empty($d['past']) || $d['user'];
$who = $d['who'] ? implode(', ', $d['who']) : 'People with access to system logs';
sl_phoneSheet('montop', $d['user'] ? 'Most used in 30 days' : 'Most used today', '<div class="v2-shb"><section class="mg-mtop" data-mon-top><small>Loading…</small></section></div>');
sl_phoneSheet('monwho', 'Who can see this', '<div class="v2-shb"><section class="mx-kv" style="padding:0"><div><span>People</span><b>' . h($who) . '</b></div><div><span>Kept for</span><b>' . (int) $d['retention'] . ' days</b></div><div><span>Typing and codes</span><b>Never recorded</b></div></section></div>');
?>
<?= mg_css() ?>
<?= sl_tabletTop($d['user'] ? $d['name'] : 'Who is online', $d['user'] ? 'Every visit' : 'Updates every 5 seconds', $d['ok'] ? '<button type="button" class="tbtn" data-sheet="montop" aria-haspopup="dialog"><i class="ic i-chart" aria-hidden="true"></i>Most used</button>' . sl_tabletIcon('shield', 'Who can see this', '', 'data-sheet="monwho" aria-haspopup="dialog"') : '', $d['user'] ? 'monitor.php' : '') ?>
<main class="tc fit" data-mon data-user="<?= (int) $d['user'] ?>">
<?php if (!$d['ok']): ?><section class="pn"><?= mg_none('alert', 'The monitor has no tables yet', 'Ask whoever runs the server to allow it once.') ?></section>
<?php else: ?><div class="sp2 mg-live"><section class="pn tl" aria-label="Visits">
<div class="top"><?php if (!$d['user']): ?><div class="chips" role="tablist" aria-label="Visits" data-v2-tabs><button type="button" role="tab" id="mt-now" aria-controls="mp-now" aria-selected="<?= $past ? 'false' : 'true' ?>"<?= $past ? '' : ' class="on"' ?>>Online<em data-mon-n></em></button><button type="button" role="tab" id="mt-past" aria-controls="mp-past" aria-selected="<?= $past ? 'true' : 'false' ?>"<?= $past ? ' class="on"' : '' ?>>Past visits</button></div><?php endif; ?></div>
<div class="rows" id="mp-now" role="tabpanel" aria-label="Online now"<?= $past ? ' hidden' : '' ?>><div data-mon-live aria-busy="true"><?= mg_none('eye', 'Looking who is here') ?></div></div>
<div class="rows" id="mp-past" role="tabpanel" aria-label="Past visits"<?= $past ? '' : ' hidden' ?>><?php if (!$d['user']): ?><form role="search" class="mg-mq" data-mon-search data-no-discard><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Search visits by name or page" placeholder="Name or page" autocomplete="off"></label></form><?php endif; ?><div data-mon-past></div><div class="mg-more" data-mon-more hidden><button type="button" class="tbtn wide">Show more visits</button></div></div>
</section>
<section class="pn clip mg-frame" aria-label="The chosen visit"><div class="mg-pick"><?= mg_none('eye', 'Choose a visit') ?></div><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= sl_tabletFrame('visit', '', 'The chosen visit') ?></section></div><?php endif; ?>
</main>
