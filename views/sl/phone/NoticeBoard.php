<?php
/**
 * M-Notice: Notice board on a phone (notice_board.php). Same $d as the web view (mode list | view | new, rows,
 * depts, manage, readers…). The list is the web page's search (?q, ?from, ?to) with client-side segments; the add
 * form posts the same fields as the web form (audience, heading, role_id, recipients[], body, file, send, to_chat).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/helpers/notice_board.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$mode = $d['mode'] ?? 'list';
$manage = !empty($d['manage']);
$post = $d['post'] ?? [];
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?php if ($mode === 'view'): $n = $d['n']; ?>
<?= sl_phoneTop('Notice', h(sl_date($n['created_at'], 'j M Y')), ['back' => 'notice_board.php'], na_more([], false)) ?>
<main class="mx-body">
<?php if ($d['flash'] ?? ''): ?><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<section class="mx-card na-note">
<small class="na-meta"><?= h(sl_date($n['created_at'], 'l j M Y, H:i')) ?> · by <?= h($n['author'] ?: 'Admin') ?> · <?= h($d['to']) ?></small>
<h3><?= h($n['heading']) ?></h3>
<div class="na-rich"><?= $n['body'] !== '' ? $n['body'] : '<p class="mx-note">No details.</p>' ?></div>
<?php if ($n['file_name']): ?><a class="na-file" href="notice_board.php?file=<?= (int) $n['id'] ?>" target="_blank" rel="noopener"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($n['file_name']) ?></b><small>Open attachment<?= !empty($n['file_size']) ? ' · ' . h(sl_num((int) $n['file_size'] / 1024)) . ' KB' : '' ?></small></span></a><?php endif; ?>
<?php if ($manage): $pct = $d['targetN'] ? (int) round(100 * $d['readN'] / $d['targetN']) : 0; ?>
<div class="na-seen"><div><b>Seen by <?= (int) $d['readN'] ?> of <?= (int) $d['targetN'] ?></b><small>Delivered in the app, WhatsApp and e-mail as each person has set</small></div><span class="mx-trk"><i style="width:<?= $pct ?>%"></i></span></div>
<?php if ($d['readers']): ?><ul class="na-readers"><?php foreach ($d['readers'] as $r): ?><li><span class="mx-ava na-avs"<?= $r['avatar'] ? ' style="background-image:url(\'' . h($r['avatar']) . '\');background-size:cover"' : '' ?>><?= $r['avatar'] ? '' : h(sl_initials($r['name'])) ?></span><span><?= h($r['name']) ?></span><small><?= h(sl_ago($r['at'])) ?></small></li><?php endforeach; ?></ul>
<?php else: ?><p class="mx-note">Nobody has opened it yet.</p><?php endif; ?>
<?php endif; ?>
</section>
<?php if ($manage): ?>
<form method="post" class="mx-btns" data-sl-yes="Delete notice" data-sl-confirm="Delete this notice? People no longer see it. This cannot be undone."><?= $csrf ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button type="submit" class="mx-btn bad"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete notice</button></form>
<?php endif; ?>
</main>
<?php return; endif; ?>

<?php if ($mode === 'new'): $aud = ($post['audience'] ?? 'staff') === 'clients' ? 'clients' : 'staff'; $picked = array_map('intval', (array) ($post['recipients'] ?? [])); ?>
<?= sl_phoneTop('Add new notice', '', ['back' => 'notice_board.php']) ?>
<main class="mx-body">
<?php if ($d['error'] ?? ''): ?><div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="na-form" data-nb-phone style="display:contents">
<?= $csrf ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Who is it for</small><input type="hidden" name="audience" value="<?= h($aud) ?>" id="nb-aud"><div class="mx-fseg" data-mx-pick="#nb-aud" role="group" aria-label="Who is it for"><button type="button" data-value="staff" class="<?= $aud === 'staff' ? 'on' : '' ?>" aria-pressed="<?= $aud === 'staff' ? 'true' : 'false' ?>">To employees</button><button type="button" data-value="clients" class="<?= $aud === 'clients' ? 'on' : '' ?>" aria-pressed="<?= $aud === 'clients' ? 'true' : 'false' ?>">To clients</button></div></label>
<label class="mx-f"><small>Notice heading *</small><input class="mx-inp" name="heading" maxlength="200" required value="<?= h($post['heading'] ?? '') ?>" placeholder="What is it about?"></label>
<label class="mx-f" data-nb-staff><small>Department</small><select class="mx-inp" name="role_id" data-nb-dept><option value="">All departments</option><?php foreach ($d['depts'] as $id => $nm): ?><option value="<?= (int) $id ?>" <?= (int) ($post['role_id'] ?? 0) === (int) $id ? 'selected' : '' ?>><?= h($nm) ?></option><?php endforeach; ?></select></label>
<div class="mx-f" data-na-scope><small data-nb-pick-label><?= $aud === 'clients' ? 'Select clients' : 'Select employees' ?></small><small class="mx-fh" data-nb-none>Everyone — or tick people below</small>
<div class="na-pick" data-nb-chips></div>
<input class="mx-inp" type="search" data-na-q placeholder="Search names" aria-label="Search people" autocomplete="off" >
<div class="na-plist">
<?php foreach (['staff' => $d['staff'] ?? [], 'clients' => $d['clients'] ?? []] as $grp => $list): foreach ($list as $p): ?>
<label class="mx-row" data-na-row data-nb-grp="<?= $grp ?>" data-nb-dept-of="<?= (int) ($p['dept'] ?? 0) ?>" <?= $grp !== $aud ? 'hidden' : '' ?>><input type="checkbox" name="recipients[]" value="<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $picked, true) ? 'checked' : '' ?>><span class="mx-rm"><b><?= h($p['name']) ?></b></span></label>
<?php endforeach; endforeach; ?>
</div></div>
<div class="mx-f"><small id="nb-dl">Notice details</small><div class="na-ed"><div class="na-tb" role="toolbar" aria-label="Formatting"><?php foreach ([['h3', 'Heading', 'H'], ['bold', 'Bold', '<b>B</b>'], ['italic', 'Italic', '<i>I</i>'], ['underline', 'Underline', '<u>U</u>'], ['strikeThrough', 'Strikethrough', '<s>S</s>'], ['insertOrderedList', 'Numbered list', '1.'], ['insertUnorderedList', 'Bullet list', '&bull;'], ['removeFormat', 'Clear formatting', '<i class="ic ic-sm i-x" aria-hidden="true"></i>']] as [$c, $l, $t]): ?><button type="button" data-nb-cmd="<?= $c ?>" aria-label="<?= $l ?>"><?= $t ?></button><?php endforeach; ?></div><div class="na-area na-rich" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="nb-dl" data-nb-area><?= nb_clean((string) ($post['body'] ?? '')) ?></div></div><small class="mx-fh">What people need to know</small><textarea name="body" hidden data-nb-body></textarea></div>
<label class="na-drop"><i class="ic i-paperclip" aria-hidden="true"></i><span><b data-nb-file-t>Choose a file</b><small>PDF, image, Word, Excel, PowerPoint · up to 15 MB</small></span><input type="file" name="file" data-nb-file accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,.xls,.xlsx,.pptx,.txt,.csv,.zip" hidden></label>
</section>
<section class="mx-card mx-tgs">
<div class="mx-tg"><span class="mx-rm"><b>Also send by WhatsApp and e-mail</b><small>Each person's notification settings apply</small></span><input type="hidden" name="send" value="1" id="nb-send"><button type="button" class="mx-sw on" role="switch" aria-checked="true" aria-label="Also send by WhatsApp and e-mail" data-input="#nb-send"></button></div>
<div class="mx-tg" data-nb-staff><span class="mx-rm"><b>Post in Chat › Company announcements</b><small>When it is for all employees</small></span><input type="hidden" name="to_chat" value="1" id="nb-chat"><button type="button" class="mx-sw on" role="switch" aria-checked="true" aria-label="Post in Chat › Company announcements" data-input="#nb-chat"></button></div>
</section>
<div class="mx-btns"><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Publish notice</button><a class="mx-btn sec" href="notice_board.php">Cancel</a></div>
</form>
<script>
(function(){var f=document.querySelector('[data-nb-phone]');if(!f)return;var aud=f.querySelector('#nb-aud'),dept=f.querySelector('[data-nb-dept]');
function draw(){var a=aud.value,dv=Number(dept.value||0);f.querySelectorAll('[data-nb-staff]').forEach(function(n){n.hidden=a!=='staff';});f.querySelector('[data-nb-pick-label]').textContent=a==='staff'?'Select employees':'Select clients';
 f.querySelectorAll('[data-nb-grp]').forEach(function(r){var ok=r.getAttribute('data-nb-grp')===a&&(a!=='staff'||!dv||Number(r.getAttribute('data-nb-dept-of'))===dv);r.hidden=!ok;if(!ok)r.querySelector('input').checked=false;});chips();}
function chips(){var c=f.querySelector('[data-nb-chips]');c.replaceChildren();var n=0;f.querySelectorAll('[data-nb-grp] input:checked').forEach(function(i){n++;var s=document.createElement('span');s.textContent=i.parentNode.textContent.trim()+' ×';s.setAttribute('role','button');s.tabIndex=0;s.setAttribute('aria-label','Remove '+i.parentNode.textContent.trim());s.addEventListener('click',function(){i.checked=false;chips();});c.append(s);});f.querySelector('[data-nb-none]').hidden=n>0;c.hidden=n===0;}
aud.addEventListener('change',draw);dept.addEventListener('change',draw);f.addEventListener('change',function(e){if(e.target.matches('[data-nb-grp] input'))chips();});draw();
var file=f.querySelector('[data-nb-file]');file.addEventListener('change',function(){f.querySelector('[data-nb-file-t]').textContent=file.files[0]?file.files[0].name:'Choose a file';});
var area=f.querySelector('[data-nb-area]');
f.querySelectorAll('[data-nb-cmd]').forEach(function(b){b.addEventListener('mousedown',function(e){e.preventDefault();});b.addEventListener('click',function(){var c=b.getAttribute('data-nb-cmd');area.focus();if(c==='h3')document.execCommand('formatBlock',false,'h3');else{document.execCommand(c);if(c==='removeFormat')document.execCommand('formatBlock',false,'p');}});});
area.addEventListener('paste',function(e){e.preventDefault();document.execCommand('insertText',false,(e.clipboardData||window.clipboardData).getData('text'));});
f.addEventListener('submit',function(){f.querySelector('[data-nb-body]').value=area.textContent.trim()?area.innerHTML:'';});})();
</script>
</main>
<?php return; endif; ?>

<?php /* ---- list ---- */
$rows = $d['rows'];
$month = date('Y-m');
$thisMonth = count(array_filter($rows, fn($n) => substr((string) $n['created_at'], 0, 7) === $month));
$unread = count(array_filter($rows, fn($n) => empty($n['mine_read'])));
$hist = [];
for ($i = 7; $i >= 0; $i--) { $m = date('Y-m', strtotime(date('Y-m-01') . " -$i months")); $hist[] = count(array_filter($rows, fn($n) => substr((string) $n['created_at'], 0, 7) === $m)); }
$rates = []; $seen = $due = 0;
if ($manage) foreach (array_slice(array_values(array_filter($rows, fn($n) => $n['audience'] !== 'clients')), 0, 12) as $n) { // people it was for who opened it
    $tg = nb_targets($n);
    if (!$tg) continue;
    $rd = count(array_intersect($tg, array_map('intval', nb_q('SELECT user_id FROM cdb_notice_reads WHERE notice_id=?', [(int) $n['id']])->fetchAll(PDO::FETCH_COLUMN))));
    $seen += $rd; $due += count($tg); array_unshift($rates, round(100 * $rd / count($tg)));
}
$filtered = ($d['q'] !== '' || $d['from'] !== '' || $d['to'] !== '');
$actions = $manage ? sl_phoneIcon('plus', 'Add new notice', 'notice_board.php?new=1') . sl_phoneIcon('download', 'Export', sl_url(['export' => 'csv'])) : na_more([], false);
?>
<?= sl_phoneTop('Notice board', '', ['back' => 'menu.php'], $actions) ?>
<main class="mx-body" data-na-scope>
<?php if ($d['flash'] ?? ''): ?><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<section class="mx-k c2" aria-label="Notices">
<?= na_kpi('note', 'Notices this month', sl_num($thisMonth), $hist, count($rows) . ' in all') ?>
<?= $manage ? na_kpi('eye', 'Read rate', $due ? round(100 * $seen / $due) . '%' : '–', $rates, $due ? 'employees' : 'nothing sent to employees yet') : na_kpi('eye', 'Unread', sl_num($unread), [], $unread ? 'waiting for you' : 'all read') ?>
</section>
<form class="mx-srch" method="get" action="notice_board.php"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Search notices" placeholder="Search notices" data-na-q></label><?php if ($d['from'] !== ''): ?><input type="hidden" name="from" value="<?= h($d['from']) ?>"><?php endif; ?><?php if ($d['to'] !== ''): ?><input type="hidden" name="to" value="<?= h($d['to']) ?>"><?php endif; ?></form>
<div class="mx-seg" role="tablist" data-na-seg><button type="button" role="tab" aria-selected="true" class="on" data-na-f="all">All</button><button type="button" role="tab" aria-selected="false" data-na-f="staff">Employees</button><button type="button" role="tab" aria-selected="false" data-na-f="clients">Clients</button><button type="button" role="tab" aria-selected="false" data-na-f="unread">Unread<?= $unread ? ' ' . $unread : '' ?></button></div>
<div class="mx-sec"><h2>Notices</h2><?php if ($filtered): ?><a href="notice_board.php">Clear search</a><?php elseif ($manage): ?><a href="<?= h(sl_url(['export' => 'csv'])) ?>">Export</a><?php endif; ?></div>
<?php if ($rows): ?>
<section class="mx-card mx-list">
<?php foreach ($rows as $n): $f = ($n['audience'] === 'clients' ? 'clients' : 'staff') . (empty($n['mine_read']) ? ' unread' : ''); ?>
<a class="mx-row na-nrow" href="notice_board.php?id=<?= (int) $n['id'] ?>" data-na-row data-f="<?= h($f) ?>"><span class="mx-rm"><b><?= empty($n['mine_read']) ? '<i class="na-dot" aria-label="Unread"></i>' : '' ?><?= h($n['heading']) ?><?= $n['file_name'] ? '<i class="ic ic-sm na-clip i-paperclip" aria-hidden="true"></i>' : '' ?></b><small><?= h(mb_strimwidth(nb_text($n['body']), 0, 90, '…')) ?></small><span class="na-nm"><?= sl_pill(nb_toLabel($n, $d['depts']), $n['audience'] === 'clients' ? 'onway' : 'delivered') ?><small><?= h(sl_date($n['created_at'], 'j M Y')) ?><?= $manage ? ' · read by ' . sl_num((int) $n['reads_n']) : '' ?></small></span></span></a>
<?php endforeach; ?>
</section>
<div data-na-empty hidden><?= sl_mxEmpty('note', 'No notice matches', 'Try another word or segment.') ?></div>
<?php else: ?>
<?= sl_mxEmpty('note', $filtered ? 'No notices match this search' : 'No notices yet', $filtered ? '' : ($manage ? 'Tap + to add the first notice.' : 'Notices for you appear here.'), $filtered ? 'Clear search' : '', $filtered ? 'notice_board.php' : '') ?>
<?php endif; ?>
<?php if ($manage): ?>
<div class="mx-btns"><a class="mx-btn" href="notice_board.php?new=1"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add new notice</a></div>
<?php endif; ?>
</main>
