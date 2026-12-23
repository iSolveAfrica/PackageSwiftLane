<?php
/** T-Security: the checks, the rules and the latest sign-ins. $d = views/sl/data/security.php sl_securityData(). Read only; a row opens the page where it is changed when this person may open it. */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; // pa_n()
$slPhone['nav'] = 'staff';
$n = count($d['chk']);
$pct = $n ? (int) round($d['passN'] / $n * 100) : 0;
$pill = ['' => ['Good', 'delivered'], 'w' => ['Review', 'pending'], 'e' => ['Fix', 'overdue']];
$tone = ['' => 'plain', 'w' => '', 'e' => 'red'];
$link = function (array $c): string {
    foreach ($c['links'] as $l) if (($l[3] ?? '') === '' && ($l[1] ?? '') !== '' && $l[1][0] !== '#') return (string) $l[1];
    return '';
};
// file, table and constant names say nothing to the reader
$plain = fn(string $t): string => trim(preg_replace(['/\s*\((?:cdb_|lib\/|helpers\/)[^)]*\)/', '/config\.php CDP_\w+ = /', '/config\.php CDP_\w+/', '/CDP_ERROR_LOG not set/', '/display_errors is ON/', '/ · enforcement enforce/'], ['', 'Server setting: ', 'Server settings', 'Not switched on', 'Switched off', ''], $t), ' ·');
$chk = $d['chk'];
usort($chk, fn($a, $b) => ['e' => 0, 'w' => 1, '' => 2][$a['d']] <=> ['e' => 0, 'w' => 1, '' => 2][$b['d']]);
$look = array_values(array_filter($chk, fn($c) => $c['d'] !== ''));
$fix = null;
foreach ($look as $c) if ($link($c) !== '') { $fix = $c; break; }
$c1 = [M_PI * 52, M_PI * 52 * $pct / 100];
$short = fn(string $t) => str_replace(' ago', '', $t);
$bad = array_values(array_filter($d['recent'], fn($r) => !$r['ok']));
$signRow = fn(array $r) => mg_row($r['ok'] ? 'check' : 'x', $r['t'], implode(' · ', array_filter([$r['dev'], $r['ip'], $r['why']])), ['tone' => $r['ok'] ? 'plain' : 'red', 'right' => '<span class="sl-pill ' . ($r['ok'] ? 'delivered' : 'overdue') . '">' . ($r['ok'] ? 'Fine' : 'Failed') . '</span><span class="rt mg-when">' . h($short($r['ago'])) . '</span>']);
$inv = array_filter([['forensics', 'search', 'Forensics', 'Score and traces'], ['monitor', 'eye', 'Who is online', 'Live visits'], ['pkgforensics', 'hash', 'Number check', 'Gaps in parcel numbers']], fn($x) => sl_deskPage($x[0]) !== '');
?>
<?= mg_css() ?>
<?= sl_tabletTop('Security', 'Checked at ' . $d['ran'], mg_more([['icon' => 'monitor', 'label' => 'Full security centre', 'sub' => 'The computer layout', 'href' => 'security_center.php?view=web']]) . '<a class="tbtn" href="' . h(sl_route('SecurityCenter')) . '"><i class="ic i-refresh" aria-hidden="true"></i>Check again</a>') ?>
<main class="tc"><section class="g">
<div class="s4 mg-stack"><article class="hero mg-gauge"><div class="arc" role="img" aria-label="<?= (int) $d['passN'] ?> of <?= $n ?> checks pass"><svg viewBox="0 0 120 66" aria-hidden="true"><path d="M8 60a52 52 0 0 1 104 0" fill="none" stroke="rgba(255,255,255,.16)" stroke-width="11" stroke-linecap="round"/><path d="M8 60a52 52 0 0 1 104 0" fill="none" stroke="#F6AD00" stroke-width="11" stroke-linecap="round" stroke-dasharray="<?= round($c1[1], 1) ?> <?= round($c1[0] + 20, 1) ?>"/></svg><b><?= (int) $d['passN'] ?></b><small>of <?= $n ?> good</small></div>
<h2><?= $look ? pa_n(count($look), 'thing') . ' to look at' : 'Nothing to fix' ?></h2><?php if ($look): ?><ul class="mg-fixes"><?php foreach (array_slice($look, 0, 5) as $c): ?><li class="<?= $c['d'] === 'e' ? 'bad' : '' ?>"><span><?= h($c['t']) ?></span><b><?= $pill[$c['d']][0] ?></b></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($fix): ?><a class="tbtn gold wide" href="<?= h($link($fix)) ?>">Open <?= h(preg_match('/^[A-Z][A-Z]/', $fix['t']) ? $fix['t'] : lcfirst($fix['t'])) ?></a><?php endif; ?></article><?php if ($inv): ?><?= mg_card('Look closer', implode('', array_map(fn($x) => mg_row($x[1], $x[2], $x[3], ['href' => sl_deskPage($x[0]), 'tone' => 'plain']), $inv))) ?><?php endif; ?></div>
<article class="pn clip s8"><div class="ph in"><h2>What we checked</h2></div><div class="mg-rows mg-two"><?php foreach ($chk as $c) echo mg_row(str_replace('i-', '', $c['icon'] === 'i-code' ? 'i-terminal' : $c['icon']), preg_replace('/^(MySQL|PHP) ([\d.]+).*/', '$1 $2', $c['t']), $plain((string) $c['s']), ['href' => $link($c), 'tone' => $tone[$c['d']] ?? 'plain', 'pill' => $pill[$c['d']] ?? null, 'wrap' => true]); ?></div></article>
<article class="pn clip s6"><div class="ph in"><h2>Latest sign-ins</h2><?php if ($d['recent']): ?><div class="chips" data-tb-tabs><button type="button" class="on" aria-controls="sg-all" aria-pressed="true">All</button><button type="button" aria-controls="sg-bad" aria-pressed="false">Failed<em><?= count($bad) ?></em></button></div><?php endif; ?></div>
<div class="mg-rows" id="sg-all"><?= $d['recent'] ? implode('', array_map($signRow, array_slice($d['recent'], 0, 8))) : mg_none('key', 'No sign-ins recorded') ?></div><div class="mg-rows" id="sg-bad" hidden><?= $bad ? implode('', array_map($signRow, array_slice($bad, 0, 8))) : mg_none('check', 'None failed') ?></div>
<?php if ($d['logsHref'] !== ''): ?><a class="mg-foot" href="<?= h($d['logsHref']) ?>">All sign-ins</a><?php endif; ?></article>
<?= mg_card('Rules for everybody', implode('', array_map(fn($p) => mg_row($p['on'] ? 'lock' : 'alert', $p['t'], $plain((string) $p['d']), ['tone' => $p['on'] ? 'plain' : '', 'wrap' => true, 'href' => ($p['href'] ?? '') !== '' && $p['href'][0] !== '#' && ($p['needs'] ?? '') === '' ? $p['href'] : '', 'pill' => $p['on'] ? ['On', 'delivered'] : ['Off', 'plain']]), $d['policy'])), 's6') ?>
</section></main>
