<?php
/** M-FileAccess: who can open one file. $d = sl_fileAccessData(). Links are made and changed with file_sharing.php's own ops. */
require_once __DIR__ . '/_na_more.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$f = $d['file'];
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$day = fn($x) => $x ? sl_date($x, 'j M Y') : '';
$live = array_filter($d['shares'], fn($s) => $s['eff'] === 'active');
$who = fn($s) => ['public' => 'Anyone with the link', 'email' => ($s['recipient_name'] ?: 'E-mail'), 'customer' => ($s['recipient_name'] ?: 'Customer'), 'staff' => ($s['recipient_name'] ?: 'Staff member')][$s['type']] ?? $s['type'];
$kind = ['public' => 'public link', 'email' => 'e-mail', 'customer' => 'customer', 'staff' => 'staff'];
$quick = ['' => 'Never', date('Y-m-d', strtotime('+1 day')) => '1 day', date('Y-m-d', strtotime('+7 days')) => '7 days', date('Y-m-d', strtotime('+30 days')) => '30 days'];
$more = [$d['canDownload'] && $f['vid'] ? ['icon' => 'download', 'label' => 'Download the file', 'href' => 'file_sharing.php?get=' . (int) $f['vid']] : null, ['icon' => 'folder', 'label' => 'Open in File sharing', 'href' => $d['back']]];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Who can open it', '', ['back' => $d['back']], na_more(array_values(array_filter($more)), false)) ?>
<main class="mx-body">
<section class="mx-card mx-list n-wrap"><div class="mx-row"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($f['name']) ?></b><small><?= h(implode(' · ', array_filter([$f['size'] ? fs_size($f['size']) : '', $d['mine'] ? 'yours' : $d['owner'], $f['uploaded_at'] ? sl_date($f['uploaded_at'], 'j M Y') : '', 'version ' . (int) $f['version_no']]))) ?></small></span></div></section>

<?= sl_mxSec('Your team', $d['canSettings'] ? 'Change' : '', $d['canSettings'] ? 'file_sharing.php?view=settings&tab=configuration' : '') ?>
<section class="mx-card mx-list n-wrap">
<div class="mx-row"><span class="mx-li"><i class="ic i-user" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['owner']) ?></b><small><?= $d['mine'] ? 'You own this file' : 'Owns this file' ?></small></span></div>
<?php foreach ($d['roles'] as $r): ?><div class="mx-row"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= sl_num($r['n']) ?> <?= $r['n'] === 1 ? 'person' : 'people' ?> · manage every file</small></span></div><?php endforeach; ?>
<?php foreach ($d['rows'] as $r): ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $r['role'] ? 'users' : 'user' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= ($r['role'] ? sl_num($r['n']) . ' ' . ($r['n'] === 1 ? 'person' : 'people') . ' · ' : '') . 'can ' . h(implode(', ', $r['can'])) ?></small></span></div><?php endforeach; ?>
</section>
<p class="mx-note">Team access is the same for every file. <?= $d['canSettings'] ? 'Change it for a role or a person in File sharing settings.' : 'An administrator sets it.' ?></p>

<div class="mx-sec"><h2>Links to this file</h2><small><?= count($live) ?> on</small></div>
<?php if (!$d['shares']): ?><?= sl_mxEmpty('link', 'No links yet', 'Only your team can open this file.') ?><?php else: ?>
<section class="mx-card mx-list n-wrap">
<?php foreach ($d['shares'] as $s): $on = $s['eff'] === 'active'; $ed = $s['can_edit'] && $s['eff'] !== 'revoked';
    $sub = $s['eff'] === 'revoked' ? 'Turned off ' . $day($s['revoked_at']) : ((int) $s['downloads'] ? 'Opened ' . sl_num($s['downloads']) . ($s['download_limit'] !== null ? ' of ' . sl_num($s['download_limit']) : '') . ((int) $s['downloads'] === 1 && $s['download_limit'] === null ? ' time' : ' times') . ($s['last_at'] ? ' · last ' . sl_date($s['last_at'], 'j M, H:i') : '') : 'Not opened yet');
    $sub2 = $s['eff'] === 'revoked' ? '' : ($s['expires_at'] ? ($on ? 'Works until ' : 'Ended ') . $day($s['expires_at']) : 'No end date') . ($s['password_hash'] ? ' · password' : '');
    $in = '<span class="mx-li"><i class="ic i-' . ($s['type'] === 'public' ? 'globe' : ($s['type'] === 'email' ? 'mail' : 'link')) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($who($s)) . '</b><small>' . h(ucfirst($kind[$s['type']] ?? '') . ' · ' . $sub) . '</small>' . ($sub2 !== '' ? '<small>' . h($sub2) . '</small>' : '') . '</span><span class="mx-rr">' . ($on ? sl_pill('On', 'delivered') : ($s['eff'] === 'revoked' ? sl_pill('Off', 'overdue') : fs_statusPill($s['eff']))) . '</span>';
    if (!$ed) { echo '<div class="mx-row">' . $in . '</div>'; continue; }
    $sid = 'fa-' . (int) $s['id'];
    echo '<button type="button" class="mx-row" data-sheet="' . $sid . '" aria-haspopup="dialog">' . $in . '</button>';
    sl_phoneSheet($sid, $who($s), '<form class="v2-shb" data-fs-post action="file_sharing.php" method="post">' . $csrf . '<input type="hidden" name="op" value="share_update"><input type="hidden" name="id" value="' . (int) $s['id'] . '">'
        . ($on ? '<button type="button" class="mx-btn sec" data-na-copy="' . h(fs_shareUrl($s['hash'])) . '"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy link</button>' : '')
        . '<label class="mx-f"><small>Link stops working (empty = never)</small><input class="mx-in" type="date" name="expires_at" min="' . date('Y-m-d') . '" value="' . h(substr((string) $s['expires_at'], 0, 10)) . '"></label>'
        . '<label class="mx-f"><small>How many times it can be opened (empty = no limit)</small><input class="mx-in" type="number" inputmode="numeric" name="download_limit" min="1" step="1" value="' . h((string) $s['download_limit']) . '"></label>'
        . '<label class="mx-f"><small>' . ($s['password_hash'] ? 'New password (empty = keep the one it has)' : 'Password (optional)') . '</small><input class="mx-in" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password"></label>'
        . ($s['password_hash'] ? '<label class="mx-row"><input type="checkbox" name="clear_password" value="1" class="n-box"><span class="mx-rm"><b>Take the password off</b></span></label>' : '')
        . '<div class="mx-btns"><button type="submit" class="mx-btn">Save access</button>' . ($on ? '<button type="button" class="mx-btn bad" data-fs-off="' . (int) $s['id'] . '">Turn the link off</button>' : '') . '</div></form>');
endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['canShare']):
    $opt = fn(array $rows) => implode('', array_map(fn($u) => '<option value="' . $u['id'] . '">' . h($u['name']) . '</option>', $rows));
    sl_phoneSheet('fa-new', 'New link', '<form class="v2-shb" data-fs-post data-fs-new action="file_sharing.php" method="post">' . $csrf . '<input type="hidden" name="op" value="share_create"><input type="hidden" name="id" value="' . (int) $f['id'] . '"><input type="hidden" name="type" id="fa-type" value="customer"><input type="hidden" name="expires_at" id="fa-exp" value="' . date('Y-m-d', strtotime('+7 days')) . '">'
        . '<div class="mx-f"><small id="fa-l1">Who is it for</small><div class="mx-fseg" role="group" aria-labelledby="fa-l1" data-mx-pick="#fa-type"><button type="button" class="on" data-value="customer" aria-pressed="true">A customer</button><button type="button" data-value="staff" aria-pressed="false">Staff</button><button type="button" data-value="email" aria-pressed="false">E-mail</button><button type="button" data-value="public" aria-pressed="false">Anyone</button></div></div>'
        . '<label class="mx-f" data-for="customer"><small>Customer</small><select class="mx-in mx-inp" name="recipient_customer"><option value="">Choose</option>' . $opt($d['customers']) . '</select></label>'
        . '<label class="mx-f" data-for="staff" hidden><small>Staff member</small><select class="mx-in mx-inp" name="recipient_staff"><option value="">Choose</option>' . $opt($d['staff']) . '</select></label>'
        . '<label class="mx-f" data-for="email" hidden><small>E-mail address</small><input class="mx-in" type="email" name="recipient_email" autocomplete="off"></label>'
        . '<p class="mx-note" data-for="public" hidden>Anyone who has the link can open the file, without signing in.</p>'
        . '<div class="mx-f"><small id="fa-l2">Link stops working after</small><div class="mx-fseg" role="group" aria-labelledby="fa-l2" data-mx-pick="#fa-exp">' . implode('', array_map(fn($v, $l) => '<button type="button" data-value="' . h((string) $v) . '"' . ($l === '7 days' ? ' class="on"' : '') . ' aria-pressed="' . ($l === '7 days' ? 'true' : 'false') . '">' . $l . '</button>', array_keys($quick), $quick)) . '</div></div>'
        . '<label class="mx-f"><small>How many times it can be opened (optional)</small><input class="mx-in" type="number" inputmode="numeric" name="download_limit" min="1" step="1"></label>'
        . '<label class="mx-f"><small>Password (optional)</small><input class="mx-in" type="password" name="password" minlength="4" maxlength="128" autocomplete="new-password"></label>'
        . '<p class="mx-note">Nobody is told. Copy the link from the list and send it yourself.</p><button type="submit" class="mx-btn">Make the link</button></form>'); ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="fa-new" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New link</button></div>
<?php endif; ?>
</main>
<form id="fa-off" hidden><?= $csrf ?><input type="hidden" name="op" value="share_revoke"><input type="hidden" name="id" value=""><input type="hidden" name="reason" value="Turned off from the phone"></form>
