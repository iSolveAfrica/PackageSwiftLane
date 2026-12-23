<?php
/** How safe the app is: score, what to fix, what is in place. $sh = sl_phdShieldData(). Shared by DevShield and, beside the tools, DevMore. */
$iso = $sh['iso'];
$n = count($sh['chk']);
$todo = array_values(array_filter($sh['chk'], fn($c) => $c['d'] !== ''));
$done = array_values(array_filter($sh['chk'], fn($c) => $c['d'] === ''));
$score = $n ? (int) floor($sh['pass'] / $n * 100) : 0;
$row = function (array $c): string {
    $l = '';
    foreach (array_slice($c['links'], 0, 3) as $k) if (($k[3] ?? '') === '') $l .= '<a class="tbtn" href="' . h($k[1]) . '">' . h($k[0]) . '</a>';
    $p = '';
    foreach ([$c['what'], $c['why'], $c['d'] !== '' ? $c['fix'] : ''] as $t) if (trim((string) $t) !== '') $p .= '<p>' . h(strip_tags((string) $t)) . '</p>';
    return '<details class="dv-de"><summary class="lr"><span class="gi ' . ($c['d'] === '' ? 'green' : ($c['d'] === 'e' ? 'red' : '')) . '"><i class="ic i-' . ($c['d'] === '' ? 'check' : ($c['d'] === 'e' ? 'alert' : 'clock')) . '" aria-hidden="true"></i></span><span class="tx wr"><b>' . h($c['t']) . '</b><small>' . h(($c['d'] === 'e' ? 'High. ' : '') . $c['s']) . '</small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><div class="dv-in">' . $p . ($l !== '' ? '<div class="rowx wrapx">' . $l . '</div>' : '') . '</div></details>';
};
?>
<div class="ph in"><h2>Shield</h2><?php if ($sh['can']): ?><a class="lk" href="<?= h(sl_route('SecurityCenter')) ?>">Security Center</a><?php endif; ?></div>
<?php if ($n): ?><div class="dv-ri"><svg viewBox="0 0 100 100" role="img" aria-label="<?= $score ?> of 100"><circle cx="50" cy="50" r="42"/><circle class="v" cx="50" cy="50" r="42" pathLength="100" stroke-dasharray="<?= $score ?> 100" transform="rotate(-90 50 50)"/><text x="50" y="50" dy=".35em" text-anchor="middle"><?= $score ?></text></svg>
<div class="kv"><div><small>Still to fix</small><b><?= count($todo) ?></b></div><div><small>High</small><b class="<?= $sh['bad'] ? 'dn' : '' ?>"><?= (int) $sh['bad'] ?></b></div><div><small>Checks passed</small><b><?= (int) $sh['pass'] ?> of <?= $n ?></b></div><div><small>ISO controls in place</small><b><?= (int) $iso['ready'] ?> of <?= (int) $iso['applies'] ?></b></div></div></div>
<div class="dv-2l"><div><h3>To fix</h3><?php foreach ($todo as $c) echo $row($c); ?><?php if (!$todo): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Nothing to fix</b></div><?php endif; ?></div>
<?php if ($done): ?><div><h3>In place</h3><?php foreach ($done as $c) echo $row($c); ?></div><?php endif; ?></div>
<?php else: ?><div class="dv-pd"><div class="note<?= $sh['can'] ? '' : ' info' ?>"><i class="ic i-<?= $sh['can'] ? 'alert' : 'lock' ?>" aria-hidden="true"></i><span><?= $sh['can'] ? 'The security checks did not answer. Open this page again, or look in the logs.' : 'The security checks need the system logs permission.' ?></span></div></div><?php endif; ?>
<div class="dv-l"><?= sl_tdvRow('file', 'ISO readiness', 'What auditors will ask for', '', 'iso_readiness.php') ?></div>
