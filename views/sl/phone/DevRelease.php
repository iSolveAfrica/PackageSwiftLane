<?php
/** M-DevRelease: release evidence (dev_release.php). The commit this server runs, recorded deployments and checks it can see itself. Anything without a record says so. Data: sl_phdReleaseData. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$head = $d['dep']['head'] ?? null;
$last = $d['dep']['history'][0] ?? null;
$st = ['passed' => ['add', 'check', 'Passed'], 'failed' => ['del', 'x', 'Failed'], 'warning' => ['', 'alert', 'Check'], 'unknown' => ['', 'clock', 'No record']];
$ev = function (?object $r, string $t, string $none): string {
    if (!$r) return sl_phdChk('clock', '', $t, $none, 'No record');
    $ok = $r->status === 'verified';
    return sl_phdChk($ok ? 'check' : ($r->status === 'failed' ? 'x' : 'clock'), $ok ? 'add' : ($r->status === 'failed' ? 'del' : ''), $t, $r->title . ', ' . sl_date($r->observed_at, 'j M Y'), ucfirst(str_replace('_', ' ', $r->status)));
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Release evidence', '', ['back' => 'dev_more.php'], sl_phDevMore('Open deployments')) ?>
<main class="mx-body ndp">
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= $d['native'] ? 'Phone build settings were found in the code (' . h(implode(', ', $d['native'])) . '). No finished store build is recorded here.' : 'No store build of the phone app exists. People install the web app, and it always runs the code below.' ?></span></div>
<?= sl_mxSec('Phone app') ?>
<?= sl_phdKv([
    ['git', 'Commit', $head && $head['hash'] ? substr((string) $head['hash'], 0, 7) . ($head['branch'] ? ' on ' . $head['branch'] : '') : 'No code history on this server'],
    ['clock', 'Code last changed', $last ? sl_date($last['ts'], 'j M Y H:i') : 'Not recorded'],
    ['tag', 'Version', $d['version'] !== '' ? $d['version'] : 'Not set'],
    ['rocket', 'Store build', 'Not built yet'],
    ['cpu', 'Runs as', 'Installed web app, PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION],
    ['server', 'Points at', $d['host'] !== '' ? $d['host'] : 'Address not set'],
]) ?>
<?= sl_mxSec('Checked by this server') ?>
<section class="mx-card">
<?php foreach ($d['dep']['pipeline'] ?? [] as $p): if ($p['name'] === 'Health check') continue; /* needs the live service checks, which are on Services */ [$cls, $ic, $word] = $st[$p['state']] ?? $st['unknown']; ?>
<?= sl_phdChk($ic, $cls, $p['name'], $p['detail'] . ($p['at'] ? ', ' . sl_date($p['at'], 'j M H:i') : ''), $word) ?>
<?php endforeach; ?>
<?= sl_phdChk($d['https'] ? 'check' : 'x', $d['https'] ? 'add' : 'del', 'Secure address', $d['https'] ? 'The site opens over HTTPS, so phones can install it' : 'Phones only install the app from an HTTPS address', $d['https'] ? 'Passed' : 'Failed') ?>
<?php foreach ($d['apps'] as $a): ?><?= sl_phdChk($a['miss'] ? 'x' : 'check', $a['miss'] ? 'del' : 'add', $a['t'] . ' can be installed', $a['miss'] ? 'Missing: ' . implode(', ', $a['miss']) : 'App file, offline page and icons are in place', $a['miss'] ? 'Failed' : 'Passed') ?><?php endforeach; ?>
<?php if ($d['mig'] && (int) $d['mig']->n): ?><?= sl_phdChk('database', 'add', 'Database updates', sl_num($d['mig']->n) . ' applied, the last ' . sl_date($d['mig']->at, 'j M Y H:i'), 'Recorded') ?><?php endif; ?>
</section>
<?= sl_mxSec('Before anyone installs it') ?>
<section class="mx-card">
<?= $ev($d['install'], 'Clean install and upgrade', 'No test recorded yet') ?>
<?= $ev($d['rollback'], 'Going back to the last version', 'No rehearsal recorded yet') ?>
<?= $ev($d['privacy'], 'Privacy answers', 'Location, camera and notifications: nothing recorded yet') ?>
<?= $ev($d['test'], 'Latest test result', 'No test result recorded yet') ?>
</section>
<?= sl_mxSec('Deployments', 'See all', sl_route('DevDeployments')) ?>
<section class="mx-card mx-list">
<?php foreach ($d['deploys'] as $r): $ok = $r->status === 'success'; ?><div class="mx-row"><span class="mx-li"><i class="ic i-rocket" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(ucfirst((string) $r->environment) . ($r->version ? ' ' . $r->version : '')) ?></b><small><?= h(trim(($r->commit_sha ? substr((string) $r->commit_sha, 0, 7) . ', ' : '') . sl_date($r->deployed_at, 'j M Y H:i'))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $ok ? 'delivered' : 'overdue' ?>"><?= h(ucfirst(str_replace('_', ' ', (string) $r->status))) ?></span></span></div><?php endforeach; ?>
<?php foreach ($d['runs'] as $r): $ok = $r->conclusion === 'success'; ?><a class="mx-row" href="<?= h(preg_match('#^https://#', (string) $r->url) ? $r->url : sl_route('DevIntegrations')) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-li"><i class="ic i-git" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h((string) $r->workflow_name) ?></b><small><?= h(substr((string) $r->head_sha, 0, 7) . ', ' . sl_date($r->created_at, 'j M Y H:i')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $ok ? 'delivered' : ($r->conclusion ? 'overdue' : 'pending') ?>"><?= h(ucfirst((string) ($r->conclusion ?: $r->status))) ?></span></span></a><?php endforeach; ?>
<?php if (!$d['deploys'] && !$d['runs']): ?><?= sl_mxEmpty('rocket', 'No deployment recorded', 'Record one on the Deployments page after it is live.') ?><?php endif; ?>
</section>
<div class="mx-btns"><?php if ($d['eng']): ?><a class="mx-btn" href="<?= h(sl_route('DevEngineering')) ?>#record-evidence">Record evidence</a><?php endif; ?><a class="mx-btn sec" href="<?= h(sl_route('DevDeployments')) ?>">Open deployments</a></div>
</main>
