<?php
/**
 * M-Security: security checks, policy states and recent sign-ins. Same $d as the web page
 * (views/sl/data/security.php sl_securityData). Read-only: policy rows are copies of the real settings and link
 * to where each one is changed (only links the viewer's role may open, as on the web page).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$n = count($d['chk']);
$pct = $n ? (int) round($d['passN'] / $n * 100) : 0;
$pill = ['' => ['OK', 'delivered'], 'w' => ['Review', 'onway'], 'e' => ['Fix', 'overdue']];
$firstLink = function (array $c): string {
    foreach ($c['links'] as $l) if (($l[3] ?? '') === '' && ($l[1] ?? '') !== '' && $l[1][0] !== '#') return (string) $l[1];
    return '';
};
// The web page names files, tables and constants in its notes; the phone screen leaves those out.
$plain = fn(string $t): string => trim(preg_replace(['/\s*\((?:cdb_|lib\/|helpers\/)[^)]*\)/', '/config\.php CDP_\w+ = /', '/config\.php CDP_\w+/', '/CDP_ERROR_LOG not set/', '/display_errors is ON/'], ['', 'Server setting: ', 'Server settings', 'Not switched on', 'Switched off'], $t), ' ·');
// Checks to look at first, then the passing ones.
$chk = $d['chk'];
usort($chk, fn($a, $b) => ['e' => 0, 'w' => 1, '' => 2][$a['d']] <=> ['e' => 0, 'w' => 1, '' => 2][$b['d']]);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('Security center', 'Checked at ' . $d['ran'], ['back' => 'menu.php'], sl_deskMore([['icon' => 'refresh', 'label' => 'Run the checks again', 'href' => sl_route('SecurityCenter')], ['icon' => 'monitor', 'label' => 'Full security center', 'sub' => 'The computer layout', 'href' => 'security_center.php?view=web']])) ?>
<main class="mx-body">
<section class="mx-hero">
  <div class="mx-hk">Checks passing<span class="mx-tag"><?= $d['warnN'] ? 'Look at ' . (int) $d['warnN'] : 'All clear' ?></span></div>
  <b class="mx-hv"><?= (int) $d['passN'] ?> of <?= $n ?></b>
  <small><?= $d['warnN'] ? (int) $d['warnN'] . ' thing' . ($d['warnN'] === 1 ? '' : 's') . ' to look at' : 'Nothing to fix' ?> · checked <?= h($d['ran']) ?></small>
  <div class="mx-prog"><i style="width:<?= $pct ?>%"></i></div>
</section>
<section class="mx-card mx-list pc-wrap">
<?php foreach ($chk as $c): $href = $firstLink($c); $tag = $href !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row"<?= $href !== '' ? ' href="' . h($href) . '"' : '' ?>><span class="mx-li"><i class="ic <?= h($c['icon'] === 'i-code' ? 'i-terminal' : $c['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['t']) ?></b><small><?= h($plain((string) $c['s'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($pill[$c['d']][1] ?? '') ?>"><?= h($pill[$c['d']][0] ?? '') ?></span></span></<?= $tag ?>>
<?php endforeach; ?>
</section>
<?= sl_mxSec('Policies') ?>
<section class="mx-card mx-list pc-wrap">
<?php foreach ($d['policy'] as $p): $href = ($p['href'] ?? '') !== '' && $p['href'][0] !== '#' && ($p['needs'] ?? '') === '' ? $p['href'] : ''; ?>
  <<?= $href !== '' ? 'a href="' . h($href) . '"' : 'div' ?> class="mx-row"><span class="mx-li"><i class="ic i-<?= $p['on'] ? 'lock' : 'alert' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($p['t']) ?></b><small><?= h($plain((string) $p['d'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $p['on'] ? 'delivered' : 'plain' ?>"><?= $p['on'] ? 'On' : 'Off' ?></span></span></<?= $href !== '' ? 'a' : 'div' ?>>
<?php endforeach; ?>
</section>
<p class="mx-note">These show the real settings. Tap one to change it where it lives.</p>
<?php if ($d['recent']): ?>
<?= sl_mxSec('Recent sign-ins', $d['logsHref'] !== '' ? 'All' : '', $d['logsHref']) ?>
<section class="mx-card mx-list pc-wrap">
<?php foreach (array_slice($d['recent'], 0, 8) as $r): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $r['ok'] ? 'check' : 'x' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['t']) ?></b><small><?= h(implode(' · ', array_filter([$r['dev'], $r['ip'], $r['why']]))) ?></small></span><span class="mx-rr"><small><?= h($r['ago']) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php $inv = array_filter([['forensics', 'search', 'Forensics', 'Integrity score and traces'], ['monitor', 'activity', 'Activity monitor', 'Live visits'], ['pkgforensics', 'hash', 'Number audit', 'Gaps in parcel numbers']], fn($x) => sl_deskPage($x[0]) !== ''); if ($inv): ?>
<?= sl_mxSec('Investigate') ?>
<section class="mx-card mx-list">
<?php foreach ($inv as [$vi, $vc, $vt, $vs]): ?>
<a class="mx-row" href="<?= h(sl_deskPage($vi)) ?>"><span class="mx-li"><i class="ic i-<?= $vc ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($vt) ?></b><small><?= h($vs) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
