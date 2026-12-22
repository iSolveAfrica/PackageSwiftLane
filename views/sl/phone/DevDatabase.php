<?php
/**
 * M-DevDb: Database & migrations. Same $d as the web DevDatabase (dev_database.php + helpers/dev_migrations.php).
 * Every action is the web page's own POST to dev_database.php (op=run_all | run | mark | upload | delete |
 * private_create, _csrf_token, password re-entered where the web page asks for it); the page redirects back with a flash.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$files = $d['files'];
$count = array_count_values(array_column($files, 'status'));
$pending = $count['pending'] ?? 0;
$attention = ($count['failed'] ?? 0) + ($count['changed'] ?? 0) + ($count['looks_applied'] ?? 0) + $pending;
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$st = ['applied' => ['Applied', 'delivered'], 'pending' => ['Pending', 'pending'], 'changed' => ['Changed since run', 'pending'], 'failed' => ['Failed', 'overdue'], 'looks_applied' => ['Looks applied', 'transit']];
$lastRun = null; $failed = 0;
foreach ($files as $f) { if (!empty($f['rec']['applied_at']) && ($lastRun === null || $f['rec']['applied_at'] > $lastRun)) $lastRun = $f['rec']['applied_at']; }
foreach ($d['jobs'] as $j) { if ($j->status === 'failed') $failed++; }
$unlocked = (int) ($d['unlockedUntil'] ?? 0); // the password is asked once per sign-in, as on the web page
$canRun = !$d['demo'] && !$d['wait'];
$tiles = [
    ['clock', 'Pending', (string) $pending, $pending ? 'Oldest first' : 'Nothing to run', $pending ? 'warn' : ''],
    ['check', 'Applied', (string) ($count['applied'] ?? 0), '', ''],
    ['database', 'Looks applied', (string) ($count['looks_applied'] ?? 0), 'Tables exist', ''],
    ['activity', 'Last run', $lastRun ? sl_ago($lastRun) : '—', $failed ? $failed . ' failed job' . ($failed === 1 ? '' : 's') : 'No failures', $failed ? 'warn' : ''],
];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Database & migrations', '', ['back' => sl_route('DevOverview')], sl_phDevMore()) ?>
<main class="mx-body ndp">
<?php if ($d['flash']): ?><div class="mx-ban <?= $d['flash']['ok'] ? 'ok' : 'bad' ?>" role="status"><i class="ic ic-sm i-<?= $d['flash']['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i><span><?= h($d['flash']['message']) ?></span></div><?php endif; ?>
<?php if ($d['demo']): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Demo mode: migrations cannot be run.</span></div><?php endif; ?>
<?php if ($d['wait']): ?><div class="mx-ban bad"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Too many wrong passwords. Try again in <?= (int) ceil($d['wait'] / 60) ?> minutes.</span></div><?php endif; ?>
<section class="mx-k c2">
<?php foreach ($tiles as [$icon, $t, $v, $note, $cls]): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($icon) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></div><b><?= h($v) ?></b><?php if ($note !== ''): ?><em class="<?= h($cls) ?>"><?= h($note) ?></em><?php endif; ?></div>
<?php endforeach; ?>
</section>
<div class="mx-ban <?= $pending ? 'warn' : 'info' ?>"><i class="ic ic-sm i-database" aria-hidden="true"></i><span>Database <?= h($d['db']) ?> · <?= count($files) ?> migration file<?= count($files) === 1 ? '' : 's' ?> · <?= $pending ? $pending . ' pending' : 'nothing pending' ?></span></div>
<?php if (!$d['privateOk']): ?>
<section class="mx-card nd-pad nd-setup"><div class="nd-ch"><b>Set up the private folder</b></div>
<p class="nd-cs">Backups taken before a run and uploaded migrations are kept outside the website, so they can never be downloaded. None could be used yet.</p>
<form method="post"><?= $csrf ?><input type="hidden" name="op" value="private_create"><button class="mx-btn" type="submit" style="width:100%;border:0;cursor:pointer;font-family:inherit"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Create it now</button></form>
<?php if ($d['privateReport']): ?><ul class="nd-tried"><?php foreach ($d['privateReport'] as $r): ?><li><span class="mono"><?= h($r['path']) ?></span><small><?= h($r['problem']) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
<details class="nd-how"><summary>Create it by hand (Cloudways)<i class="ic ic-sm i-down" aria-hidden="true"></i></summary><ol><li>Open Application › Access details and connect with SFTP or SSH.</li><li>Next to public_html open private_html and create swiftlane_private.</li><li>Or by SSH, inside public_html: mkdir -p ../private_html/swiftlane_private &amp;&amp; chmod 700 ../private_html/swiftlane_private</li><li>Press Create it now again. Another place: define('CDP_PRIVATE_DIR', '/full/path') in the config.</li></ol></details>
</section>
<?php else: ?>
<p class="mx-note"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Backups and uploads are kept outside the website in <span class="mono"><?= h($d['privateDir']) ?></span>.</p>
<?php endif; ?>
<?= sl_mxSec('Run pending migrations') ?>
<section class="mx-card nd-pad nd-col">
<p class="mx-note">Oldest first, stops at the first error. One backup is taken before the first file.</p>
<form method="post" style="display:contents" onsubmit="return confirm('Run <?= (int) $pending ?> pending migration(s) on <?= h($d['db']) ?>?')"><?= $csrf ?><input type="hidden" name="op" value="run_all">
<label class="nd-chk<?= $d['privateOk'] ? '' : ' off' ?>"><input type="checkbox" name="backup" value="1" checked<?= $d['privateOk'] ? '' : ' disabled' ?>><span>Back up the database first<?php if (!$d['privateOk']): ?><small>Needs the private folder</small><?php endif; ?></span></label>
<?php if (!$unlocked): ?><label class="mx-f"><small>Your password</small><input class="mx-in" type="password" name="password" required placeholder="••••••••" autocomplete="current-password"></label><?php else: ?><p class="mx-note">Unlocked until <?= h(date('H:i', $unlocked)) ?>. No password needed.</p><?php endif; ?>
<button class="mx-btn<?= $pending && $canRun ? '' : ' sec' ?>" type="submit" style="width:100%;cursor:pointer;font-family:inherit"<?= $pending && $canRun ? '' : ' disabled aria-disabled="true"' ?>><i class="ic ic-sm i-rocket" aria-hidden="true"></i>Run <?= (int) $pending ?> pending</button>
</form>
<?php if ($unlocked): ?><form method="post"><?= $csrf ?><input type="hidden" name="op" value="lock"><button class="mx-btn sec" type="submit" style="width:100%"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Lock now</button></form><?php endif; ?>
</section>
<div class="mx-seg" role="tablist" aria-label="Show">
<?php foreach (['all' => 'All', 'pending' => 'Pending ' . $pending, 'attention' => 'Attention ' . $attention, 'applied' => 'Applied'] as $k => $l): ?><button type="button" role="tab" aria-selected="<?= $k === 'all' ? 'true' : 'false' ?>" class="<?= $k === 'all' ? 'on' : '' ?>" data-dmg-f="<?= $k ?>"><?= h($l) ?></button><?php endforeach; ?>
</div>
<section class="mx-card mx-list" id="dmg-list">
<?php foreach (array_reverse($files, true) as $f): [$sl, $sc] = $st[$f['status']]; $rec = $f['rec']; $grp = $f['status'] === 'pending' ? 'pending attention' : (in_array($f['status'], ['failed', 'changed', 'looks_applied'], true) ? 'attention' : 'applied');
    $src = $f['source'] === 'repo' ? 'Repository' : 'Uploaded';
    $sub = !empty($rec['applied_at']) ? 'Applied ' . date('j M Y', strtotime($rec['applied_at'])) . ' · ' . trim((string) ($rec['who'] ?? '')) . ((int) ($rec['duration_ms'] ?? 0) ? ' · ' . number_format(((int) $rec['duration_ms']) / 1000, 1) . ' s' : '') . ' · ' . $src
        : ($f['status'] === 'changed' ? 'Changed since run · ' . $src : (int) $f['statements'] . ' statements · ' . sl_dbBytes($f['bytes']) . ' · ' . $src);
    $verb = $f['status'] === 'failed' ? 'Retry' : (in_array($f['status'], ['applied', 'changed'], true) ? 'Re-run' : 'Run'); ?>
<details class="nd-run" data-dmg-row="<?= $grp ?>">
<summary><div class="nd-mig"><span class="mx-rm"><b class="mono"><?= h($f['name']) ?></b><small><?= h(trim($sub, ' ·')) ?></small><?php if (!empty($rec['error']) && $f['status'] === 'failed'): ?><small style="color:var(--red-ink)"><?= h(mb_strimwidth($rec['error'], 0, 160, '…')) ?></small><?php endif; ?><?php if (($rec['status'] ?? '') === 'marked'): ?><small>marked: <?= h($rec['note'] ?? '') ?></small><?php endif; ?></span><span class="nd-cr"><span class="sl-pill <?= $sc ?>"><?= h($sl) ?></span><span class="nd-sb<?= in_array($f['status'], ['pending', 'failed'], true) ? ' pri' : '' ?>"><?= $f['status'] === 'looks_applied' ? 'Mark applied' : $verb ?></span></span></div></summary>
<div class="nd-pop">
<?php if ($f['status'] !== 'looks_applied'): ?>
<form method="post" style="display:contents" onsubmit="return confirm('Run <?= h($f['name']) ?> on <?= h($d['db']) ?>?')"><?= $csrf ?><input type="hidden" name="op" value="run"><input type="hidden" name="name" value="<?= h($f['name']) ?>">
<label class="nd-chk<?= $d['privateOk'] ? '' : ' off' ?>"><input type="checkbox" name="backup" value="1" checked<?= $d['privateOk'] ? '' : ' disabled' ?>><span>Back up first</span></label>
<?php if (!$unlocked): ?><input class="mx-in" type="password" name="password" required placeholder="Your password" autocomplete="current-password" aria-label="Your password"><?php endif; ?>
<button class="mx-btn" type="submit" style="width:100%;border:0;cursor:pointer;font-family:inherit"<?= $canRun ? '' : ' disabled' ?>><?= h($verb) ?> now</button></form>
<?php endif; ?>
<?php if ($f['status'] !== 'applied'): ?>
<form method="post" style="display:contents"><?= $csrf ?><input type="hidden" name="op" value="mark"><input type="hidden" name="name" value="<?= h($f['name']) ?>">
<input class="mx-in" name="reason" required maxlength="255" placeholder="Why, e.g. installed by the module" aria-label="Reason">
<button class="mx-btn sec" type="submit" style="width:100%;cursor:pointer;font-family:inherit">Record as applied</button></form>
<?php endif; ?>
<?php if ($f['status'] === 'looks_applied'): ?>
<form method="post" style="display:contents" onsubmit="return confirm('Run <?= h($f['name']) ?> on <?= h($d['db']) ?>?')"><?= $csrf ?><input type="hidden" name="op" value="run"><input type="hidden" name="name" value="<?= h($f['name']) ?>">
<?php if (!$unlocked): ?><input class="mx-in" type="password" name="password" required placeholder="Your password to run it instead" autocomplete="current-password" aria-label="Your password"><?php endif; ?>
<button class="mx-btn sec" type="submit" style="width:100%;cursor:pointer;font-family:inherit"<?= $canRun ? '' : ' disabled' ?>>Run it anyway</button></form>
<?php endif; ?>
<?php if ($f['source'] === 'upload' && !in_array($f['status'], ['applied', 'changed'], true)): ?>
<form method="post" style="display:contents" onsubmit="return confirm('Delete this uploaded migration?')"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="name" value="<?= h($f['name']) ?>"><button class="mx-btn bad" type="submit" style="width:100%;cursor:pointer;font-family:inherit">Delete upload</button></form>
<?php endif; ?>
<a class="mx-btn sec" href="<?= h(sl_url(['show' => $f['name']])) ?>#preview">View SQL</a>
</div>
</details>
<?php endforeach; ?>
<?php if (!$files): ?><?= sl_mxEmpty('database', 'No migration files', 'Nothing found in migrations/.') ?><?php endif; ?>
<div data-dmg-none hidden><?= sl_mxEmpty('database', 'Nothing in this group') ?></div>
</section>
<?php if ($d['preview'] !== null): ?>
<section class="mx-card" id="preview"><div class="nd-pad" style="padding-bottom:0"><div class="nd-ch"><b class="mono" style="font-size:13px;word-break:break-all"><?= h($d['show']) ?>.sql</b><a href="<?= h(sl_url(['show' => null])) ?>" style="font-size:12.5px;color:var(--muted)">Close</a></div><p class="nd-cs"><?= $files[$d['show']]['creates'] ? 'Creates: ' . h(implode(', ', $files[$d['show']]['creates'])) : 'No CREATE TABLE in this file' ?><?= $files[$d['show']]['missing'] ? ' · not in the database yet: ' . h(implode(', ', $files[$d['show']]['missing'])) : '' ?></p></div><pre class="nd-pre"><?= h($d['preview']) ?></pre></section>
<?php endif; ?>
<section class="mx-card mx-list">
<details class="nd-run"><summary><div class="mx-row" style="cursor:pointer"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b>Add a migration</b><small>Upload a .sql file up to 5 MB · stored outside the web root</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></div></summary>
<form method="post" enctype="multipart/form-data" class="nd-pop"><?= $csrf ?><input type="hidden" name="op" value="upload">
<input class="mx-in" type="file" name="file" accept=".sql" required aria-label="SQL file">
<?php if (!$unlocked): ?><input class="mx-in" type="password" name="password" required placeholder="Your password" autocomplete="current-password" aria-label="Your password"><?php endif; ?>
<button class="mx-btn" type="submit" style="width:100%;border:0;cursor:pointer;font-family:inherit"<?= $d['privateOk'] && $canRun ? '' : ' disabled' ?>><i class="ic ic-sm i-upload" aria-hidden="true"></i>Upload</button>
<p class="mx-note">Statements are separated by ";". Use CREATE TABLE IF NOT EXISTS and guarded inserts so a file can be re-run safely.</p></form></details>
<a class="mx-row" href="<?= h(sl_route('DevDeployments')) ?>#database"><span class="mx-li"><i class="ic i-archive" aria-hidden="true"></i></span><span class="mx-rm"><b>Database import &amp; backups</b><small>Deployments › Database</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<?= sl_mxSec('Run history') ?>
<section class="mx-card mx-list">
<?php foreach ($d['jobs'] as $j): $ok = $j->status === 'done'; ?>
<details class="nd-run"><summary><div class="mx-row" style="cursor:pointer"><span class="mx-li"><i class="ic i-<?= $j->kind === 'migration' ? ($ok ? 'check' : 'alert') : 'archive' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($j->kind === 'migration' ? ($j->file_name ?: 'Migration') : 'Backup') ?></b><small>#<?= (int) $j->id ?> · <?= h(trim(($j->who ?? '') . ' · ' . date('j M Y H:i', strtotime($j->started_at)), ' ·')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $ok ? 'delivered' : ($j->status === 'running' ? 'transit' : 'overdue') ?>"><?= h($ok ? 'Done' : ucfirst($j->status)) ?></span></span></div></summary><pre class="nd-pre"><?= h((string) $j->log ?: 'No log.') ?></pre></details>
<?php endforeach; ?>
<?php if (!$d['jobs']): ?><?= sl_mxEmpty('activity', 'Nothing has run yet') ?><?php endif; ?>
</section>
</main>
<script>(function(){var b=document.querySelectorAll('[data-dmg-f]'),none=document.querySelector('[data-dmg-none]');b.forEach(function(x){x.addEventListener('click',function(){b.forEach(function(y){var on=y===x;y.classList.toggle('on',on);y.setAttribute('aria-selected',String(on));});var f=x.getAttribute('data-dmg-f'),n=0;document.querySelectorAll('[data-dmg-row]').forEach(function(r){var hide=f!=='all'&&(' '+r.getAttribute('data-dmg-row')+' ').indexOf(' '+f+' ')<0;r.hidden=hide;if(!hide)n++;});if(none)none.hidden=n>0;});});})();</script>
