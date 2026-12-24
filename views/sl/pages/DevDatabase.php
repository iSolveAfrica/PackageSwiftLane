<?php
/** DevDatabase - Database & migrations (dev_database.php), dark developer theme. Data: dev_database.php + helpers/dev_migrations.php. */
if (!isset($d)) { $d = []; }
$dvxActive = 'database';
include CDP_ROOT . '/views/sl/pages/partials/dev_subnav.php';
$files = $d['files'];
$count = array_count_values(array_column($files, 'status'));
$pending = $count['pending'] ?? 0;
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$unlocked = (int) ($d['unlockedUntil'] ?? 0);
// Locked: each action asks for the password once, and that unlocks the page for the rest of the sign-in.
$pwField = $unlocked ? '' : '    <input class="dmg-in dmg-pw" type="password" name="password" required placeholder="Your password" autocomplete="current-password" aria-label="Your password">';
$st = ['applied' => ['Applied', 'ok'], 'pending' => ['Pending', 'warn'], 'changed' => ['Changed since run', 'warn'], 'failed' => ['Failed', 'bad'], 'looks_applied' => ['Looks applied', 'info']];
$lastRun = null; foreach ($files as $f) if (!empty($f['rec']['applied_at']) && ($lastRun === null || $f['rec']['applied_at'] > $lastRun)) $lastRun = $f['rec']['applied_at'];
?>
<div class="dvx-page dmg">
<header class="dvx-head">
  <div class="col g4"><h1 class="dvx-title">Database &amp; migrations</h1><p class="dvx-lede">Run new SQL migrations with a click. Database <span class="mono"><?= h($d['db']) ?></span> · <?= count($files) ?> migration files · <?= $pending ? '<span class="dvx-warn">' . $pending . ' pending</span>' : '<span class="dvx-ok">nothing pending</span>' ?></p></div>
  <div class="row g8 wrap"><a class="dvx-btn" href="<?= h(sl_route('DevPostal')) ?>"><i class="ic ic-sm i-database" aria-hidden="true"></i>Postal numbers from main</a><a class="dvx-btn" href="<?= h(sl_route('DevDeployments')) ?>?tab=database"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Database import &amp; backups</a><a class="dvx-btn" href="dev_database.php"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Refresh</a></div>
</header>
<?php if ($d['flash']): ?><div class="dmg-flash <?= $d['flash']['ok'] ? 'ok' : 'bad' ?>" role="status"><i class="ic i-<?= $d['flash']['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i><span><?= h($d['flash']['message']) ?></span></div><?php endif; ?>
<section class="dmg-lock<?= $unlocked ? ' on' : '' ?>" aria-label="Database tools access">
  <?php if ($unlocked): ?>
  <span class="dmg-lock-ic"><i class="ic i-check" aria-hidden="true"></i></span>
  <div class="dmg-lock-tx"><b>Unlocked for this sign-in</b><small>Run and upload migrations without your password until <?= h(date('H:i', $unlocked)) ?> or until you sign out.</small></div>
  <form method="post"><?= $csrf ?><input type="hidden" name="op" value="lock"><button class="dvx-btn" type="submit"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Lock now</button></form>
  <?php else: ?>
  <span class="dmg-lock-ic"><i class="ic i-lock" aria-hidden="true"></i></span>
  <div class="dmg-lock-tx"><b>Locked</b><small>Enter your password once. Running and uploading migrations then need no password for the rest of this sign-in (up to 8 hours).</small></div>
  <form method="post" class="dmg-form"><?= $csrf ?><input type="hidden" name="op" value="unlock">
    <input class="dmg-in dmg-pw" type="password" name="password" required placeholder="Your password" autocomplete="current-password" aria-label="Your password"<?= $d['wait'] ? ' disabled' : '' ?>>
    <button class="dvx-btn dmg-primary" type="submit"<?= $d['wait'] ? ' disabled' : '' ?>><i class="ic ic-sm i-key" aria-hidden="true"></i>Unlock</button></form>
  <?php endif; ?>
</section>
<?php if ($d['demo']): ?><div class="dmg-flash bad"><i class="ic i-alert" aria-hidden="true"></i><span>Demo mode: migrations cannot be run.</span></div><?php endif; ?>
<?php if (!$d['privateOk']): ?>
<section class="dvx-card dmg-setup">
  <div class="dvx-ch"><div><h2 class="dvx-ct">Set up the private folder</h2><p class="dvx-cs">Backups before a run and uploaded migrations are kept in a folder outside the website, so they can never be downloaded. None could be used yet.</p></div>
    <form method="post"><?= $csrf ?><input type="hidden" name="op" value="private_create"><button class="dvx-btn dmg-primary" type="submit"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Create it now</button></form></div>
  <ul class="dmg-tried"><?php foreach ($d['privateReport'] as $r): ?><li><span class="mono"><?= h($r['path']) ?></span><small><?= h($r['problem']) ?></small></li><?php endforeach; ?></ul>
  <details class="dmg-howto"><summary>Create it by hand (Cloudways)</summary>
    <ol><li>Open <b>Application › Access details</b> and connect with SFTP or SSH as the application user.</li>
    <li>Next to <span class="mono">public_html</span> open <span class="mono">private_html</span> and create a folder <span class="mono">swiftlane_private</span>.</li>
    <li>Or by SSH: <span class="mono">mkdir -p ../private_html/swiftlane_private &amp;&amp; chmod 700 ../private_html/swiftlane_private</span> (run inside public_html).</li>
    <li>Press <b>Create it now</b> again. To use another place, set <span class="mono">define('CDP_PRIVATE_DIR', '/full/path');</span> in the config.</li></ol>
  </details>
</section>
<?php else: ?><p class="dvx-cs dmg-where"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Backups and uploads are kept outside the website in <span class="mono"><?= h($d['privateDir']) ?></span>.</p><?php endif; ?>

<section class="dmg-kpis">
  <?php foreach ([['Pending', $count['pending'] ?? 0, 'warn', 'i-clock'], ['Applied', $count['applied'] ?? 0, 'ok', 'i-check'], ['Looks applied', $count['looks_applied'] ?? 0, 'info', 'i-database'], ['Changed since run', $count['changed'] ?? 0, 'warn', 'i-edit'], ['Failed', $count['failed'] ?? 0, 'bad', 'i-alert']] as [$l, $n, $c, $i]): ?>
  <div class="dmg-kpi <?= $n ? $c : '' ?>"><span><i class="ic ic-sm <?= $i ?>" aria-hidden="true"></i><?= h($l) ?></span><b><?= (int) $n ?></b></div>
  <?php endforeach; ?>
  <div class="dmg-kpi"><span><i class="ic ic-sm i-activity" aria-hidden="true"></i>Last run</span><b class="sm"><?= $lastRun ? h(sl_ago($lastRun)) : '—' ?></b></div>
</section>

<div class="dvx-grid dmg-top">
<section class="dvx-card dmg-runall">
  <div class="dvx-ch"><div><h2 class="dvx-ct">Run pending migrations</h2><p class="dvx-cs">Oldest first, stops at the first error. One backup is taken before the first file.</p></div></div>
  <form method="post" class="dmg-form" data-sl-yes="Run them" data-sl-confirm="Run <?= $pending ?> pending migration(s) on <?= h($d['db']) ?>?"><?= $csrf ?><input type="hidden" name="op" value="run_all">
    <label class="dmg-chk"><input type="checkbox" name="backup" value="1" checked<?= $d['privateOk'] ? '' : ' disabled' ?>> Back up the database first</label>
<?= $pwField ?>
    <button class="dvx-btn dmg-primary" type="submit"<?= $pending && !$d['demo'] ? '' : ' disabled' ?>><i class="ic ic-sm i-rocket" aria-hidden="true"></i>Run <?= $pending ?> pending</button>
  </form>
</section>
<section class="dvx-card">
  <div class="dvx-ch"><div><h2 class="dvx-ct">Add a migration</h2><p class="dvx-cs">Upload a .sql file (up to 5 MB). It is stored outside the web root and listed as pending.</p></div></div>
  <form method="post" enctype="multipart/form-data" class="dmg-form"><?= $csrf ?><input type="hidden" name="op" value="upload">
    <input class="dmg-in" type="file" name="file" accept=".sql" required aria-label="SQL file">
<?= $pwField ?>
    <button class="dvx-btn" type="submit"<?= $d['privateOk'] && !$d['demo'] ? '' : ' disabled' ?>><i class="ic ic-sm i-upload" aria-hidden="true"></i>Upload</button>
  </form>
  <p class="dvx-cs">Statements are separated by “;”. Use <span class="mono">CREATE TABLE IF NOT EXISTS</span> and guarded inserts so a file can be re-run safely. Uploads may not touch the developer console's own tables or the activity log.</p>
</section>
</div>

<section class="dvx-card">
  <div class="dvx-ch"><div><h2 class="dvx-ct">Migrations</h2><p class="dvx-cs">Newest first. “Looks applied” means every table the file creates exists already (modules that install themselves on first use); mark it applied, or run it: well-written files are safe to re-run.</p></div>
    <div class="dvx-seg" role="group" aria-label="Show"><?php foreach (['all' => 'All', 'pending' => 'Pending', 'attention' => 'Needs attention', 'applied' => 'Applied'] as $k => $l): ?><button type="button" class="<?= $k === 'all' ? 'on' : '' ?>" data-dmg-f="<?= $k ?>"><?= h($l) ?></button><?php endforeach; ?></div></div>
  <div class="dvx-tw"><table class="dvx-table dmg-table"><thead><tr><th>Migration</th><th>Source</th><th>Creates</th><th>Status</th><th>Applied</th><th></th></tr></thead><tbody>
  <?php foreach (array_reverse($files, true) as $f): [$sl, $sc] = $st[$f['status']]; $rec = $f['rec']; $grp = $f['status'] === 'pending' ? 'pending attention' : (in_array($f['status'], ['failed', 'changed', 'looks_applied'], true) ? 'attention' : 'applied'); ?>
    <tr data-dmg-row="<?= $grp ?>" class="<?= $f['name'] === $d['show'] ? 'on' : '' ?>">
      <td><a class="dmg-name" href="?show=<?= h(rawurlencode($f['name'])) ?>#preview"><span class="mono"><?= h($f['name']) ?></span></a><small class="dvx-mut"><?= (int) $f['statements'] ?> statements · <?= h(sl_dbBytes($f['bytes'])) ?></small></td>
      <td><span class="dmg-src <?= h($f['source']) ?>"><?= $f['source'] === 'repo' ? 'Repository' : 'Uploaded' ?></span></td>
      <td class="sm"><?php if ($f['creates']): ?><?= count($f['creates']) ?> table<?= count($f['creates']) === 1 ? '' : 's' ?><?php if ($f['missing'] && $f['status'] !== 'pending'): ?><small class="dvx-warn" style="display:block"><?= count($f['missing']) ?> missing</small><?php endif; ?><?php else: ?><span class="dvx-mut">changes only</span><?php endif; ?></td>
      <td><span class="dmg-pill <?= $sc ?>"><?= h($sl) ?></span><?php if (!empty($rec['error']) && $f['status'] === 'failed'): ?><small class="dmg-err"><?= h(mb_strimwidth($rec['error'], 0, 160, '…')) ?></small><?php endif; ?><?php if (($rec['status'] ?? '') === 'marked'): ?><small class="dvx-mut" style="display:block">marked: <?= h($rec['note'] ?? '') ?></small><?php endif; ?></td>
      <td class="sm"><?php if (!empty($rec['applied_at'])): ?><?= h(date('j M Y H:i', strtotime($rec['applied_at']))) ?><small class="dvx-mut" style="display:block"><?= h(trim(($rec['who'] ?? '') . ((int) ($rec['statements_run'] ?? 0) ? ' · ' . (int) $rec['statements_run'] . ' stmts · ' . number_format(((int) $rec['duration_ms']) / 1000, 1) . ' s' : ''))) ?></small><?php elseif ($f['legacy']): ?><span class="dvx-mut">recorded earlier</span><?php else: ?><span class="dvx-mut">—</span><?php endif; ?></td>
      <td><div class="dmg-acts">
        <details class="dmg-run"><summary class="dvx-btn sm<?= in_array($f['status'], ['pending', 'failed'], true) ? ' dmg-primary' : '' ?>"><?= $f['status'] === 'failed' ? 'Retry' : (in_array($f['status'], ['applied', 'changed'], true) ? 'Re-run' : 'Run') ?></summary>
          <form method="post" class="dmg-pop" data-sl-yes="Run it" data-sl-confirm="Run <?= h($f['name']) ?> on <?= h($d['db']) ?>?"><?= $csrf ?><input type="hidden" name="op" value="run"><input type="hidden" name="name" value="<?= h($f['name']) ?>">
            <label class="dmg-chk"><input type="checkbox" name="backup" value="1" checked<?= $d['privateOk'] ? '' : ' disabled' ?>> Back up first</label>
            <?= $pwField ?>
            <button class="dvx-btn dmg-primary" type="submit"<?= $d['demo'] ? ' disabled' : '' ?>>Run now</button></form>
        </details>
        <?php if (!in_array($f['status'], ['applied'], true)): ?>
        <details class="dmg-run"><summary class="dvx-btn sm">Mark applied</summary>
          <form method="post" class="dmg-pop"><?= $csrf ?><input type="hidden" name="op" value="mark"><input type="hidden" name="name" value="<?= h($f['name']) ?>">
            <input class="dmg-in" name="reason" required maxlength="255" placeholder="Why, e.g. installed by the module">
            <button class="dvx-btn" type="submit">Record as applied</button></form>
        </details>
        <?php endif; ?>
        <?php if ($f['source'] === 'upload' && !in_array($f['status'], ['applied', 'changed'], true)): ?><form method="post" data-sl-confirm="Delete this uploaded migration?"><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="name" value="<?= h($f['name']) ?>"><button class="dvx-btn sm" type="submit">Delete</button></form><?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$files): ?><tr><td colspan="6"><div class="dvx-empty">No migration files found in migrations/.</div></td></tr><?php endif; ?>
  </tbody></table></div>
</section>

<?php if ($d['preview'] !== null): ?>
<section class="dvx-card" id="preview">
  <div class="dvx-ch"><div><h2 class="dvx-ct mono"><?= h($d['show']) ?>.sql</h2><p class="dvx-cs"><?= $files[$d['show']]['creates'] ? 'Creates: ' . h(implode(', ', $files[$d['show']]['creates'])) : 'No CREATE TABLE in this file' ?><?= $files[$d['show']]['missing'] ? ' · not in the database yet: ' . h(implode(', ', $files[$d['show']]['missing'])) : '' ?></p></div><a class="dvx-link" href="dev_database.php">Close</a></div>
  <pre class="dvx-term dmg-sql"><?= h($d['preview']) ?></pre>
</section>
<?php endif; ?>

<section class="dvx-card">
  <div class="dvx-ch"><div><h2 class="dvx-ct">Run history</h2><p class="dvx-cs">Migration runs and backups, with their step log</p></div></div>
  <?php if (!$d['jobs']): ?><div class="dvx-empty">Nothing has run yet.</div><?php endif; ?>
  <?php foreach ($d['jobs'] as $j): ?>
  <details class="dmg-job"><summary><span class="dmg-pill <?= $j->status === 'done' ? 'ok' : ($j->status === 'running' ? 'info' : 'bad') ?>"><?= h(ucfirst($j->status)) ?></span><b><?= h($j->kind === 'migration' ? ($j->file_name ?: 'Migration') : 'Backup') ?></b><span class="dvx-mut sm">#<?= (int) $j->id ?> · <?= h(trim(($j->who ?? '') . ' · ' . date('j M Y H:i', strtotime($j->started_at)), ' ·')) ?></span></summary>
    <pre class="dvx-term dmg-log"><?= h((string) $j->log ?: 'No log.') ?></pre></details>
  <?php endforeach; ?>
</section>
</div>
<script>(function(){var b=document.querySelectorAll('[data-dmg-f]');b.forEach(function(x){x.addEventListener('click',function(){b.forEach(function(y){y.classList.toggle('on',y===x);});var f=x.dataset.dmgF;document.querySelectorAll('[data-dmg-row]').forEach(function(r){r.hidden=f!=='all'&&(' '+r.dataset.dmgRow+' ').indexOf(' '+f+' ')<0;});});});})();</script>
<?= sl_dvxSubnavEnd() ?>
