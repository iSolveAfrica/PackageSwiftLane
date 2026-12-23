<?php
/** T-DevDeploy, Phone app: the code installed apps run, what this server checked and what was recorded. $d = sl_phdReleaseData(). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Releases';
$head = $d['dep']['head'] ?? null;
$last = $d['dep']['history'][0] ?? null;
$ok = ['green', 'check', 'Passed'];
$no = ['red', 'x', 'Failed'];
$none = ['', 'clock', 'No record'];
$line = fn(array $s, string $t, string $sub, string $w = '') => '<div class="lr"><span class="gi ' . $s[0] . '"><i class="ic i-' . $s[1] . '" aria-hidden="true"></i></span><span class="tx wr"><b>' . h($t) . '</b><small>' . h($sub) . '</small></span><span class="sl-pill ' . ($s[0] === 'green' ? 'delivered' : ($s[0] === 'red' ? 'overdue' : 'plain')) . '">' . h($w ?: $s[2]) . '</span></div>';
$ev = fn(?object $r, string $t) => $r ? $line($r->status === 'verified' ? $ok : ($r->status === 'failed' ? $no : $none), $t, $r->title . ' · ' . sl_date($r->observed_at, 'j M Y'), ucfirst(str_replace('_', ' ', (string) $r->status))) : $line($none, $t, 'Nothing recorded yet');
?>
<?= sl_tabletTop('Releases', $d['native'] ? 'Phone build settings found, no finished store build recorded' : 'People install the web app; there is no store build', sl_phDevMore('Full page') . ($d['eng'] ? '<a class="tbtn pri" href="' . h(sl_route('DevEngineering')) . '#record-evidence"><i class="ic i-plus" aria-hidden="true"></i>Record a test</a>' : '')) ?>
<main class="tc">
<?= sl_tdvTabs('releases', 'phone') ?>
<section class="pn pad"><div class="kv c3"><?php foreach ([['Version', $d['version'] !== '' ? $d['version'] : 'Not set'], ['Code', $head && $head['hash'] ? substr((string) $head['hash'], 0, 7) . ($head['branch'] ? ' on ' . $head['branch'] : '') : 'No history on this server'], ['Code last changed', $last ? sl_date($last['ts'], 'j M Y H:i') : 'Not recorded'], ['Store build', $d['native'] ? 'Not finished' : 'None'], ['Address', $d['host'] !== '' ? $d['host'] : 'Not set'], ['Runs as', 'Installed web app, PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION]] as [$l, $v]): ?><div><small><?= $l ?></small><b><?= h($v) ?></b></div><?php endforeach; ?></div></section>
<section class="g dv-st"><article class="pn clip s6"><div class="ph in"><h2>Checked by this server</h2></div><div class="dv-l">
<?php foreach ($d['dep']['pipeline'] ?? [] as $p) if ($p['name'] !== 'Health check') echo $line(['passed' => $ok, 'failed' => $no, 'warning' => ['', 'alert', 'Look']][$p['state']] ?? $none, $p['name'], $p['detail'] . ($p['at'] ? ' · ' . sl_date($p['at'], 'j M H:i') : '')); ?>
<?= $line($d['https'] ? $ok : $no, 'Secure address', $d['https'] ? 'Phones can install it' : 'Phones only install from a secure address') ?>
<?php foreach ($d['apps'] as $a) echo $line($a['miss'] ? $no : $ok, $a['t'], $a['miss'] ? 'Missing: ' . implode(', ', $a['miss']) : 'App file, offline page and icons are there'); ?>
<?php if ($d['mig'] && (int) $d['mig']->n) echo $line($ok, 'Database changes', sl_num($d['mig']->n) . ' run, the last ' . sl_date($d['mig']->at, 'j M Y'), 'Recorded'); ?></div></article>
<div class="col s6"><article class="pn clip"><div class="ph in"><h2>Before anyone installs it</h2></div><div class="dv-l"><?= $ev($d['install'], 'Clean install and upgrade') . $ev($d['rollback'], 'Going back to the last version') . $ev($d['privacy'], 'Privacy answers') . $ev($d['test'], 'Latest test') ?></div></article>
<article class="pn clip"><div class="ph in"><h2>Put live</h2><a class="lk" href="<?= h(sl_route('DevDeployments')) ?>">All</a></div><div class="dv-l"><?php foreach ($d['deploys'] as $r) echo sl_tdvRow('rocket', ucfirst((string) $r->environment) . ($r->version ? ' ' . $r->version : ''), trim(($r->commit_sha ? substr((string) $r->commit_sha, 0, 7) . ' · ' : '') . sl_date($r->deployed_at, 'j M Y H:i')), '<span class="sl-pill ' . ($r->status === 'success' ? 'delivered' : 'overdue') . '">' . h(['success' => 'Done', 'rolled_back' => 'Taken back', 'failure' => 'Failed'][$r->status] ?? ucfirst((string) $r->status)) . '</span>'); ?>
<?php foreach ($d['runs'] as $r) echo sl_tdvRow('git', (string) $r->workflow_name, substr((string) $r->head_sha, 0, 7) . ' · ' . sl_date($r->created_at, 'j M Y H:i'), '<span class="sl-pill ' . ($r->conclusion === 'success' ? 'delivered' : ($r->conclusion ? 'overdue' : 'pending')) . '">' . h(ucfirst((string) ($r->conclusion ?: $r->status))) . '</span>', preg_match('#^https://#', (string) $r->url) ? (string) $r->url : sl_route('DevIntegrations')); ?>
<?php if (!$d['deploys'] && !$d['runs']): ?><div class="none"><i class="ic i-rocket" aria-hidden="true"></i><b>No release recorded</b></div><?php endif; ?></div></article></div></section></main>
