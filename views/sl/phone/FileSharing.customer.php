<?php
/**
 * M-CFiles "Shared files" (file_sharing.php?view=mine for a customer, view FileSharing).
 * $d from the controller: rows (shares to this customer: file_name, size, sharer, created_at, expires_at,
 * downloads, download_limit, has_pw, eff active|used|expired|revoked, hash), canDownload. Downloads go through share.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Menu';
$rows = (array) ($d['rows'] ?? []);
$active = count(array_filter($rows, fn($r) => $r['eff'] === 'active'));
$pill = ['active' => ['delivered', 'Active'], 'used' => ['plain', 'Used'], 'expired' => ['overdue', 'Expired'], 'revoked' => ['overdue', 'Revoked']];
$icon = fn(string $n): string => preg_match('/\.(jpe?g|png|gif|webp|zip|heic)$/i', $n) ? 'i-image' : 'i-file';
?>
<?= sl_phoneTop('Shared files', '', ['back' => sl_route('MyAccount')], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_mxKpi('folder', 'Shared with you', sl_num(count($rows)), 'File' . (count($rows) === 1 ? '' : 's')) ?>
<?= sl_mxKpi('download', 'Can download', sl_num($active), 'Active link' . ($active === 1 ? '' : 's'), $active > 0 ? 'up' : '') ?>
</section>
<p class="mx-note">Files our team has shared with you. Each link follows the rules the sender set: expiry, number of downloads, password.</p>
<?php if ($rows): ?>
<section class="mx-card mx-list">
<?php foreach ($rows as $r): [$pc, $pl] = $pill[$r['eff']] ?? ['plain', ucfirst((string) $r['eff'])]; $can = $r['eff'] === 'active' && !empty($d['canDownload']); ?>
<div class="nd-f"><div class="nd-fh"><span class="mx-li"><i class="ic <?= h($icon((string) $r['file_name'])) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['file_name']) ?></b><small><?= h(implode(' · ', array_filter([$r['size'] ? fs_size($r['size']) : '', $r['sharer'] ? 'shared by ' . $r['sharer'] : '', sl_date($r['created_at'], 'j M Y')]))) ?></small></span><span class="sl-pill <?= h($pc) ?>"><?= h($pl) ?></span></div>
<div class="nd-fm"><span><i class="ic ic-sm i-clock" aria-hidden="true"></i> Available until <b><?= $r['expires_at'] ? h(sl_date($r['expires_at'], 'j M Y, H:i')) : 'No expiry' ?></b></span><span><i class="ic ic-sm i-download" aria-hidden="true"></i> Downloads <b><?= (int) $r['downloads'] ?><?= $r['download_limit'] !== null ? ' / ' . (int) $r['download_limit'] : '' ?></b></span><?php if ($can): ?><a class="nd-dl" href="share.php?h=<?= h($r['hash']) ?><?= $r['has_pw'] ? '' : '&amp;dl=1' ?>"><i class="ic ic-sm i-<?= $r['has_pw'] ? 'lock' : 'download' ?>" aria-hidden="true"></i><?= $r['has_pw'] ? 'Password' : 'Download' ?></a><?php endif; ?></div></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('folder', 'Nothing shared with you yet', 'Invoices, photos and documents our team shares with you appear here.') ?>
<?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>A used or expired link cannot be opened again. Ask support for a new one.</span></div>
<div class="mx-btns"><a class="mx-btn" href="support.php"><i class="ic ic-sm i-message" aria-hidden="true"></i>Ask for a new link</a><a class="mx-btn sec" href="<?= h(sl_route('MyAccount')) ?>">My account</a></div>
<?php include __DIR__ . '/_cust_more.php'; ?>
</main>
