<?php
/**
 * M-Files: File sharing on a phone (file_sharing.php). Same $d as the web view: view (manager | sharing | downloads |
 * reports | settings | mine), folders, files (+versions, can_*), chain, shares of the open file (?open=ID: openShares,
 * openLog), rows of the log views, report, settings. Every write posts the web form's own op + fields.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/helpers/file_sharing.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$view = $d['view'];
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$tabs = ['manager' => 'File Manager', 'sharing' => 'Manage Sharing', 'downloads' => 'Manage Download', 'reports' => 'Reports', 'settings' => 'Settings'];
$dt = fn($v) => $v ? sl_date($v, 'j M Y') : '';
$fid = (int) ($d['folder']['id'] ?? 0);
$flash = $d['flash'] ?? '';
$error = $d['error'] ?? '';
$banner = ($flash ? '<div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>' . h($flash) . '</span></div>' : '')
    . ($error ? '<div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>' . h($error) . '</span></div>' : '');
$editBtn = fn($s) => '<button type="button" class="mx-lnk na-lb" data-sheet="fs-edit" aria-haspopup="dialog" data-fs-edit="' . h(json_encode(['id' => (int) $s['id'], 'expires_at' => substr((string) $s['expires_at'], 0, 10), 'download_limit' => $s['download_limit'] ?? '', 'pw' => $s['password_hash'] ? 1 : 0])) . '">Edit</button>';
$ret = '<input type="hidden" name="return" value="' . h($d['self'] ?? '') . '">';
if ($view === 'sharing' || !empty($d['openShares'])) sl_phoneSheet('fs-edit', 'Edit the link', '<form class="v2-shb" method="post" data-fs-ef>' . $csrf . $ret . '<input type="hidden" name="op" value="share_update"><input type="hidden" name="id" value=""><input type="hidden" name="back_view" value="' . h($view) . '">'
    . '<label class="mx-f"><small>Expires on (empty = never)</small><input class="na-sel" type="date" name="expires_at" min="' . h(date('Y-m-d')) . '"></label><label class="mx-f"><small>Download limit (empty = no limit)</small><input class="na-sel" type="number" name="download_limit" min="1" step="1"></label>'
    . '<label class="mx-f"><small>New password (empty = keep)</small><input class="na-sel" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password"></label><label class="na-chk" data-fs-clearpw><input type="checkbox" name="clear_password" value="1"> Remove the password</label><button type="submit" class="mx-btn">Save</button></form>');
$seg = '';
if ($view !== 'mine' && count($d['views'] ?? []) > 1) {
    $seg = '<nav class="mx-seg" aria-label="File sharing">';
    foreach ($d['views'] as $k) $seg .= '<a class="' . ($k === $view ? 'on' : '') . '" href="file_sharing.php?view=' . h($k) . '"' . ($k === $view ? ' aria-current="page"' : '') . '>' . h($tabs[$k]) . '</a>';
    $seg .= '</nav>';
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?php if ($view === 'mine'): ?>
<?= sl_phoneTop('Shared files', 'Files our team shared with you', ['back' => 'menu.php'], na_more([], false)) ?>
<main class="mx-body">
<?= $banner ?>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $can = $r['eff'] === 'active' && $d['canDownload']; $href = $can ? 'share.php?h=' . rawurlencode($r['hash']) . ($r['has_pw'] ? '' : '&dl=1') : ''; ?>
<<?= $href ? 'a href="' . h($href) . '"' : 'div' ?> class="mx-row"><span class="mx-li"><i class="ic i-<?= $r['has_pw'] ? 'lock' : 'file' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['file_name']) ?></b><small><?= h(trim(($r['size'] ? fs_size($r['size']) . ' · ' : '') . $r['sharer'] . ' · ' . $dt($r['created_at']))) ?></small><small><?= $r['expires_at'] ? 'Until ' . h($dt($r['expires_at'])) : 'No expiry' ?> · <?= (int) $r['downloads'] ?><?= $r['download_limit'] !== null ? ' of ' . (int) $r['download_limit'] : '' ?> downloads</small></span><span class="mx-rr"><?= fs_statusPill($r['eff']) ?></span></<?= $href ? 'a' : 'div' ?>>
<?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('folder', 'Nothing shared with you yet', 'Files our team shares with you appear here with their download link.') ?><?php endif; ?>
</main>
<?php return; endif; ?>

<?php if ($view === 'manager'): $files = $d['files']; $folders = $d['folders']; $open = null;
foreach ($files as $f) if ((int) $f['id'] === (int) $d['open']) $open = $f;
$links = array_sum(array_map(fn($f) => (int) $f['n_shares'], $files));
$mayFolder = fs_can('upload') && (!$d['inPublic'] || fs_canChange(-1, $fid ?: null));
$upUrl = 'file_upload.php' . ($fid ? '?folder=' . $fid : '');   // each file with its own progress (M-FileUpload)
$actions = ($d['canUpload'] ? '<a class="mx-ib" href="' . h($upUrl) . '" aria-label="Upload"><i class="ic i-upload" aria-hidden="true"></i></a>' : '') . ($mayFolder ? '<button type="button" class="mx-ib" data-sheet="fs-folder" aria-haspopup="dialog" aria-label="New folder"><i class="ic i-plus" aria-hidden="true"></i></button>' : '');
$sheet = fn($id, $title, $op, $fields, $label, $ic, $multi = false, $rec = 0) => sl_phoneSheet($id, $title, '<form class="v2-shb" method="post"' . ($multi ? ' enctype="multipart/form-data"' : '') . '>' . $csrf . '<input type="hidden" name="op" value="' . $op . '">' . ($rec ? '<input type="hidden" name="id" value="' . $rec . '">' : '') . '<input type="hidden" name="folder" value="' . $fid . '">' . $fields . '<button type="submit" class="mx-btn"><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i>' . $label . '</button></form>');
if ($mayFolder) $sheet('fs-folder', 'New folder', 'folder_new', '<label class="mx-f"><small>Name</small><input class="na-sel" name="name" maxlength="180" required></label>', 'Create folder', 'plus');
if (!$actions) $actions = na_more();
if ($open && $open['can_change']) {
    $sheet('fs-version', 'New version', 'version', '<label class="mx-f"><small>File, up to ' . h(fs_size($d['maxBytes'])) . '</small><input class="na-sel" type="file" name="file" required></label>', 'Upload new version', 'upload', true, (int) $open['id']);
    $sheet('fs-rename', 'Rename', 'file_rename', '<label class="mx-f"><small>New name</small><input class="na-sel" name="name" maxlength="180" required value="' . h($open['name']) . '"></label>', 'Save name', 'check', false, (int) $open['id']);
}
$dl = $d['ctx']['audit'] || $d['ctx']['full'] ? na_daily('cdb_fs_download', "SELECT DATE(at) d, COUNT(*) n FROM cdb_fs_download WHERE outcome='ok' AND at >= :f GROUP BY DATE(at)", 30) : null;
$rf = $dl === null ? [] : na_daily('cdb_fs_download', "SELECT DATE(at) d, COUNT(*) n FROM cdb_fs_download WHERE outcome<>'ok' AND at >= :f GROUP BY DATE(at)", 30);
$canLog = in_array('downloads', $d['views'] ?? [], true);
$fo = $d['folder'];
if ($fo && !(int) $fo['is_public'] && fs_canChange((int) $fo['owner_id'], $fo['parent_id'] ? (int) $fo['parent_id'] : null)) {
    $sheet('fs-fren', 'Rename the folder', 'folder_rename', '<label class="mx-f"><small>New name</small><input class="na-sel" name="name" maxlength="180" required value="' . h($fo['name']) . '"></label>', 'Save name', 'check', false, $fid);
    $rows = [['icon' => 'edit', 'label' => 'Rename this folder', 'attrs' => 'data-sheet="fs-fren"']];
    if (fs_canChange((int) $fo['owner_id'], $fo['parent_id'] ? (int) $fo['parent_id'] : null, 'delete')) $rows[] = ['icon' => 'trash', 'label' => 'Delete this folder', 'sub' => 'It must be empty', 'bad' => true, 'attrs' => 'data-na-submit="fs-fdel" data-sl-yes="Delete folder" data-sl-confirm="Delete this folder? It must be empty."'];
    $actions .= na_more($rows, false);
}
?>
<?= sl_phoneTop('File sharing', $d['folder'] ? h($d['folder']['name']) : 'All files', ['back' => $fid ? 'file_sharing.php?view=manager' . ($d['folder']['parent_id'] ? '&folder=' . (int) $d['folder']['parent_id'] : '') : 'menu.php'], $actions) ?>
<main class="mx-body" data-na-scope>
<?= $banner ?>
<?php if ($d['canUpload']): ?><a class="mx-card mx-row na-first" href="<?= h($upUrl) ?>"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b>Upload files</b><small>One or many at once · up to <?= h(fs_size($d['maxBytes'])) ?> each</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a><?php endif; ?>
<section class="mx-k c2" aria-label="This folder">
<?= na_kpi('folder', 'Files', sl_num(count($files)), [], count($folders) . ' folder' . (count($folders) === 1 ? '' : 's')) ?>
<?= na_kpi('link', 'Active links', sl_num($links), [], $fid ? 'in this folder' : 'at the top level', in_array('sharing', $d['views'] ?? [], true) ? 'file_sharing.php?view=sharing' : '') ?>
<?php if ($dl !== null): ?><?= na_kpi('download', 'Downloads', sl_num(array_sum($dl)), $dl, '30 days', $canLog ? 'file_sharing.php?view=downloads' : '') ?>
<?= na_kpi('shield', 'Refused', sl_num(array_sum($rf)), $rf, '30 days', $canLog ? 'file_sharing.php?view=downloads' : '', false, array_sum($rf) ? 'warn' : '') ?><?php endif; ?>
</section>
<?= $seg ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-na-q aria-label="Search files" placeholder="Search files" autocomplete="off"></label></div>
<?php if ($fo): ?><form method="post" id="fs-fdel" hidden><?= $csrf ?><input type="hidden" name="op" value="folder_delete"><input type="hidden" name="id" value="<?= $fid ?>"><input type="hidden" name="folder" value="<?= $fid ?>"></form><?php endif; ?>
<nav class="na-crumb" aria-label="Folder"><i class="ic ic-sm i-folder" aria-hidden="true"></i><?php if ($d['chain']): ?><a href="file_sharing.php?view=manager">All files</a><?php foreach ($d['chain'] as $i => $cf): ?><i class="ic ic-sm i-right" aria-hidden="true"></i><?php if ($i === count($d['chain']) - 1): ?><b><?= h($cf['name']) ?></b><?php else: ?><a href="file_sharing.php?view=manager&amp;folder=<?= (int) $cf['id'] ?>"><?= h($cf['name']) ?></a><?php endif; endforeach; else: ?><b>All files</b><?php endif; ?></nav>
<?php if ($folders): ?>
<div class="mx-sec"><h2>Folders</h2></div>
<section class="mx-card mx-list" data-na-group>
<?php foreach ($folders as $fo): $pub = (int) $fo['is_public'] === 1; ?>
<a class="mx-row" href="file_sharing.php?view=manager&amp;folder=<?= (int) $fo['id'] ?>" data-na-row><span class="mx-li"><i class="ic i-<?= $pub ? 'globe' : 'folder' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($fo['name']) ?></b><small><?= $pub ? 'Anyone with a link · ' : '' ?><?= (int) $fo['n_files'] ?> file<?= (int) $fo['n_files'] === 1 ? '' : 's' ?></small></span><?= $pub ? '<span class="mx-rr">' . sl_pill('Public', 'onway') . '</span>' : '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' ?></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<div class="mx-sec"><h2>Files</h2><?php if ($d['canUpload']): ?><a href="<?= h($upUrl) ?>">Upload</a><?php endif; ?></div>
<?php if ($files): ?>
<section class="mx-card mx-list" data-na-group>
<?php foreach ($files as $f): ?>
<a class="mx-row<?= $open && (int) $open['id'] === (int) $f['id'] ? ' na-unr' : '' ?>" href="<?= h(sl_url(['open' => (int) $f['id']])) ?>#fs-open" data-na-row><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($f['name']) ?></b><small>v<?= (int) $f['version_no'] ?> · <?= h(fs_size($f['size'])) ?> · <?= h($f['owner_name'] ?: 'Staff') ?><?= $f['uploaded_at'] ? ' · ' . h($dt($f['uploaded_at'])) : '' ?></small></span><?= (int) $f['n_shares'] ? '<span class="mx-rr">' . sl_pill((int) $f['n_shares'] . ' link' . ((int) $f['n_shares'] === 1 ? '' : 's'), 'delivered') . '</span>' : '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' ?></a>
<?php endforeach; ?>
</section>
<div data-na-empty hidden><?= sl_mxEmpty('search', 'No file matches') ?></div>
<?php else: ?><?= sl_mxEmpty('folder', 'No files here yet', $d['canUpload'] ? 'Tap Upload files to add the first one.' : '') ?><?php endif; ?>

<?php if ($open): ?>
<div class="mx-sec" id="fs-open"><h2>Versions · <?= h($open['name']) ?></h2></div>
<section class="mx-card"><ol class="mx-tl">
<?php foreach ($open['versions'] as $i => $v): ?>
<li class="<?= $i === 0 ? 'cur' : 'done' ?>"><span class="mx-td"><i class="ic ic-sm i-file" aria-hidden="true"></i></span><div><b>v<?= (int) $v['version_no'] ?><?= $i === 0 ? ' · current' : '' ?></b><small><?= h(sl_date($v['uploaded_at'], 'j M H:i')) ?> · <?= h($v['uploader'] ?: 'Staff') ?> · <?= h(fs_size($v['size'])) ?><?php if ($d['canDownload']): ?> · <a class="mx-lnk" href="file_sharing.php?get=<?= (int) $v['id'] ?>">Download</a><?php endif; ?></small></div></li>
<?php endforeach; ?>
</ol></section>
<div class="na-chips">
<?php if ($open['can_change']): ?><button type="button" data-sheet="fs-version" aria-haspopup="dialog"><i class="ic ic-sm i-upload" aria-hidden="true"></i>New version</button><button type="button" data-sheet="fs-rename" aria-haspopup="dialog"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Rename</button><?php endif; ?>
<?php if ($d['canDownload']): ?><a href="file_sharing.php?get=<?= (int) $open['vid'] ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Download</a><?php endif; ?>
<?php if ($open['can_delete']): ?><button type="submit" form="fs-delete"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete</button><?php endif; ?>
</div>
<?php if ($open['can_delete']): ?>
<form id="fs-delete" method="post" data-sl-yes="Delete file" data-sl-confirm="Delete this file? Every link to it stops working now."><?= $csrf ?><input type="hidden" name="op" value="file_delete"><input type="hidden" name="id" value="<?= (int) $open['id'] ?>"><input type="hidden" name="folder" value="<?= $fid ?>"></form>
<?php endif; ?>

<?php if (!empty($d['shared']) && (int) $d['shared']['file_id'] === (int) $open['id']): $sh = $d['shared']; ?>
<section class="mx-card na-form" style="padding:14px;display:flex;flex-direction:column;gap:8px"><b>Link created</b><input class="mx-inp mono" readonly value="<?= h($sh['url']) ?>" aria-label="Share link" onclick="this.select()"><div class="mx-two"><button type="button" class="mx-btn" data-na-copy="<?= h($sh['url']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy link</button><form method="post" style="display:contents"><?= $csrf ?><input type="hidden" name="op" value="share_email"><input type="hidden" name="id" value="<?= (int) $sh['id'] ?>"><input type="hidden" name="folder" value="<?= $fid ?>"><input type="hidden" name="back_view" value="manager"><input type="hidden" name="email" value="<?= $sh['type'] === 'email' ? h($sh['recipient']) : '' ?>"><button class="mx-btn sec" type="submit">Send by email</button></form></div></section>
<?php endif; ?>

<?php if ($open['can_share']): ?>
<div class="mx-sec"><h2>Share file</h2></div>
<form method="post" class="na-form" style="display:contents" data-fs-share>
<?= $csrf ?><input type="hidden" name="op" value="share_create"><input type="hidden" name="id" value="<?= (int) $open['id'] ?>"><input type="hidden" name="folder" value="<?= $fid ?>"><input type="hidden" name="back_view" value="manager">
<section class="mx-card mx-form">
<label class="mx-f"><small>Share with</small><input type="hidden" name="type" value="public" id="fs-type"><div class="mx-fseg" data-mx-pick="#fs-type" role="group" aria-label="Share with"><?php foreach (['public' => 'Everyone', 'staff' => 'Staff', 'customer' => 'Customer', 'email' => 'Email'] as $k => $l): ?><button type="button" data-value="<?= $k ?>" class="<?= $k === 'public' ? 'on' : '' ?>" aria-pressed="<?= $k === 'public' ? 'true' : 'false' ?>"><?= $l ?></button><?php endforeach; ?></div></label>
<label class="mx-f" data-fs-for="customer" hidden><small>Customer</small><select class="mx-inp" name="recipient_customer"><option value="">Choose a customer</option><?php foreach ($d['customers'] ?? [] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<label class="mx-f" data-fs-for="staff" hidden><small>Staff member</small><select class="mx-inp" name="recipient_staff"><option value="">Choose a person</option><?php foreach ($d['staff'] ?? [] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<label class="mx-f" data-fs-for="email" hidden><small>Email address</small><input class="mx-inp" type="email" name="recipient_email" maxlength="190"></label>
<label class="mx-f"><small>Version</small><select class="mx-inp" name="version_id"><option value="">Always the latest</option><?php foreach ($open['versions'] as $v): ?><option value="<?= (int) $v['id'] ?>">v<?= (int) $v['version_no'] ?> only · <?= h($dt($v['uploaded_at'])) ?></option><?php endforeach; ?></select><small class="mx-fh">Or keep the link on one version</small></label>
<div class="mx-two"><label class="mx-f"><small>Expires on</small><input class="mx-inp" type="date" name="expires_at" min="<?= h(date('Y-m-d')) ?>"></label><label class="mx-f"><small>Download limit</small><input class="mx-inp" type="number" name="download_limit" min="1" step="1" placeholder="Unlimited"></label></div>
<label class="mx-f"><small>Password (optional)</small><input class="mx-inp" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password"></label>
<label class="na-chk"><input type="checkbox" name="send_email" value="1"> Email the link to the recipient (never the password)</label>
</section>
<div class="mx-btns"><button class="mx-btn" type="submit"><i class="ic ic-sm i-link" aria-hidden="true"></i>Create link</button></div>
</form>
<script>(function(){var f=document.querySelector('[data-fs-share]');if(!f)return;var t=f.querySelector('#fs-type');function d(){f.querySelectorAll('[data-fs-for]').forEach(function(n){n.hidden=n.getAttribute('data-fs-for')!==t.value;});}t.addEventListener('change',d);d();})();</script>
<?php endif; ?>

<?php if (isset($d['openShares'])): ?>
<div class="mx-sec"><h2>Share links</h2><?php if ($open && fs_canChange((int) $open['owner_id'], $open['folder_id'] ? (int) $open['folder_id'] : null, 'view')): ?><a href="file_access.php?id=<?= (int) $open['id'] ?>">Who can open it</a><?php endif; ?></div>
<?php if ($d['openShares']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['openShares'] as $s): $who = ['public' => 'Everyone · public link', 'email' => ($s['recipient_name'] ?: 'Email') . ' · email', 'customer' => ($s['recipient_name'] ?: 'Customer') . ' · customer', 'staff' => ($s['recipient_name'] ?: 'Staff') . ' · staff'][$s['type']] ?? $s['type'];
$line = $s['eff'] === 'revoked' ? 'Stopped' . ($s['revoker'] ? ' by ' . $s['revoker'] : '') . ($s['revoked_reason'] ? ': ' . $s['revoked_reason'] : '') : ($s['eff'] === 'expired' ? 'Expired ' . $dt($s['expires_at']) : (($s['expires_at'] ? 'Until ' . $dt($s['expires_at']) : 'No expiry') . ($s['password_hash'] ? ' · password set' : '') . ' · ' . ($s['version_id'] ? 'one version' : 'latest'))); ?>
<div class="mx-row na-link"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($who) ?></b><small><?= h($line) ?></small><span class="na-la"><?php if ($s['eff'] === 'active'): ?><button type="button" class="mx-lnk na-lb" data-na-copy="<?= h($s['url']) ?>">Copy link</button><?php endif; ?><?php if ($s['can_edit'] && $s['eff'] !== 'revoked'): ?><?= $editBtn($s) ?><form method="post" style="display:contents" data-sl-yes="Stop this link" data-sl-confirm="Stop this link? Nobody can open the file with it any more."><?= $csrf ?><input type="hidden" name="op" value="share_revoke"><?= $ret ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="folder" value="<?= $fid ?>"><input type="hidden" name="back_view" value="manager"><input type="hidden" name="reason" value="Revoked from the phone"><button type="submit" class="mx-lnk na-lb na-rev">Stop this link</button></form><?php elseif ($s['can_edit']): ?><form method="post" style="display:contents" data-sl-yes="Delete link" data-sl-confirm="Delete this share? It is taken off the list."><?= $csrf ?><input type="hidden" name="op" value="share_delete"><?= $ret ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="folder" value="<?= $fid ?>"><input type="hidden" name="back_view" value="manager"><button type="submit" class="mx-lnk na-lb">Delete</button></form><?php endif; ?></span></span><span class="mx-rr"><?= fs_statusPill($s['eff']) ?><small><?= (int) $s['downloads'] ?><?= $s['download_limit'] !== null ? ' of ' . (int) $s['download_limit'] : ' downloads' ?></small></span></div>
<?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('link', 'No links yet', $open['can_share'] ? 'Create the first link above.' : '') ?><?php endif; ?>
<?php if (!empty($d['openLog'])): ?>
<div class="mx-sec"><h2>Download log</h2><a href="file_sharing.php?view=downloads">All downloads</a></div>
<section class="mx-card mx-list">
<?php foreach ($d['openLog'] as $l): $ok = $l['outcome'] === 'ok'; $who = $l['type'] === 'public' ? 'Public link' : ($l['recipient_name'] ?: FS_TYPES[$l['type']] ?? $l['type']); ?>
<div class="mx-row"><?php if ($l['type'] !== 'public' && $l['recipient_name']): ?><span class="mx-ava"><?= h(sl_initials($l['recipient_name'])) ?></span><?php else: ?><span class="mx-li"><i class="ic i-<?= $ok ? 'globe' : ($l['outcome'] === 'denied_password' ? 'lock' : 'ban') ?>" aria-hidden="true"></i></span><?php endif; ?><span class="mx-rm"><b><?= h($who) ?></b><small><?= h($ok ? trim(($l['browser'] ?: '') . ' · ' . preg_replace('/(\d+\.\d+)\.\d+\.\d+/', '$1.x.x', (string) $l['ip']), ' ·') : (FS_OUTCOMES[$l['outcome']] ?? $l['outcome'])) ?></small></span><span class="mx-rr"><?= sl_pill($ok ? 'Downloaded' : 'Refused', $ok ? 'delivered' : 'overdue') ?><small><?= h(sl_date($l['at'], 'j M H:i')) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<?php if (!empty($d['canSettings'])): ?>
<div class="mx-sec"><h2>Who can open it</h2></div>
<section class="mx-card mx-list"><?= sl_mxRow('folder', 'File access', 'People, roles and what they may do', '', 'file_sharing.php?view=settings&tab=configuration') ?></section>
<?php endif; ?>
</main>
<?php return; endif; ?>

<?php if (in_array($view, ['sharing', 'downloads', 'reports'], true)): $f = $d['f']; $isS = $view === 'sharing'; $isR = $view === 'reports'; $rows = $d['rows']; ?>
<?= sl_phoneTop($tabs[$view], ($f['from'] || $f['to']) ? trim(h($dt($f['from'])) . ' – ' . h($dt($f['to']))) : 'Every date', ['back' => 'file_sharing.php?view=manager'], sl_phoneIcon('download', 'Export CSV', sl_url(['export' => 'csv']))) ?>
<main class="mx-body" data-na-scope>
<?= $banner ?>
<?= $seg ?>
<?php if ($isR): $rp = $d['report']; $max = max(1, max($rp['days'] ?: [0])); $denied = $rp['totals']['denied']; ?>
<section class="mx-k c2" aria-label="Report">
<?= sl_mxKpi('download', 'Downloads', sl_num($rp['totals']['ok']), 'in the period') ?>
<?= sl_mxKpi('shield', 'Refused attempts', sl_num($denied), $denied ? 'expired, revoked, wrong password' : 'none', $denied ? 'warn' : '') ?>
<?= sl_mxKpi('link', 'Share links', sl_num($rp['totals']['shares']), implode(' · ', array_filter(array_map(fn($k, $n) => $n ? $n . ' ' . strtolower(FS_TYPES[$k]) : '', array_keys($rp['types']), $rp['types'])))) ?>
<?= sl_mxKpi('activity', 'Attempts', sl_num($rp['totals']['attempts']), 'all outcomes') ?>
</section>
<?php if (array_sum($rp['days'])): $days = array_slice($rp['days'], -14, null, true); ?>
<section class="mx-card" style="padding:14px"><b style="font-size:13.5px">Downloads per day</b><div class="na-bars" style="margin-top:8px"><?php foreach ($days as $day => $n): ?><span><i style="height:<?= max(2, (int) round(80 * $n / $max)) ?>px" title="<?= h($day) ?>: <?= (int) $n ?>"></i><small><?= h(date('j', strtotime($day))) ?></small></span><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($rp['top']): ?>
<div class="mx-sec"><h2>Most downloaded</h2></div>
<section class="mx-card mx-list"><?php foreach ($rp['top'] as $name => $n): ?><?= sl_mxRow('file', (string) $name, '', '<b>' . sl_num($n) . '</b>') ?><?php endforeach; ?></section>
<?php endif; ?>
<?php endif; ?>
<form method="get" class="mx-srch" action="file_sharing.php"><input type="hidden" name="view" value="<?= h($view) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="hash" value="<?= h($f['hash']) ?>" placeholder="Link hash starts with…" aria-label="Hash" data-na-q></label></form>
<?php if ($isS): ?>
<div class="mx-seg" role="tablist" data-na-seg><?php foreach (['all' => 'All', 'active' => 'Active', 'expired' => 'Expired', 'used' => 'Limit reached', 'revoked' => 'Stopped'] as $k => $l): ?><button type="button" role="tab" class="<?= $k === 'all' ? 'on' : '' ?>" aria-selected="<?= $k === 'all' ? 'true' : 'false' ?>" data-na-f="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div>
<?php else: ?>
<div class="mx-seg" role="tablist" data-na-seg><button type="button" role="tab" class="on" aria-selected="true" data-na-f="all">All</button><button type="button" role="tab" aria-selected="false" data-na-f="ok">Downloaded</button><button type="button" role="tab" aria-selected="false" data-na-f="refused">Refused</button></div>
<?php endif; ?>
<div class="mx-sec"><h2><?= $isS ? 'Share links' : 'Download log' ?></h2><?php if (cdp_canExportData()): ?><a href="<?= h(sl_url(['export' => 'csv'])) ?>">Export CSV</a><?php endif; ?></div>
<?php if ($rows): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($rows, 0, 200) as $r): ?>
<?php if ($isS): $who = ($r['recipient_name'] ?: FS_TYPES[$r['type']]) . ' · ' . strtolower(FS_TYPES[$r['type']]); ?>
<div class="mx-row na-link" data-na-row data-f="<?= h($r['eff']) ?>"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['file_name']) ?></b><small><?= h($who) ?> · <?= h($r['sharer']) ?></small><small><?= $r['expires_at'] ? 'Until ' . h($dt($r['expires_at'])) : 'No expiry' ?><?= $r['password_hash'] ? ' · password set' : '' ?><?= $r['revoked_reason'] ? ' · ' . h($r['revoked_reason']) : '' ?></small><?php if ($r['can_edit']): ?><span class="na-la"><?php if ($r['eff'] === 'active'): ?><button type="button" class="mx-lnk na-lb" data-na-copy="<?= h(fs_shareUrl($r['hash'])) ?>">Copy link</button><?php endif; ?><?php if ($r['eff'] !== 'revoked'): ?><?= $editBtn($r) ?><form method="post" style="display:contents" data-sl-yes="Stop this link" data-sl-confirm="Stop this link? Nobody can open the file with it any more."><?= $csrf ?><input type="hidden" name="op" value="share_revoke"><?= $ret ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back_view" value="sharing"><input type="hidden" name="reason" value="Revoked from the phone"><button type="submit" class="mx-lnk na-lb na-rev">Stop this link</button></form><?php endif; ?><form method="post" style="display:contents" data-sl-yes="Delete link" data-sl-confirm="Delete this share? The link stops working now."><?= $csrf ?><input type="hidden" name="op" value="share_delete"><?= $ret ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back_view" value="sharing"><button type="submit" class="mx-lnk na-lb">Delete</button></form></span><?php endif; ?></span><span class="mx-rr"><?= fs_statusPill($r['eff']) ?><small><?= (int) $r['downloads'] ?><?= $r['download_limit'] !== null ? ' of ' . (int) $r['download_limit'] : '' ?></small></span></div>
<?php else: $ok = $r['outcome'] === 'ok'; ?>
<div class="mx-row" data-na-row data-f="<?= $ok ? 'ok' : 'refused' ?>"><span class="mx-li"><i class="ic i-<?= $ok ? ($r['type'] === 'public' ? 'globe' : 'download') : ($r['outcome'] === 'denied_password' ? 'lock' : 'ban') ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['file_name']) ?></b><small><?= h(FS_TYPES[$r['type']] ?? $r['type']) ?><?= !$isR && $r['browser'] ? ' · ' . h($r['browser']) : '' ?> · <?= h(preg_replace('/(\d+\.\d+)\.\d+\.\d+/', '$1.x.x', (string) $r['ip'])) ?></small><?php if (!$ok): ?><small><?= h(FS_OUTCOMES[$r['outcome']] ?? $r['outcome']) ?></small><?php endif; ?></span><span class="mx-rr"><?= sl_pill($ok ? 'Downloaded' : 'Refused', $ok ? 'delivered' : 'overdue') ?><small><?= h(sl_date($r['at'], 'j M H:i')) ?></small></span></div>
<?php endif; ?>
<?php endforeach; ?>
</section>
<?php if (count($rows) > 200): ?><p class="mx-note">Showing the newest 200 of <?= sl_num(count($rows)) ?>. Export the CSV for everything.</p><?php endif; ?>
<div data-na-empty hidden><?= sl_mxEmpty('search', 'Nothing matches') ?></div>
<?php else: ?><?= sl_mxEmpty($isS ? 'link' : 'download', $isS ? 'No share links yet' : 'No download attempts yet', $f['hash'] || $f['from'] || $f['to'] ? 'Nothing matches these filters.' : '') ?><?php endif; ?>
</main>
<?php return; endif; ?>

<?php /* settings */ $tab = $d['tab']; $st = $d['settings']; $p = $d['post'] ?: $st; ?>
<?= sl_phoneTop('File sharing settings', $tab === 'general' ? 'General' : 'Permissions', ['back' => 'file_sharing.php?view=manager']) ?>
<main class="mx-body">
<?= $banner ?>
<?= $seg ?>
<nav class="mx-seg" aria-label="Settings"><a class="<?= $tab === 'general' ? 'on' : '' ?>" href="file_sharing.php?view=settings&amp;tab=general">General</a><a class="<?= $tab === 'configuration' ? 'on' : '' ?>" href="file_sharing.php?view=settings&amp;tab=configuration">Permissions</a></nav>
<?php if ($tab === 'general'): ?>
<form method="post" class="na-form" style="display:contents"><?= $csrf ?><input type="hidden" name="op" value="settings"><input type="hidden" name="back_view" value="settings">
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>Max size per upload (MB)</small><input class="mx-inp" type="number" name="max_upload_mb" min="1" max="2048" required value="<?= h($p['max_upload_mb'] ?? 25) ?>"></label><label class="mx-f"><small>Storage period (months)</small><input class="mx-inp" type="number" name="storage_months" min="1" max="120" required value="<?= h($p['storage_months'] ?? 12) ?>"></label></div>
<label class="mx-f"><small>Public folder administrator</small><select class="mx-inp" name="public_admin"><option value="">Administrators only</option><?php foreach ($d['staffList'] as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($p['public_admin'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Hidden files (extensions)</small><input class="mx-inp" name="hidden_ext" maxlength="500" value="<?= h($p['hidden_ext'] ?? '') ?>" placeholder="e.g. tmp, bak, log"></label>
<p class="mx-note" style="margin:0">Stored now: <?= sl_num($d['storage']['n']) ?> versions · <?= h(fs_size($d['storage']['bytes'])) ?></p>
</section>
<div class="mx-btns"><button class="mx-btn" type="submit">Save settings</button></div>
</form>
<form method="post" class="mx-btns"><?= $csrf ?><input type="hidden" name="op" value="purge"><input type="hidden" name="back_view" value="settings"><button class="mx-btn sec" type="submit"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Run clean-up now</button></form>
<?php else: ?>
<div class="mx-sec"><h2>Who may use File Sharing</h2></div>
<?php if ($d['perms']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['perms'] as $pm): $can = array_keys(array_filter(['view' => $pm['can_view'], 'upload' => $pm['can_upload'], 'delete' => $pm['can_delete'], 'download' => $pm['can_download']])); ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= ['staff' => 'user', 'customer' => 'users', 'role' => 'shield'][$pm['subject_type']] ?? 'user' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($pm['subject_name'] ?: '#' . $pm['subject_id']) ?></b><small><?= h(ucfirst($pm['subject_type'])) ?> · <?= h($can ? implode(', ', $can) : 'nothing') ?><?= $pm['min_size_kb'] !== null ? ' · min ' . (int) $pm['min_size_kb'] . ' KB' : '' ?><?= $pm['max_size_mb'] !== null ? ' · max ' . (int) $pm['max_size_mb'] . ' MB' : '' ?></small></span><span class="mx-rr"><form method="post" data-sl-yes="Remove" data-sl-confirm="Remove this permission? These people lose what it allowed."><?= $csrf ?><input type="hidden" name="op" value="perm_delete"><input type="hidden" name="id" value="<?= (int) $pm['id'] ?>"><input type="hidden" name="back_view" value="settings"><button type="submit" class="mx-lnk na-lb na-rev">Remove</button></form></span></div>
<?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('shield', 'No permission rows yet', 'Administrators and people with the file_sharing permission manage everything; add rows to let others use File Sharing.') ?><?php endif; ?>
<div class="mx-sec"><h2>Add a permission</h2></div>
<form method="post" class="na-form" style="display:contents" data-fs-perm><?= $csrf ?><input type="hidden" name="op" value="perm_add"><input type="hidden" name="back_view" value="settings">
<section class="mx-card mx-form">
<label class="mx-f"><small>For</small><input type="hidden" name="subject_type" value="staff" id="fs-subj"><div class="mx-fseg" data-mx-pick="#fs-subj" role="group" aria-label="For"><button type="button" data-value="staff" class="on" aria-pressed="true">A staff member</button><button type="button" data-value="role" aria-pressed="false">A role</button><button type="button" data-value="customer" aria-pressed="false">A customer</button></div></label>
<label class="mx-f" data-fs-for="staff"><small>Staff member</small><select class="mx-inp" name="subject_staff"><option value="">Choose</option><?php foreach ($d['staffList'] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<label class="mx-f" data-fs-for="role" hidden><small>Role</small><select class="mx-inp" name="subject_role"><option value="">Choose</option><?php foreach ($d['roles'] as $rid => $nm): ?><option value="<?= (int) $rid ?>"><?= h($nm) ?></option><?php endforeach; ?></select></label>
<label class="mx-f" data-fs-for="customer" hidden><small>Customer</small><select class="mx-inp" name="subject_customer"><option value="">Choose</option><?php foreach ($d['customers'] as $u): ?><option value="<?= (int) $u['id'] ?>"><?= h($u['name']) ?></option><?php endforeach; ?></select></label>
<div class="na-chips" style="padding:4px 0"><?php foreach (['can_view' => ['Can view', true], 'can_upload' => ['Can upload', false], 'can_delete' => ['Can delete', false], 'can_download' => ['Can download', false]] as $k => [$l, $on]): ?><label class="na-chk"><input type="checkbox" name="<?= $k ?>" value="1" <?= $on ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?></div>
<div class="mx-two"><label class="mx-f"><small>Min file size (KB)</small><input class="mx-inp" type="number" name="min_size_kb" min="0" placeholder="None"></label><label class="mx-f"><small>Max file size (MB)</small><input class="mx-inp" type="number" name="max_size_mb" min="1" placeholder="Global limit"></label></div>
</section>
<div class="mx-btns"><button class="mx-btn" type="submit"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add permission</button></div>
</form>
<script>(function(){var f=document.querySelector('[data-fs-perm]');if(!f)return;var t=f.querySelector('#fs-subj');function d(){f.querySelectorAll('[data-fs-for]').forEach(function(n){n.hidden=n.getAttribute('data-fs-for')!==t.value;});}t.addEventListener('change',d);d();})();</script>
<?php endif; ?>
</main>
