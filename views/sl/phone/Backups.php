<?php
/**
 * Backups on a phone (backup.php): make one, download it, delete it. Same addresses as the web page: backup.php?do=backup&create=1,
 * download.php?file=, ajax/tools/backup/backup_delete_ajax.php. Only .sql files are listed: the folder also holds its own
 * index.html, which is not a backup. The import into a test system shows only where the server allows it.
 */
require __DIR__ . '/_r4.php';
$files = array_values(array_filter($d['files'], fn($f) => preg_match('/^[A-Za-z0-9._-]+\.sql(\.gz)?$/', $f['name'])));
$new = $files[0] ?? null;
$old = $new ? (time() - $new['time']) / 86400 : null;
$plan = $d['migrationPlan'];
?>
<?= sl_phoneTop('Backups', '', ['back' => r4_back($user)], sl_phSetMore()) ?>
<main class="mx-body ndp">
<?php if ($d['ok']): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Backup made. Download it and keep a copy somewhere safe.</span></div><?php endif; ?>
<?php if ($d['demo']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Backups are switched off in the demo version.</span></div><?php endif; ?>
<section class="mx-k c2"><?= sl_mxKpi('clock', 'Last backup', $new ? sl_ago($new['time']) : 'None', $new ? sl_date($new['time'], 'M j, Y H:i') : 'make the first one', $old !== null && $old > 7 ? 'warn' : '') ?><?= sl_mxKpi('database', 'Kept here', sl_num(count($files)), $files ? sl_fileSize((int) array_sum(array_column($files, 'size'))) . ' in all' : 'no files') ?></section>
<?php if (!$d['demo']): ?><div class="mx-btns"><button type="button" class="mx-btn" data-r4-ask="It copies every customer, parcel and payment into one file on the server. On a large system this takes a few minutes. Keep this screen open." data-r4-title="Make a backup now?" data-r4-yes="Make a backup" data-r4-busy="Making the backup" data-r4-soft data-r4-go="backup.php?do=backup&amp;create=1"><i class="ic ic-sm i-database" aria-hidden="true"></i>Make a backup</button></div><?php endif; ?>
<?php if ($files): ?>
<?= sl_mxSec('Files') ?>
<section class="mx-card mx-list r4-wrap ph-wrap"><?php foreach ($files as $i => $f): $when = sl_date($f['time'], 'M j, Y H:i'); $size = sl_fileSize((int) $f['size']); ?>
<button type="button" class="mx-row" aria-haspopup="dialog" data-r4-acts-from="bk-<?= $i ?>" data-r4-info="<?= h(json_encode(['title' => 'Backup of ' . sl_date($f['time'], 'M j, Y'), 'rows' => [['Made', $when], ['Size', $size], ['File', $f['name']]]])) ?>"><span class="mx-li"><i class="ic i-database" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($when) ?></b><small><?= h($size) ?></small></span><?php if ($i === 0): ?><span class="mx-rr"><?= sl_pill('Latest', 'delivered') ?></span><?php endif; ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<template id="bk-<?= $i ?>"><a class="mx-btn" href="download.php?file=<?= h(rawurlencode($f['name'])) ?>" download><i class="ic ic-sm i-download" aria-hidden="true"></i>Download</a><?php if (!$d['demo']): ?><button type="button" class="mx-btn bad" data-r4-title="Delete this backup?" data-r4-ask="The backup of <?= h($when) ?> is removed from the server. This cannot be undone. A copy you downloaded stays with you." data-r4-yes="Delete backup" data-r4-post="ajax/tools/backup/backup_delete_ajax.php" data-r4-ok="deleted successfully" data-p-deletebackup="<?= h($f['name']) ?>"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete</button><?php endif; ?></template>
<?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty('database', 'No backups yet', $d['demo'] ? '' : 'Make the first one with the button above.') ?><?php endif; ?>
<p class="mx-note">A backup holds personal details of your customers. Keep the file private. Your developer or host puts a backup back; that is not done from here.</p>
<?php if ($d['migrationEnabled']): ?>
<details class="mx-grp"<?= $plan || $d['migrationMessage'] !== '' ? ' open' : '' ?>><summary><span>Import a database</span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<section class="mx-card mx-form">
<?php if ($d['migrationMessage'] !== ''): ?><div class="mx-ban info" role="status"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($d['migrationMessage']) ?></span></div><?php endif; ?>
<p class="mx-note">For this test system only. The file is checked first. It adds data and works only where the tables are empty.</p>
<form method="post" enctype="multipart/form-data" class="v2-rest" data-no-discard>
<input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="migration_action" value="preview">
<label class="mx-f"><small>SQL, ZIP or SQL.GZ file, up to 128 MB</small><input class="mx-in" style="padding:11px 14px" type="file" name="database_file" accept=".sql,.zip,.gz" required></label>
<button type="submit" class="mx-btn sec">Upload and check</button>
</form>
<?php if ($plan): ?>
<p class="mx-note"><?= count($plan['tables']) ?> tables in the file have data.</p>
<?php if ($plan['issues']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><b>It cannot be imported.</b><?php foreach (array_slice($plan['issues'], 0, 25) as $x): ?><br><?= h($x) ?><?php endforeach; ?><?php if (count($plan['issues']) > 25): ?><br>and <?= count($plan['issues']) - 25 ?> more<?php endif; ?></span></div>
<?php else: ?><form method="post" class="v2-rest"><input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="migration_action" value="apply"><label class="mx-f"><small>Type IMPORT to add this data</small><input class="mx-in" name="confirm_import" autocomplete="off" autocapitalize="characters" pattern="IMPORT" title="Type IMPORT" required></label><button type="submit" class="mx-btn">Import data</button></form><?php endif; ?>
<?php endif; ?>
</section></details>
<?php endif; ?>
</main>
<?php
r4_askSheet();
if ($files) sl_phoneSheet('info', 'Backup', '<div class="v2-shb"><section class="mx-kv" style="padding:0" data-r4-kv></section><div class="mx-btns" data-r4-acts></div></div>');
