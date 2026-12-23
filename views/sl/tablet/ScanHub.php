<?php
/**
 * T-Scan: the camera beside the typed number and what was found. dataJs/sl/phone/wh_scan.js reads the label (the camera where
 * the browser can, a hand scanner or typing everywhere) and asks ajax/sl/wh_scan_ajax.php op=find what this person may do.
 * The list of what was scanned is kept by dataJs/sl/tablet/ship.js on this device until the app is closed.
 */
require_once CDP_ROOT . '/views/sl/phone/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$slPhone['scripts'][] = 'dataJs/sl/phone/wh_scan.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$jobs = array_filter([['find', 'search', 'Find', ''], $d['intake'] ? ['intake', 'inbox', 'Intake', sl_route('PackageIntake')] : null, $d['hand'] ? ['hand', 'key', 'Hand out', sl_route('HandOut')] : null,
    $d['loads'] ? ['load', 'upload', 'Load', 'load_check.php'] : null, $d['loads'] ? ['unload', 'download', 'Unload', 'unload.php'] : null]);
$code = mb_substr(trim(is_string($_GET['code'] ?? null) ? $_GET['code'] : ''), 0, 120);
?>
<?= sl_wmCss() ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Scan', '', $d['readyHref'] !== '' ? '<a class="tbtn" href="' . h($d['readyHref']) . '"><i class="ic i-key" aria-hidden="true"></i>Ready to hand over</a>' : '') ?>
<?php if (!$d['see']): ?><main class="tc fit"><section class="pn scr"><div class="none" style="flex:1"><i class="ic i-lock" aria-hidden="true"></i><b>Your account cannot look at parcels</b><a class="tbtn" href="my_queue.php">Open my queue</a></div></section></main>
<?php else: ?>
<main class="tc fit" data-ws="find" data-ws-receive="<?= $d['receive'] ? 1 : 0 ?>"><div class="ts-sc">
<section class="ts-cam" aria-label="Camera"><?= sl_wmFinder('Tap to start the camera') ?><div class="ts-jobs" role="group" aria-label="What the scan does"><?php foreach ($jobs as [$k, $i, $l, $u]): ?><button type="button" data-ws-job="<?= $k ?>" data-text="" data-href="<?= h($u) ?>" aria-pressed="<?= $k === 'find' ? 'true' : 'false' ?>"><i class="ic i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div></section>
<section class="pn ts-col ts-sty" aria-label="Type the number"><div class="rowx" style="min-height:0"><h2>Type the number</h2><span class="push" data-ws-jobgo hidden><a class="lk" href="#">Open</a></span></div>
<form class="ts-fi" data-ws-form novalidate><input class="mono" name="code" data-ws-code aria-label="Parcel, locker or carrier number" placeholder="Parcel, locker or carrier" value="<?= h($code) ?>" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="go" maxlength="120"><button type="submit" class="tbtn pri">Find</button></form><span data-ws-jobtext hidden></span>
<div class="ts-hits" data-ws-hits aria-live="polite"></div>
<div class="ts-col" data-ws-miss hidden><p class="note bad" style="margin:0"><i class="ic i-alert" aria-hidden="true"></i><span data-ws-misstext>No parcel has this label</span></p><?php if ($d['intake']): ?><a class="tbtn wide" href="<?= h(sl_route('PackageIntake')) ?>" data-ws-intake>Add it to intake</a><?php endif; ?></div></section>
<section class="pn tl" aria-label="Scanned here"><div class="ph in"><h2>Scanned here</h2><button type="button" class="ts-cl push" data-ts-sclear hidden>Clear</button></div><div class="rows" data-ts-scans></div><div class="none" data-ts-snone><i class="ic i-scan" aria-hidden="true"></i><b>Nothing scanned yet</b></div></section>
</div></main>
<?php if ($d['receive']) {
    $o = '<option value="">No bay yet</option>';
    foreach ($d['bays'] as $b) $o .= '<option>' . h($b) . '</option>';
    sl_phoneSheet('recv', 'Receive into the warehouse', '<form class="ts-col ts-sh" data-ws-recv><input type="hidden" name="op" value="receive"><input type="hidden" name="tracking" value=""><b class="mono" data-ws-recvid></b><label class="fld">Bay<select name="bay">' . $o . '</select></label><button type="submit" class="tbtn pri wide">Receive it</button></form>');
} ?>
<?php endif; ?>
