<?php
/**
 * File Sharing (file_sharing.php, share.php): public download page, client "Shared with me",
 * File Manager, Manage Sharing, Manage Download, Reports, Settings. Logic: helpers/file_sharing.php.
 */
if (!isset($d)) { $d = []; }
$view = $d['view'] ?? 'manager';
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$fsDt = fn($v) => $v ? sl_date($v, 'j M Y, H:i') : '';
?>
<?php if ($view === 'public'): $s = $d['share'] ?? []; $st = $d['state']; ?>
<main class="fs-public">
  <div class="sl-card fs-pcard">
    <div class="fs-pbrand"><?= sl_brandLogo('color', 30) ?></div>
    <?php if ($st === 'missing'): ?>
      <div class="fs-picon bad" aria-hidden="true">?</div><h1 class="fs-ptitle">Link not found</h1>
      <p class="mut">This link does not exist. Check that you copied all of it.</p>
    <?php else: ?>
      <div class="fs-picon" aria-hidden="true"><i class="ic i-file"></i></div>
      <h1 class="fs-ptitle"><?= h($s['name'] ?? 'Shared file') ?></h1>
      <p class="mut sm fs-pmeta">
        <?php if (!empty($s['sharer'])): ?>Shared by <?= h($s['sharer']) ?> · <?= h($s['site']) ?><?php else: ?><?= h($s['site'] ?? '') ?><?php endif; ?>
        <?php if (!empty($s['size'])): ?> · <?= h(fs_size($s['size'])) ?><?php endif; ?>
        <?php if (!empty($s['version'])): ?> · version <?= (int) $s['version'] ?><?php endif; ?>
      </p>
      <?php if ($st === 'ready'): ?>
        <a class="sl-btn fs-pbtn" href="share.php?h=<?= h($d['hash']) ?>&amp;dl=1" rel="nofollow"><i class="ic ic-sm i-download" aria-hidden="true"></i>Download</a>
        <p class="mut sm"><?= !empty($s['expires_at']) ? 'Available until ' . h(sl_date($s['expires_at'], 'j M Y, H:i')) . '.' : '' ?>
          <?= ($s['left'] ?? null) !== null ? ' ' . (int) $s['left'] . ' download' . ((int) $s['left'] === 1 ? '' : 's') . ' left.' : '' ?></p>
      <?php elseif ($st === 'password'): ?>
        <form method="post" class="fs-pform" action="share.php?h=<?= h($d['hash']) ?>">
          <?= $csrf ?>
          <label class="sl-field"><span class="sl-lab">This file is protected. Enter the password.</span><input class="sl-in" type="password" name="password" required autocomplete="off" autofocus></label>
          <?php if ($d['error']): ?><div class="sl-banner warn" role="alert"><?= h($d['error']) ?></div><?php endif; ?>
          <button class="sl-btn" type="submit"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Unlock</button>
        </form>
      <?php elseif ($st === 'login'): ?>
        <p>This file was shared with a specific account. Sign in to download it.</p>
        <a class="sl-btn fs-pbtn" href="<?= h($d['login']) ?>">Sign in</a>
      <?php else: $msg = ['denied_expired' => ['Link expired', 'This link has expired. Ask the sender for a new one.'],
          'denied_revoked' => ['Link no longer available', 'The sender has withdrawn this link or the file was removed.'],
          'denied_limit' => ['Download limit reached', 'This link has been used as many times as allowed. Ask the sender for a new one.'],
          'denied_access' => ['Not shared with this account', 'This file was shared with someone else. Sign in with the account it was sent to.']][$st] ?? ['Not available', 'This link cannot be used.']; ?>
        <div class="sl-banner warn" role="alert"><b><?= h($msg[0]) ?>.</b> <?= h($msg[1]) ?></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php else: ?>
<div class="fs-page">
<?php if ($d['flash'] ?? ''): ?><div class="fr-ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= h($d['flash']) ?></div><?php endif; ?>
<?php if ($d['error'] ?? ''): ?><div class="sl-banner warn" role="alert"><?= h($d['error']) ?></div><?php endif; ?>

<?php if ($view === 'mine'): ?>
<div class="sl-head"><div><h1 class="sl-title">Shared files</h1><p class="sl-lede">Files our team has shared with you. Each link follows the rules the sender set (expiry, number of downloads, password).</p></div></div>
<section class="sl-card flush">
  <?php if (!$d['rows']): ?><div class="sl-empty">Nothing has been shared with you yet.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">File</th><th scope="col">Shared by</th><th scope="col">Shared</th><th scope="col">Available until</th><th scope="col" class="num">Downloads</th><th scope="col">Status</th><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): ?>
    <tr>
      <td data-l="File"><b><?= h($r['file_name']) ?></b><?php if ($r['size']): ?><span class="sub mut sm"><?= h(fs_size($r['size'])) ?></span><?php endif; ?></td>
      <td data-l="Shared by"><?= h($r['sharer']) ?></td>
      <td data-l="Shared" class="nw"><?= h(sl_date($r['created_at'], 'j M Y')) ?></td>
      <td data-l="Available until" class="nw"><?= $r['expires_at'] ? h($fsDt($r['expires_at'])) : '<span class="mut">No expiry</span>' ?></td>
      <td data-l="Downloads" class="num"><?= (int) $r['downloads'] ?><?= $r['download_limit'] !== null ? ' / ' . (int) $r['download_limit'] : '' ?></td>
      <td data-l="Status"><?= fs_statusPill($r['eff']) ?></td>
      <td class="tr"><?php if ($r['eff'] === 'active' && $d['canDownload']): ?><a class="sl-btn sm" href="share.php?h=<?= h($r['hash']) ?><?= $r['has_pw'] ? '' : '&amp;dl=1' ?>"><i class="ic ic-sm i-<?= $r['has_pw'] ? 'lock' : 'download' ?>" aria-hidden="true"></i>Download</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>

<?php else: /* staff */ ?>
<?php $tabs = ['manager' => 'File Manager', 'sharing' => 'Manage Sharing', 'downloads' => 'Manage Download', 'reports' => 'Reports', 'settings' => 'Settings']; ?>
<nav class="sl-tabs fs-tabs" aria-label="File Sharing"><?php foreach ($d['views'] as $k): ?><a class="<?= $k === $view ? 'on' : '' ?>" href="file_sharing.php?view=<?= h($k) ?>"<?= $k === $view ? ' aria-current="page"' : '' ?>><?= h($tabs[$k]) ?></a><?php endforeach; ?></nav>

<?php if ($view === 'manager'): $sh = $d['shared'] ?? null; ?>
<div class="sl-head"><div><h1 class="sl-title">File Manager</h1>
  <nav class="fs-crumbs" aria-label="Folder"><a href="file_sharing.php?view=manager">All files</a><?php foreach ($d['chain'] as $cf): ?><span aria-hidden="true">›</span><a href="file_sharing.php?view=manager&amp;folder=<?= (int) $cf['id'] ?>"><?= h($cf['name']) ?></a><?php endforeach; ?></nav></div>
  <?php if ($d['canUpload']): ?><div class="row g8 wrap">
    <details class="fs-new"><summary class="sl-btn"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New</summary>
      <div class="fs-menu" role="menu">
        <button type="button" role="menuitem" data-fs-open="fs-dlg-folder"><span class="fs-mi"><i class="ic ic-sm i-folder" aria-hidden="true"></i></span><span><b>Folder</b><small>Create an empty folder here</small></span></button>
        <button type="button" role="menuitem" data-fs-pick="files"><span class="fs-mi"><i class="ic ic-sm i-file" aria-hidden="true"></i></span><span><b>Upload files</b><small>One or many files</small></span></button>
        <button type="button" role="menuitem" data-fs-pick="folder"><span class="fs-mi"><i class="ic ic-sm i-upload" aria-hidden="true"></i></span><span><b>Upload folder</b><small>A whole folder, with its sub-folders</small></span></button>
      </div></details></div><?php endif; ?>
</div>

<?php if ($sh): ?>
<section class="sl-card fs-linkcard" aria-label="Share link">
  <div class="fs-linkrow"><input class="sl-in mono" id="fs-link" readonly value="<?= h($sh['url']) ?>" aria-label="Share link"><button class="sl-btn" type="button" data-fs-copy="#fs-link"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy link</button></div>
  <p class="mut sm"><?= h($sh['file_name']) ?> · <?= h(FS_TYPES[$sh['type']] ?? $sh['type']) ?><?= $sh['expires_at'] ? ' · expires ' . h($fsDt($sh['expires_at'])) : ' · no expiry' ?><?= $sh['download_limit'] !== null ? ' · ' . (int) $sh['download_limit'] . ' download(s)' : '' ?><?= $sh['password_hash'] ? ' · password protected (share the password separately)' : '' ?></p>
  <form method="post" class="fs-inline"><?= $csrf ?><input type="hidden" name="op" value="share_email"><input type="hidden" name="id" value="<?= (int) $sh['id'] ?>"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
    <input class="sl-in" type="email" name="email" placeholder="E-mail the link to…" value="<?= $sh['type'] === 'email' ? h($sh['recipient']) : '' ?>" aria-label="E-mail address"><button class="sl-btn ghost" type="submit">Send by e-mail</button></form>
</section>
<?php endif; ?>

<?php if ($d['canUpload']): ?>
<form class="fs-drop" method="post" enctype="multipart/form-data" data-fs-drop>
  <?= $csrf ?><input type="hidden" name="op" value="upload"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
  <input type="file" name="files[]" multiple data-fs-files aria-label="Choose files to upload">
  <input type="file" multiple webkitdirectory directory hidden data-fs-dir aria-label="Choose a folder to upload">
  <span class="fs-drop-ic" aria-hidden="true"><i class="ic i-upload"></i></span>
  <span data-fs-drop-t><b>Drop files or folders here</b> or click to choose<br><span class="mut sm">Into <?= h($d['folder']['name'] ?? 'All files') ?> · up to <?= h(fs_size($d['maxBytes'])) ?> each · a file with the same name becomes a new version</span></span>
</form>
<div class="fs-overlay" data-fs-overlay hidden><div><span class="fs-drop-ic"><i class="ic i-upload" aria-hidden="true"></i></span><b>Drop to upload</b><span>into <?= h($d['folder']['name'] ?? 'All files') ?></span></div></div>
<div class="fs-progress sl-card" data-fs-progress hidden role="status" aria-live="polite"><div class="row between g8"><b data-fs-pt>Uploading…</b><button type="button" class="sl-ib" data-fs-pclose aria-label="Close" hidden><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div><div class="fs-bar"><i data-fs-pbar></i></div><small class="mut" data-fs-ps></small></div>
<?php endif; ?>

<section class="sl-card flush fs-list">
  <?php if (!$d['folders'] && !$d['files']): ?><div class="sl-empty">This folder is empty.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Name</th><th scope="col">Size</th><th scope="col">Version</th><th scope="col">Owner</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($d['folders'] as $fo): ?>
    <tr class="fs-folder">
      <td data-l="Name"><a class="fs-name" href="file_sharing.php?view=manager&amp;folder=<?= (int) $fo['id'] ?>"><i class="ic ic-sm i-folder" aria-hidden="true"></i><?= h($fo['name']) ?></a><?= (int) $fo['is_public'] ? ' ' . sl_pill('Public', 'onway') : '' ?></td>
      <td data-l="Size" class="mut"><?= (int) $fo['n_files'] ?> file<?= (int) $fo['n_files'] === 1 ? '' : 's' ?></td><td></td><td></td>
      <td data-l="Updated" class="nw mut"><?= h(sl_date($fo['updated_at'] ?: $fo['created_at'], 'j M Y')) ?></td>
      <td class="tr nw"><?php if (!(int) $fo['is_public'] && ($d['ctx']['full'] || (int) $fo['owner_id'] === $d['ctx']['uid'])): ?>
        <button class="sl-btn ghost sm" type="button" data-fs-rename='<?= h(json_encode(['op' => 'folder_rename', 'id' => (int) $fo['id'], 'name' => $fo['name']])) ?>'>Rename</button>
        <form method="post" class="fs-inline" onsubmit="return confirm('Delete this folder? It must be empty.')"><?= $csrf ?><input type="hidden" name="op" value="folder_delete"><input type="hidden" name="id" value="<?= (int) $fo['id'] ?>"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>"><button class="sl-btn ghost sm" type="submit">Delete</button></form>
      <?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php foreach ($d['files'] as $f): $open = $d['open'] === (int) $f['id']; ?>
    <tr>
      <td data-l="Name"><span class="fs-name"><i class="ic ic-sm i-file" aria-hidden="true"></i><?= h($f['name']) ?></span><?= (int) $f['n_shares'] ? ' ' . sl_pill((int) $f['n_shares'] . ' link' . ((int) $f['n_shares'] === 1 ? '' : 's'), 'transit') : '' ?></td>
      <td data-l="Size" class="nw"><?= h(fs_size($f['size'])) ?></td>
      <td data-l="Version"><button class="fs-vbtn" type="button" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="fs-v<?= (int) $f['id'] ?>" data-fs-toggle="fs-v<?= (int) $f['id'] ?>">v<?= (int) $f['version_no'] ?> · history</button></td>
      <td data-l="Owner"><?= h($f['owner_name']) ?></td>
      <td data-l="Updated" class="nw"><?= h(sl_date($f['uploaded_at'], 'j M Y, H:i')) ?></td>
      <td class="tr nw">
        <?php if ($d['canDownload'] && $f['vid']): ?><a class="sl-btn ghost sm" href="file_sharing.php?get=<?= (int) $f['vid'] ?>" title="Download"><i class="ic ic-sm i-download" aria-hidden="true"></i><span class="sr-only">Download</span></a><?php endif; ?>
        <?php if ($f['can_share']): ?><button class="sl-btn sm" type="button" data-fs-share='<?= h(json_encode(['id' => (int) $f['id'], 'name' => $f['name'], 'versions' => array_map(fn($v) => ['id' => (int) $v['id'], 'no' => (int) $v['version_no'], 'at' => sl_date($v['uploaded_at'], 'j M Y')], $f['versions'])])) ?>'><i class="ic ic-sm i-link" aria-hidden="true"></i>Share</button><?php endif; ?>
        <?php if ($f['can_change']): ?><button class="sl-btn ghost sm" type="button" data-fs-version='<?= h(json_encode(['id' => (int) $f['id'], 'name' => $f['name']])) ?>'><i class="ic ic-sm i-upload" aria-hidden="true"></i><span class="sr-only">New version</span></button>
          <button class="sl-btn ghost sm" type="button" data-fs-rename='<?= h(json_encode(['op' => 'file_rename', 'id' => (int) $f['id'], 'name' => $f['name']])) ?>'><i class="ic ic-sm i-edit" aria-hidden="true"></i><span class="sr-only">Rename</span></button><?php endif; ?>
        <?php if ($f['can_delete']): ?><form method="post" class="fs-inline" onsubmit="return confirm('Delete this file? Every link to it stops working now.')"><?= $csrf ?><input type="hidden" name="op" value="file_delete"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>"><button class="sl-btn ghost sm" type="submit" title="Delete"><i class="ic ic-sm i-trash" aria-hidden="true"></i><span class="sr-only">Delete</span></button></form><?php endif; ?>
      </td>
    </tr>
    <tr class="fs-vrow" id="fs-v<?= (int) $f['id'] ?>"<?= $open ? '' : ' hidden' ?>><td colspan="6">
      <ol class="fs-versions">
      <?php foreach ($f['versions'] as $v): ?>
        <li><b>v<?= (int) $v['version_no'] ?></b><span><?= h(fs_size($v['size'])) ?> · <?= h($v['mime']) ?></span><span class="mut"><?= h($fsDt($v['uploaded_at'])) ?> · <?= h($v['uploader']) ?></span>
          <code class="mut sm" title="SHA-256"><?= h(substr($v['sha256'], 0, 12)) ?>…</code>
          <?php if ($d['canDownload'] && !(int) $v['purged']): ?><a class="sm" href="file_sharing.php?get=<?= (int) $v['id'] ?>">Download</a><?php endif; ?></li>
      <?php endforeach; ?>
      </ol></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>

<dialog class="fs-dlg" id="fs-dlg-folder"><form method="post" class="sl-card fs-dform"><?= $csrf ?><input type="hidden" name="op" value="folder_new"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
  <h2 class="sl-ct">New folder</h2><label class="sl-field"><span class="sl-lab">Name</span><input class="sl-in" name="name" maxlength="180" required></label>
  <div class="row g8"><button class="sl-btn" type="submit">Create</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>

<dialog class="fs-dlg" id="fs-dlg-rename"><form method="post" class="sl-card fs-dform"><?= $csrf ?><input type="hidden" name="op"><input type="hidden" name="id"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
  <h2 class="sl-ct">Rename</h2><label class="sl-field"><span class="sl-lab">New name</span><input class="sl-in" name="name" maxlength="180" required></label>
  <div class="row g8"><button class="sl-btn" type="submit">Save</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>

<dialog class="fs-dlg" id="fs-dlg-version"><form method="post" class="sl-card fs-dform" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="op" value="version"><input type="hidden" name="id"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
  <h2 class="sl-ct">Upload a new version</h2><p class="mut sm" data-fs-name></p>
  <label class="sl-field"><span class="sl-lab">File (up to <?= h(fs_size($d['maxBytes'])) ?>)</span><input class="sl-in" type="file" name="file" required></label>
  <p class="mut sm">Earlier versions are kept. Links pinned to a version keep serving that version.</p>
  <div class="row g8"><button class="sl-btn" type="submit">Upload</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>

<?php if (isset($d['staff'])): ?>
<dialog class="fs-dlg" id="fs-dlg-share"><form method="post" class="sl-card fs-dform" data-fs-shareform><?= $csrf ?><input type="hidden" name="op" value="share_create"><input type="hidden" name="id"><input type="hidden" name="folder" value="<?= (int) ($d['folder']['id'] ?? 0) ?>">
  <h2 class="sl-ct">Share file</h2><p class="mut sm" data-fs-name></p>
  <fieldset class="fs-types"><legend class="sl-lab">Share with</legend>
    <?php foreach (FS_TYPES as $k => $l): ?><label><input type="radio" name="type" value="<?= h($k) ?>" <?= $k === 'public' ? 'checked' : '' ?>> <?= h($l) ?></label><?php endforeach; ?></fieldset>
  <label class="sl-field" data-fs-for="email"><span class="sl-lab">E-mail address</span><input class="sl-in" type="email" name="recipient_email" maxlength="190"></label>
  <label class="sl-field" data-fs-for="customer"><span class="sl-lab">Customer</span><select class="sl-in" name="recipient_customer"><option value="">Choose a customer</option><?php foreach ($d['customers'] as $u): ?><option value="<?= $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field" data-fs-for="staff"><span class="sl-lab">Staff member</span><select class="sl-in" name="recipient_staff"><option value="">Choose a person</option><?php foreach ($d['staff'] as $u): ?><option value="<?= $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
  <div class="fs-grid">
    <label class="sl-field"><span class="sl-lab">Version</span><select class="sl-in" name="version_id" data-fs-versions><option value="">Always the latest</option></select></label>
    <label class="sl-field"><span class="sl-lab">Expires on</span><input class="sl-in" type="date" name="expires_at" min="<?= h(date('Y-m-d')) ?>"></label>
    <label class="sl-field"><span class="sl-lab">Download limit</span><input class="sl-in" type="number" name="download_limit" min="1" step="1" placeholder="Unlimited"></label>
    <label class="sl-field"><span class="sl-lab">Password (optional)</span><input class="sl-in" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password"></label>
  </div>
  <label class="fs-check"><input type="checkbox" name="send_email" value="1"> E-mail the link to the recipient (never the password)</label>
  <div class="row g8"><button class="sl-btn" type="submit"><i class="ic ic-sm i-link" aria-hidden="true"></i>Create link</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>
<?php endif; ?>

<?php elseif ($view === 'sharing' || $view === 'downloads' || $view === 'reports'): $f = $d['f']; $isS = $view === 'sharing'; $isR = $view === 'reports'; ?>
<div class="sl-head"><div><h1 class="sl-title"><?= $isS ? 'Manage Sharing' : ($isR ? 'Reports' : 'Manage Download') ?></h1>
  <p class="sl-lede"><?= $isS ? 'Every share link, its rules and its status. Revoking stops a link at once.' : ($isR ? 'Downloads and shares over a period. Totals count exactly the rows in the table below.' : 'Every download attempt through a share link, including refused ones.') ?></p></div>
  <a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv', 'done' => null])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a></div>
<form class="sl-card fs-filters" method="get"><input type="hidden" name="view" value="<?= h($view) ?>">
  <?php if ($d['staffList']): ?><label class="sl-field"><span class="sl-lab">Staff</span><select class="sl-in" name="staff"><option value="">Everyone</option><?php foreach ($d['staffList'] as $u): ?><option value="<?= $u['id'] ?>" <?= $f['staff'] === $u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
  <label class="sl-field"><span class="sl-lab">Type</span><select class="sl-in" name="type"><option value="">All</option><?php foreach (FS_TYPES as $k => $l): ?><option value="<?= h($k) ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
  <?php if ($isS): ?>
  <label class="sl-field"><span class="sl-lab">Status</span><select class="sl-in" name="status"><option value="">All</option><?php foreach (['active' => 'Active', 'expired' => 'Expired', 'used' => 'Limit reached', 'revoked' => 'Revoked'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <label class="sl-field"><span class="sl-lab">Password</span><select class="sl-in" name="pw"><option value="">Any</option><option value="yes" <?= $f['pw'] === 'yes' ? 'selected' : '' ?>>Yes</option><option value="no" <?= $f['pw'] === 'no' ? 'selected' : '' ?>>No</option></select></label>
  <?php elseif (!$isR): ?>
  <label class="sl-field"><span class="sl-lab">Hash</span><input class="sl-in mono" name="hash" value="<?= h($f['hash']) ?>" placeholder="Starts with…" maxlength="40"></label>
  <label class="sl-field"><span class="sl-lab">Outcome</span><select class="sl-in" name="outcome"><option value="">All</option><?php foreach (FS_OUTCOMES as $k => $l): ?><option value="<?= $k ?>" <?= $f['outcome'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
  <?php endif; ?>
  <label class="sl-field"><span class="sl-lab">From</span><input class="sl-in" type="date" name="from" value="<?= h($f['from']) ?>"></label>
  <label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" type="date" name="to" value="<?= h($f['to']) ?>"></label>
  <button class="sl-btn ghost" type="submit">Apply</button><a class="sl-btn ghost" href="file_sharing.php?view=<?= h($view) ?>">Clear</a>
</form>

<?php if ($isR): $rp = $d['report']; $t = $rp['totals']; ?>
<div class="fs-kpis">
  <div class="sl-card fs-kpi"><span class="mut sm">Download attempts</span><b><?= sl_num($t['attempts']) ?></b></div>
  <div class="sl-card fs-kpi"><span class="mut sm">Successful downloads</span><b><?= sl_num($t['ok']) ?></b></div>
  <div class="sl-card fs-kpi"><span class="mut sm">Refused attempts</span><b><?= sl_num($t['denied']) ?></b></div>
  <div class="sl-card fs-kpi"><span class="mut sm">Shares created</span><b><?= sl_num($t['shares']) ?></b></div>
</div>
<div class="fs-charts">
  <section class="sl-card fs-chart fs-wide"><h2 class="sl-ct">Downloads per day</h2>
  <?php $days = $rp['days']; $n = count($days); $mx = max(1, max($days ?: [0])); $W = 640; $H = 180; $pl = 30; $pb = 22;
    $pts = []; $i = 0; foreach ($days as $k => $v) { $x = $pl + ($n > 1 ? $i * ($W - $pl - 8) / ($n - 1) : ($W - $pl) / 2); $y = 8 + ($H - $pb - 8) * (1 - $v / $mx); $pts[] = [round($x, 1), round($y, 1), $k, $v]; $i++; } ?>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="fs-svg" role="img" aria-label="Successful downloads per day, highest <?= $mx ?>">
      <?php foreach ([0, .5, 1] as $g): $gy = 8 + ($H - $pb - 8) * (1 - $g); ?><line x1="<?= $pl ?>" x2="<?= $W - 4 ?>" y1="<?= $gy ?>" y2="<?= $gy ?>" class="fs-grid-l"/><text x="<?= $pl - 6 ?>" y="<?= $gy + 4 ?>" class="fs-ax" text-anchor="end"><?= round($mx * $g) ?></text><?php endforeach; ?>
      <?php if ($pts): ?><polyline class="fs-line" points="<?= h(implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pts))) ?>"/>
      <?php foreach ($pts as $j => $p): ?><circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="<?= $n > 60 ? 1.5 : 3 ?>" class="fs-dot"><title><?= h(sl_date($p[2], 'j M Y')) ?>: <?= (int) $p[3] ?></title></circle>
        <?php if ($j === 0 || $j === $n - 1 || ($n > 2 && $j === intdiv($n, 2))): ?><text x="<?= $p[0] ?>" y="<?= $H - 4 ?>" class="fs-ax" text-anchor="<?= $j === 0 ? 'start' : ($j === $n - 1 ? 'end' : 'middle') ?>"><?= h(sl_date($p[2], 'j M')) ?></text><?php endif; ?>
      <?php endforeach; endif; ?>
    </svg>
  </section>
  <section class="sl-card fs-chart"><h2 class="sl-ct">Shares by type</h2>
  <?php $tot = array_sum($rp['types']); $cols = ['public' => 'var(--fs-c1)', 'email' => 'var(--fs-c2)', 'customer' => 'var(--fs-c3)', 'staff' => 'var(--fs-c4)']; $acc = 0; $R = 54; $C = 2 * M_PI * $R; ?>
    <div class="fs-donut-w"><svg viewBox="0 0 140 140" class="fs-donut" role="img" aria-label="Shares by type">
      <circle cx="70" cy="70" r="<?= $R ?>" class="fs-ring"/>
      <?php if ($tot) foreach ($rp['types'] as $k => $v): if (!$v) continue; $len = $C * $v / $tot; ?>
        <circle cx="70" cy="70" r="<?= $R ?>" fill="none" stroke="<?= $cols[$k] ?? 'var(--muted)' ?>" stroke-width="18" stroke-dasharray="<?= round($len, 2) ?> <?= round($C - $len, 2) ?>" stroke-dashoffset="<?= round(-$acc, 2) ?>" transform="rotate(-90 70 70)"><title><?= h(FS_TYPES[$k]) ?>: <?= (int) $v ?></title></circle>
      <?php $acc += $len; endforeach; ?>
      <text x="70" y="76" text-anchor="middle" class="fs-dnum"><?= (int) $tot ?></text></svg>
      <ul class="fs-legend"><?php foreach ($rp['types'] as $k => $v): ?><li><i style="background:<?= $cols[$k] ?? 'var(--muted)' ?>"></i><?= h(FS_TYPES[$k] ?? $k) ?><b><?= (int) $v ?></b></li><?php endforeach; ?></ul></div>
  </section>
  <section class="sl-card fs-chart"><h2 class="sl-ct">Top files</h2>
    <?php if (!$rp['top']): ?><p class="mut sm">No downloads in this period.</p><?php else: $tm = max($rp['top']); $bh = 22; ?>
    <svg viewBox="0 0 320 <?= count($rp['top']) * ($bh + 8) ?>" class="fs-svg" role="img" aria-label="Most downloaded files">
      <?php $i = 0; foreach ($rp['top'] as $name => $v): $y = $i * ($bh + 8); $w = max(2, 170 * $v / $tm); ?>
        <text x="0" y="<?= $y + 15 ?>" class="fs-ax"><?= h(mb_strimwidth((string) $name, 0, 22, '…')) ?></text>
        <rect x="130" y="<?= $y ?>" width="<?= round($w, 1) ?>" height="<?= $bh ?>" rx="4" class="fs-bar"><title><?= h($name) ?>: <?= (int) $v ?></title></rect>
        <text x="<?= 136 + round($w, 1) ?>" y="<?= $y + 15 ?>" class="fs-ax"><?= (int) $v ?></text>
      <?php $i++; endforeach; ?>
    </svg><?php endif; ?>
  </section>
</div>
<?php endif; ?>

<section class="sl-card flush">
  <?php if (!$d['rows']): ?><div class="sl-empty">Nothing matches these filters.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table fs-tbl"><thead><tr>
  <?php if ($isS): ?><th scope="col">Hash</th><th scope="col">Name</th><th scope="col">Expiration</th><th scope="col" class="num">Download limit</th><th scope="col" class="num">Downloads</th><th scope="col">Password set</th><th scope="col">Sharer</th><th scope="col">Type</th><th scope="col">Created</th><th scope="col">Updated</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th>
  <?php elseif ($isR): ?><th scope="col">Time</th><th scope="col">Hash</th><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Outcome</th><th scope="col">IP</th><th scope="col">Sharer</th>
  <?php else: ?><th scope="col">Hash</th><th scope="col">Name</th><th scope="col">Size</th><th scope="col">Expiration</th><th scope="col" class="num">Download limit</th><th scope="col">IP</th><th scope="col">Browser</th><th scope="col">Time</th><th scope="col">Outcome</th><?php endif; ?>
  </tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): ?>
    <tr>
    <?php if ($isS): ?>
      <td data-l="Hash"><code class="mono sm"><?= h($r['hash_shown']) ?></code></td>
      <td data-l="Name"><?= h($r['file_name']) ?><?php if ($r['recipient_name']): ?><span class="sub mut sm">→ <?= h($r['recipient_name']) ?></span><?php endif; ?></td>
      <td data-l="Expiration" class="nw"><?= $r['expires_at'] ? h($fsDt($r['expires_at'])) : '<span class="mut">Never</span>' ?></td>
      <td data-l="Download limit" class="num"><?= $r['download_limit'] !== null ? (int) $r['download_limit'] : '<span class="mut">∞</span>' ?></td>
      <td data-l="Downloads" class="num"><?= (int) $r['downloads'] ?></td>
      <td data-l="Password set"><?= $r['password_hash'] ? 'Yes' : 'No' ?></td>
      <td data-l="Sharer"><?= h($r['sharer']) ?></td>
      <td data-l="Type"><?= h(FS_TYPES[$r['type']] ?? $r['type']) ?></td>
      <td data-l="Created" class="nw"><?= h($fsDt($r['created_at'])) ?></td>
      <td data-l="Updated" class="nw"><?= h($fsDt($r['updated_at'])) ?></td>
      <td data-l="Status"><?= fs_statusPill($r['eff']) ?><?php if ($r['revoked_reason']): ?><span class="sub mut sm" title="Revoked <?= h($fsDt($r['revoked_at'])) ?>"><?= h($r['revoked_reason']) ?></span><?php endif; ?></td>
      <td class="tr nw"><?php if ($r['can_edit']): ?>
        <?php if ($r['eff'] !== 'revoked'): ?><button class="sl-btn ghost sm" type="button" data-fs-edit='<?= h(json_encode(['id' => (int) $r['id'], 'name' => $r['file_name'], 'exp' => $r['expires_at'] ? substr($r['expires_at'], 0, 10) : '', 'limit' => $r['download_limit'], 'pw' => (bool) $r['password_hash']])) ?>'>Edit</button>
        <button class="sl-btn ghost sm" type="button" data-fs-revoke='<?= h(json_encode(['id' => (int) $r['id'], 'name' => $r['file_name']])) ?>'>Revoke</button><?php endif; ?>
        <form method="post" class="fs-inline" onsubmit="return confirm('Delete this share? The link stops working now.')"><?= $csrf ?><input type="hidden" name="op" value="share_delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back_view" value="sharing"><input type="hidden" name="return" value="<?= h($d['self']) ?>"><button class="sl-btn ghost sm" type="submit">Delete</button></form>
      <?php endif; ?></td>
    <?php elseif ($isR): ?>
      <td data-l="Time" class="nw"><?= h($fsDt($r['at'])) ?></td><td data-l="Hash"><code class="mono sm"><?= h($r['hash_shown']) ?></code></td>
      <td data-l="Name"><?= h($r['file_name']) ?></td><td data-l="Type"><?= h(FS_TYPES[$r['type']] ?? $r['type']) ?></td>
      <td data-l="Outcome"><?= sl_pill(FS_OUTCOMES[$r['outcome']] ?? $r['outcome'], $r['outcome'] === 'ok' ? 'delivered' : 'overdue') ?></td>
      <td data-l="IP" class="mono sm"><?= h($r['ip']) ?></td><td data-l="Sharer"><?= h($r['sharer']) ?></td>
    <?php else: ?>
      <td data-l="Hash"><code class="mono sm"><?= h($r['hash_shown']) ?></code></td>
      <td data-l="Name"><?= h($r['file_name']) ?><?= $r['version_no'] ? '<span class="sub mut sm">v' . (int) $r['version_no'] . '</span>' : '' ?></td>
      <td data-l="Size" class="nw"><?= $r['size'] !== null ? h(fs_size($r['size'])) : '' ?></td>
      <td data-l="Expiration" class="nw"><?= $r['expires_at'] ? h($fsDt($r['expires_at'])) : '<span class="mut">Never</span>' ?></td>
      <td data-l="Download limit" class="num"><?= $r['download_limit'] !== null ? (int) $r['download_limit'] : '<span class="mut">∞</span>' ?></td>
      <td data-l="IP" class="mono sm"><?= h($r['ip']) ?></td>
      <td data-l="Browser"><?= h($r['browser']) ?></td>
      <td data-l="Time" class="nw"><?= h($fsDt($r['at'])) ?></td>
      <td data-l="Outcome"><?= sl_pill(FS_OUTCOMES[$r['outcome']] ?? $r['outcome'], $r['outcome'] === 'ok' ? 'delivered' : 'overdue') ?></td>
    <?php endif; ?>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="mut sm fs-count">Showing <?= sl_num(count($d['rows'])) ?> row<?= count($d['rows']) === 1 ? '' : 's' ?></p>
  <?php endif; ?>
</section>

<?php if ($isS): ?>
<dialog class="fs-dlg" id="fs-dlg-edit"><form method="post" class="sl-card fs-dform"><?= $csrf ?><input type="hidden" name="op" value="share_update"><input type="hidden" name="id"><input type="hidden" name="back_view" value="sharing"><input type="hidden" name="return" value="<?= h($d['self']) ?>">
  <h2 class="sl-ct">Edit share</h2><p class="mut sm" data-fs-name></p>
  <div class="fs-grid">
    <label class="sl-field"><span class="sl-lab">Expires on</span><input class="sl-in" type="date" name="expires_at" min="<?= h(date('Y-m-d')) ?>"></label>
    <label class="sl-field"><span class="sl-lab">Download limit</span><input class="sl-in" type="number" name="download_limit" min="1" step="1" placeholder="Unlimited"></label>
    <label class="sl-field"><span class="sl-lab">New password</span><input class="sl-in" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password" placeholder="Leave empty to keep"></label>
  </div>
  <label class="fs-check" data-fs-clearpw><input type="checkbox" name="clear_password" value="1"> Remove the password</label>
  <p class="mut sm">Leave the expiry empty for a link that never expires. Changes apply to the existing link immediately.</p>
  <div class="row g8"><button class="sl-btn" type="submit">Save</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>
<dialog class="fs-dlg" id="fs-dlg-revoke"><form method="post" class="sl-card fs-dform"><?= $csrf ?><input type="hidden" name="op" value="share_revoke"><input type="hidden" name="id"><input type="hidden" name="back_view" value="sharing"><input type="hidden" name="return" value="<?= h($d['self']) ?>">
  <h2 class="sl-ct">Revoke link</h2><p class="mut sm" data-fs-name></p>
  <label class="sl-field"><span class="sl-lab">Reason</span><input class="sl-in" name="reason" maxlength="255" required placeholder="e.g. Sent to the wrong customer"></label>
  <p class="mut sm">The link stops working immediately, including for anyone who already has it.</p>
  <div class="row g8"><button class="sl-btn" type="submit">Revoke</button><button class="sl-btn ghost" type="button" data-fs-close>Cancel</button></div></form></dialog>
<?php endif; ?>

<?php else: /* settings */ $tab = $d['tab']; $st = $d['settings']; ?>
<div class="sl-head"><div><h1 class="sl-title">File Sharing settings</h1></div></div>
<nav class="sl-tabs" aria-label="Settings"><a class="<?= $tab === 'general' ? 'on' : '' ?>" href="file_sharing.php?view=settings&amp;tab=general">General</a><a class="<?= $tab === 'configuration' ? 'on' : '' ?>" href="file_sharing.php?view=settings&amp;tab=configuration">Configuration</a></nav>
<?php if ($tab === 'general'): $p = $d['post'] ?: $st; ?>
<form class="sl-card fs-form" method="post"><?= $csrf ?><input type="hidden" name="op" value="settings"><input type="hidden" name="back_view" value="settings">
  <div class="fs-grid">
    <label class="sl-field"><span class="sl-lab">Max size per upload (MB)</span><input class="sl-in" type="number" name="max_upload_mb" min="1" max="2048" required value="<?= h($p['max_upload_mb'] ?? 25) ?>"><span class="mut sm">The server accepts up to <?= h(ini_get('upload_max_filesize')) ?> per file.</span></label>
    <label class="sl-field"><span class="sl-lab">Storage period (months)</span><input class="sl-in" type="number" name="storage_months" min="1" max="120" required value="<?= h($p['storage_months'] ?? 12) ?>"><span class="mut sm">Deleted files are kept this long, then their contents are removed.</span></label>
    <label class="sl-field"><span class="sl-lab">Public folder administrator</span><select class="sl-in" name="public_admin"><option value="">Administrators only</option><?php foreach ($d['staffList'] as $u): ?><option value="<?= $u['id'] ?>" <?= (int) ($p['public_admin'] ?? 0) === $u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?></option><?php endforeach; ?></select><span class="mut sm">Manages the Public folder and everything in it.</span></label>
    <label class="sl-field"><span class="sl-lab">Hidden files (extensions)</span><input class="sl-in" name="hidden_ext" maxlength="500" value="<?= h($p['hidden_ext'] ?? '') ?>" placeholder="e.g. tmp, bak, log"><span class="mut sm">Files with these extensions are hidden from everyone except administrators.</span></label>
  </div>
  <p class="mut sm">Stored now: <?= sl_num($d['storage']['n']) ?> versions · <?= h(fs_size($d['storage']['bytes'])) ?></p>
  <div class="row g8"><button class="sl-btn" type="submit">Save settings</button></div>
</form>
<form method="post" class="fs-inline"><?= $csrf ?><input type="hidden" name="op" value="purge"><input type="hidden" name="back_view" value="settings"><button class="sl-btn ghost sm" type="submit">Run clean-up now</button></form>
<?php else: ?>
<section class="sl-card flush">
  <?php if (!$d['perms']): ?><div class="sl-empty">No permission rows yet. Administrators and people with the “file_sharing” permission manage everything; add rows to let others use File Sharing.</div><?php else: ?>
  <div class="sl-tw"><table class="sl-table"><thead><tr><th scope="col">Who</th><th scope="col">View</th><th scope="col">Upload</th><th scope="col">Delete</th><th scope="col">Download</th><th scope="col">Min size</th><th scope="col">Max size</th><th scope="col">Created</th><th scope="col"></th></tr></thead><tbody>
  <?php foreach ($d['perms'] as $p): $yn = fn($v) => (int) $v ? '<span class="fs-yes">Yes</span>' : '<span class="mut">No</span>'; ?>
    <tr><td data-l="Who"><?= sl_pill(['staff' => 'Staff', 'customer' => 'Customer', 'role' => 'Role'][$p['subject_type']] ?? $p['subject_type'], 'plain') ?> <?= h($p['subject_name'] ?: '#' . $p['subject_id']) ?></td>
      <td data-l="View"><?= $yn($p['can_view']) ?></td><td data-l="Upload"><?= $yn($p['can_upload']) ?></td><td data-l="Delete"><?= $yn($p['can_delete']) ?></td><td data-l="Download"><?= $yn($p['can_download']) ?></td>
      <td data-l="Min size"><?= $p['min_size_kb'] !== null ? (int) $p['min_size_kb'] . ' KB' : '—' ?></td><td data-l="Max size"><?= $p['max_size_mb'] !== null ? (int) $p['max_size_mb'] . ' MB' : '—' ?></td>
      <td data-l="Created" class="nw"><?= h(sl_date($p['created_at'], 'j M Y')) ?><span class="sub mut sm"><?= h($p['creator']) ?></span></td>
      <td class="tr"><form method="post" class="fs-inline" onsubmit="return confirm('Remove this permission?')"><?= $csrf ?><input type="hidden" name="op" value="perm_delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back_view" value="settings"><button class="sl-btn ghost sm" type="submit">Remove</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<form class="sl-card fs-form" method="post" data-fs-permform><?= $csrf ?><input type="hidden" name="op" value="perm_add"><input type="hidden" name="back_view" value="settings">
  <h2 class="sl-ct">Add a permission</h2>
  <fieldset class="fs-types"><legend class="sl-lab">For</legend><label><input type="radio" name="subject_type" value="staff" checked> A staff member</label><label><input type="radio" name="subject_type" value="role"> A role (group)</label><label><input type="radio" name="subject_type" value="customer"> A customer</label></fieldset>
  <label class="sl-field" data-fs-for="staff"><span class="sl-lab">Staff member</span><select class="sl-in" name="subject_staff"><option value="">Choose</option><?php foreach ($d['staffList'] as $u): ?><option value="<?= $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field" data-fs-for="role"><span class="sl-lab">Role</span><select class="sl-in" name="subject_role"><option value="">Choose</option><?php foreach ($d['roles'] as $id => $nm): ?><option value="<?= (int) $id ?>"><?= h($nm) ?></option><?php endforeach; ?></select></label>
  <label class="sl-field" data-fs-for="customer"><span class="sl-lab">Customer</span><select class="sl-in" name="subject_customer"><option value="">Choose</option><?php foreach ($d['customers'] as $u): ?><option value="<?= $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
  <div class="fs-checks"><label class="fs-check"><input type="checkbox" name="can_view" value="1" checked> Can view</label><label class="fs-check"><input type="checkbox" name="can_upload" value="1"> Can upload</label><label class="fs-check"><input type="checkbox" name="can_delete" value="1"> Can delete (own files)</label><label class="fs-check"><input type="checkbox" name="can_download" value="1" checked> Can download</label></div>
  <div class="fs-grid"><label class="sl-field"><span class="sl-lab">Min file size (KB)</span><input class="sl-in" type="number" name="min_size_kb" min="0" placeholder="None"></label><label class="sl-field"><span class="sl-lab">Max file size (MB)</span><input class="sl-in" type="number" name="max_size_mb" min="1" placeholder="Settings limit"></label></div>
  <p class="mut sm">Customer rows only limit downloads of files shared with that customer. Auditors (permission “file_sharing_audit”) read the logs and reports but cannot download files.</p>
  <div class="row g8"><button class="sl-btn" type="submit">Add permission</button></div>
</form>
<?php endif; ?>
<?php endif; ?>
<?php endif; /* staff */ ?>
</div>
<script>
(function(){
 const $$=(s,r=document)=>Array.from(r.querySelectorAll(s));
 const open=(id)=>{const d=document.getElementById(id);if(d&&d.showModal)d.showModal();return d;};
 $$('[data-fs-open]').forEach(b=>b.addEventListener('click',()=>open(b.dataset.fsOpen)));
 $$('[data-fs-close]').forEach(b=>b.addEventListener('click',()=>b.closest('dialog').close()));
 $$('dialog.fs-dlg').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close();}));
 $$('[data-fs-toggle]').forEach(b=>b.addEventListener('click',()=>{const r=document.getElementById(b.dataset.fsToggle);r.hidden=!r.hidden;b.setAttribute('aria-expanded',String(!r.hidden));}));
 const fill=(id,data,cb)=>{const d=open(id);if(!d)return;const f=d.querySelector('form');if(data.id!==undefined)f.elements.id.value=data.id;const n=d.querySelector('[data-fs-name]');if(n)n.textContent=data.name||'';cb&&cb(f,d);};
 $$('[data-fs-rename]').forEach(b=>b.addEventListener('click',()=>{const x=JSON.parse(b.dataset.fsRename);fill('fs-dlg-rename',x,f=>{f.elements.op.value=x.op;f.elements.name.value=x.name;f.elements.name.select();});}));
 $$('[data-fs-version]').forEach(b=>b.addEventListener('click',()=>fill('fs-dlg-version',JSON.parse(b.dataset.fsVersion))));
 $$('[data-fs-revoke]').forEach(b=>b.addEventListener('click',()=>fill('fs-dlg-revoke',JSON.parse(b.dataset.fsRevoke))));
 $$('[data-fs-edit]').forEach(b=>b.addEventListener('click',()=>{const x=JSON.parse(b.dataset.fsEdit);fill('fs-dlg-edit',x,(f,d)=>{f.elements.expires_at.value=x.exp||'';f.elements.download_limit.value=x.limit||'';f.elements.password.value='';f.elements.clear_password.checked=false;d.querySelector('[data-fs-clearpw]').hidden=!x.pw;});}));
 const typed=(form,name)=>{const sync=()=>{const v=(form.querySelector('[name='+name+']:checked')||{}).value;$$('[data-fs-for]',form).forEach(l=>{const on=l.dataset.fsFor===v;l.hidden=!on;const i=l.querySelector('input,select');if(i)i.required=on;});};$$('[name='+name+']',form).forEach(r=>r.addEventListener('change',sync));sync();};
 const sf=document.querySelector('[data-fs-shareform]');
 if(sf){typed(sf,'type');$$('[data-fs-share]').forEach(b=>b.addEventListener('click',()=>{const x=JSON.parse(b.dataset.fsShare);fill('fs-dlg-share',x,f=>{const s=f.querySelector('[data-fs-versions]');s.length=1;x.versions.forEach(v=>s.add(new Option('Only v'+v.no+' ('+v.at+')',v.id)));});}));}
 const pf=document.querySelector('[data-fs-permform]');if(pf)typed(pf,'subject_type');
 $$('[data-fs-copy]').forEach(b=>b.addEventListener('click',async()=>{const i=document.querySelector(b.dataset.fsCopy);i.select();try{await navigator.clipboard.writeText(i.value);}catch(e){document.execCommand('copy');}const t=b.lastChild.textContent;b.lastChild.textContent='Copied';setTimeout(()=>b.lastChild.textContent=t,1500);}));
 const drop=document.querySelector('[data-fs-drop]');
 if(drop){
  const inp=drop.querySelector('[data-fs-files]'),dir=drop.querySelector('[data-fs-dir]'),ov=document.querySelector('[data-fs-overlay]');
  const pg=document.querySelector('[data-fs-progress]'),pt=pg.querySelector('[data-fs-pt]'),ps=pg.querySelector('[data-fs-ps]'),pb=pg.querySelector('[data-fs-pbar]'),pc=pg.querySelector('[data-fs-pclose]');
  const fmt=b=>b>=1048576?(b/1048576).toFixed(1)+' MB':Math.max(1,Math.round(b/1024))+' KB';
  /* send in batches (the server takes a limited number of files per request); folders are created as needed */
  async function upload(list){
   if(!list.length)return;
   const total=list.reduce((t,x)=>t+x.file.size,0);let sent=0,url=null;
   pg.hidden=false;pc.hidden=true;pg.classList.remove('bad');
   const batches=[];let cur=[],sz=0;
   list.forEach(x=>{if(cur.length&&(cur.length>=10||sz+x.file.size>40*1048576)){batches.push(cur);cur=[];sz=0;}cur.push(x);sz+=x.file.size;});if(cur.length)batches.push(cur);
   let done=0;
   for(const b of batches){
    pt.textContent='Uploading '+(done+1)+(b.length>1?'–'+(done+b.length):'')+' of '+list.length+'…';
    const fd=new FormData(drop);fd.delete('files[]');
    b.forEach(x=>{fd.append('files[]',x.file,x.file.name);fd.append('paths[]',x.path||'');});
    const res=await new Promise(ok=>{const x=new XMLHttpRequest();x.open('POST',drop.getAttribute('action')||location.href);x.setRequestHeader('X-FS-Ajax','1');
     x.upload.onprogress=e=>{const p=Math.min(100,Math.round((sent+e.loaded)/Math.max(total,1)*100));pb.style.width=p+'%';ps.textContent=fmt(sent+e.loaded)+' of '+fmt(total)+' · '+p+'%';};
     x.onload=()=>{let j=null;try{j=JSON.parse(x.responseText);}catch(e){}ok(j||{ok:false,message:'The upload did not finish. Try again.'});};
     x.onerror=()=>ok({ok:false,message:'Connection lost during the upload.'});x.send(fd);});
    if(!res.ok){pg.classList.add('bad');pt.textContent='Upload stopped';ps.textContent=res.message+(done?' ('+done+' of '+list.length+' uploaded)':'');pc.hidden=false;if(done)url=location.href;return;}
    sent+=b.reduce((t,x)=>t+x.file.size,0);done+=b.length;url=res.url;
   }
   pb.style.width='100%';pt.textContent=list.length+' file'+(list.length>1?'s':'')+' uploaded';ps.textContent='Refreshing…';
   location.href=url||location.href;
  }
  pc.addEventListener('click',()=>{pg.hidden=true;location.reload();});
  inp.addEventListener('change',()=>upload(Array.from(inp.files).map(f=>({file:f,path:''}))));
  dir.addEventListener('change',()=>upload(Array.from(dir.files).map(f=>({file:f,path:f.webkitRelativePath||''}))));
  $$('[data-fs-pick]').forEach(b=>b.addEventListener('click',()=>{b.closest('details').open=false;(b.dataset.fsPick==='folder'?dir:inp).click();}));
  /* read dropped folders too (Chrome, Edge, Safari, Firefox all expose entries) */
  const walk=(entry,path)=>new Promise(res=>{
   if(entry.isFile)entry.file(f=>res([{file:f,path:path+f.name}]),()=>res([]));
   else if(entry.isDirectory){const r=entry.createReader(),all=[];const next=()=>r.readEntries(async es=>{if(!es.length){const parts=await Promise.all(all.map(e=>walk(e,path+entry.name+'/')));res(parts.flat());}else{all.push(...es);next();}},()=>res([]));next();}
   else res([]);});
  async function fromDrop(dt){
   const items=Array.from(dt.items||[]).filter(i=>i.kind==='file');
   const entries=items.map(i=>i.webkitGetAsEntry&&i.webkitGetAsEntry()).filter(Boolean);
   if(entries.length){const parts=await Promise.all(entries.map(e=>walk(e,'')));return parts.flat();}
   return Array.from(dt.files||[]).map(f=>({file:f,path:''}));
  }
  const isFiles=e=>Array.from((e.dataTransfer||{}).types||[]).includes('Files');
  let depth=0;
  window.addEventListener('dragenter',e=>{if(!isFiles(e))return;e.preventDefault();depth++;ov.hidden=false;drop.classList.add('over');});
  window.addEventListener('dragover',e=>{if(isFiles(e))e.preventDefault();});
  window.addEventListener('dragleave',e=>{if(!isFiles(e))return;depth=Math.max(0,depth-1);if(!depth){ov.hidden=true;drop.classList.remove('over');}});
  window.addEventListener('drop',async e=>{if(!isFiles(e))return;e.preventDefault();depth=0;ov.hidden=true;drop.classList.remove('over');upload(await fromDrop(e.dataTransfer));});
  document.addEventListener('click',e=>{const m=document.querySelector('.fs-new[open]');if(m&&!m.contains(e.target))m.open=false;});
 }
})();
</script>
<?php endif; ?>
