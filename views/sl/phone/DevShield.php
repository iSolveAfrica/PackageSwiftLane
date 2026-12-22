<?php
/** M-DevShield: security posture on a phone (dev_console.php). The Security Centre's own checks (views/sl/data/security.php) for people who may see them, and the ISO register's totals. Data: sl_phdShieldData. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Services';
$iso = $d['iso'];
$todo = array_values(array_filter($d['chk'], fn($c) => $c['d'] !== ''));
$done = array_values(array_filter($d['chk'], fn($c) => $c['d'] === ''));
$n = count($d['chk']);
$row = function (array $c): string {
    $cls = $c['d'] === '' ? 'add' : ($c['d'] === 'e' ? 'del' : '');
    $o = '<details class="ph-more"><summary class="v2-chk ph-sum"><span class="v2-dm ' . $cls . '"><i class="ic ic-sm i-' . ($c['d'] === '' ? 'check' : ($c['d'] === 'e' ? 'x' : 'clock')) . '" aria-hidden="true"></i></span><span style="min-width:0;flex:1"><b>' . h($c['t']) . '</b><small>'
        . h(($c['d'] === 'e' ? 'High. ' : '') . $c['s']) . '</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary><div class="ph-in">';
    foreach ([$c['what'], $c['why'], $c['d'] !== '' ? $c['fix'] : ''] as $t) if (trim((string) $t) !== '') $o .= '<p>' . h(strip_tags((string) $t)) . '</p>';
    $l = '';
    foreach (array_slice($c['links'], 0, 3) as $k) if (($k[3] ?? '') === '') $l .= '<a href="' . h($k[1]) . '">' . h($k[0]) . '</a>';
    return $o . ($l !== '' ? '<div class="mx-chips">' . $l . '</div>' : '') . '</div></details>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Shield', '', ['back' => sl_route('DevOverview')], sl_phDevMore('Open the full Shield')) ?>
<main class="mx-body ndp">
<?php if ($n): ?>
<section class="mx-k c2">
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-shield" aria-hidden="true"></i></span><small>Posture</small></div><b><?= (int) floor($d['pass'] / $n * 100) ?></b><em class="<?= $d['bad'] ? 'down' : ($todo ? 'warn' : 'up') ?>">of 100, <?= (int) $d['pass'] ?> of <?= $n ?> checks</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><small>Open items</small></div><b><?= count($todo) ?></b><em class="<?= $d['bad'] ? 'down' : ($todo ? 'warn' : 'up') ?>"><?= $d['bad'] ? (int) $d['bad'] . ' high' : 'None high' ?></em></div>
</section>
<?= sl_mxSec('To fix') ?>
<section class="mx-card"><?php if (!$todo): ?><?= sl_mxEmpty('check', 'Nothing to fix', 'Every check passes right now.') ?><?php endif; ?><?php foreach ($todo as $c) echo $row($c); ?></section>
<?php if ($done): ?><?= sl_mxSec('In place') ?>
<section class="mx-card"><?php foreach ($done as $c) echo $row($c); ?></section><?php endif; ?>
<?php elseif ($d['can']): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The security checks did not answer. Open this page again, or look in the logs.</span></div>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>The security checks need the system logs permission. The ISO register is open to you.</span></div>
<?php endif; ?>
<section class="mx-card mx-list">
<a class="mx-row" href="iso_readiness.php"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b>ISO readiness</b><small><?= (int) $iso['ready'] ?> of <?= (int) $iso['applies'] ?> controls in place. What auditors will ask for</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php if ($d['can']): ?><a class="mx-row" href="<?= h(sl_route('SecurityCenter')) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Security Center</b><small>Sign-ins, devices and every check in full</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
</section>
</main>
