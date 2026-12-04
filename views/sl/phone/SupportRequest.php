<?php
/**
 * M-CTicket "Request #ref" (support.php?t=ID): one of this customer's requests with its public messages and
 * attachments (views/sl/data/support_customer.php, sl_scTicketData). Reply and attach post ticket_reply, the
 * stars post rate — both to ajax/support/customer_ajax.php; the page reloads after a reply.
 */
$t = (array) ($d['ticket'] ?? []);
$id = (int) ($t['id'] ?? 0);
$msgs = (array) ($t['messages'] ?? []);
$slPhone['nav'] = 'none';
$cmShare = 'Support request #' . (string) ($t['ref'] ?? '');
$who = $t['assignee'] !== '' ? $t['assignee'] : 'our team';
$sub = $t['category'] . ' · ' . strtolower((string) $t['status']);
$opened = 'Opened ' . $t['created'] . ($t['solved'] ? ' · solved' : ($t['assignee'] !== '' ? ' · ' . $t['assignee'] . ' is on it' : ' · a person picks it up'));
$fileIcon = fn(string $mime) => strpos($mime, 'image/') === 0 ? 'Photo' : (strpos($mime, 'pdf') !== false ? 'PDF' : 'File');
$kb = fn(int $n) => $n > 1048576 ? number_format($n / 1048576, 1) . ' MB' : max(1, (int) round($n / 1024)) . ' KB';
?>
<?= sl_phoneTop('Request #' . $t['ref'], $sub, ['back' => 'support.php?view=requests'], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body" id="tk-scroll">
<section class="b3-cd b3-tkt"><div class="b3-tkh"><span class="b3-st <?= h($t['cls']) ?>"><?= h($t['status']) ?></span><span class="b3-st"><?= h($t['category']) ?></span><?php if ($t['about'] !== ''): ?><?php $lk = $t['links'][0]; ?><a class="mono" href="<?= h($lk['url'] ?? '#') ?>"><?= h($t['about']) ?></a><?php endif; ?></div>
<b><?= h($t['subject']) ?></b><small><?= h($opened) ?></small></section>
<?php if (!$msgs): ?>
<?= sl_mxEmpty('message', 'No messages yet', 'Your request is in the queue. Add anything that helps below.') ?>
<?php else: ?>
<section class="mx-chat">
<?php foreach ($msgs as $m): ?>
<div class="mx-msg <?= $m['mine'] ? 'me' : 'ai' ?>"><?php if (!$m['mine']): ?><small class="b3-bn"><?= h($m['author']) ?></small><?php endif; ?><?php if (trim($m['body']) !== ''): ?><p><?= nl2br(h($m['body'])) ?></p><?php endif; ?>
<?php foreach ($m['files'] as $f): ?><a class="b3-att" href="<?= h('ajax/support/file.php?t=' . urlencode((string) $f['token'])) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-paperclip" aria-hidden="true"></i><span><?= h($f['name']) ?></span><small><?= h($fileIcon((string) ($f['mime'] ?? '')) . ' · ' . $kb((int) ($f['size'] ?? 0))) ?></small></a><?php endforeach; ?>
<small><?= h($m['at']) ?></small></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!empty($t['canRate'])): ?>
<section class="b3-rate" id="tk-rate"><b>Rate this help</b><small>How did <?= h($who) ?> do?</small><div class="b3-stars" role="radiogroup" aria-label="Rate this help 1 to 5"><?php for ($i = 1; $i <= 5; $i++): ?><button type="button" role="radio" aria-checked="false" aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>" data-star="<?= $i ?>"><i class="ic i-star" aria-hidden="true"></i></button><?php endfor; ?></div>
<div class="b3-row2"><button type="button" class="b3-gh" data-tk-reopen>Still need help</button><button type="button" class="b3-cta" data-tk-rate-send disabled><i class="ic ic-sm i-check" aria-hidden="true"></i>This solved it</button></div></section>
<?php elseif ($t['rating'] !== null): ?>
<section class="b3-rate"><b>Thanks for rating</b><small>You gave this request <?= (int) $t['rating'] ?> of 5 stars</small></section>
<?php endif; ?>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
<div class="mx-foot"><?php if (!empty($t['closed'])): ?><div class="mx-comp"><span>This request is closed. <a href="support.php?view=new">Open a new one</a> and mention #<?= h($t['ref']) ?>.</span></div><?php else: ?>
<form class="mx-comp" id="tk-reply"><label class="mx-ib" aria-label="Attach"><i class="ic i-paperclip" aria-hidden="true"></i><input type="file" accept="image/*,.pdf" hidden id="tk-file"></label><input class="mx-in" style="flex:1;min-width:0;border:0;background:transparent;font:inherit" name="message" placeholder="Reply to <?= h($who) ?>" autocomplete="off" aria-label="Your reply" id="tk-text"><button class="mx-send" type="submit" aria-label="Send"><i class="ic i-send" aria-hidden="true"></i></button></form><?php endif; ?></div>
<script>
(function () {
  var EP = 'ajax/support/customer_ajax.php', ID = <?= $id ?>, token = '', busy = false;
  function toast(m, bad) { if (window.SL && SL.toast) SL.toast(m, bad); else alert(m); }
  var sc = document.getElementById('tk-scroll'); if (sc) { var chat = sc.querySelector('.mx-chat'); if (chat) chat.lastElementChild && chat.lastElementChild.scrollIntoView({ block: 'nearest' }); }
  var form = document.getElementById('tk-reply'), file = document.getElementById('tk-file'), text = document.getElementById('tk-text');
  if (file) file.addEventListener('change', function () {
    var f = file.files[0]; if (!f) return;
    if (f.size > 8 * 1048576) { toast('That file is over 8 MB.', true); file.value = ''; return; }
    var fd = new FormData(); fd.append('action', 'upload'); fd.append('file', f); busy = true;
    SL.post(EP, fd).then(function (j) { busy = false; if (j && j.ok && j.file) { token = j.file.token; text.placeholder = 'Attached: ' + f.name; toast('File attached. Add a message and send.'); } else toast((j && j.error) || 'Upload failed.', true); })
      .catch(function (e) { busy = false; toast(e.message, true); });
  });
  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    var msg = text.value.trim();
    if (!msg && !token) { toast('Type a message first.', true); return; }
    if (busy) { toast('Wait for the upload to finish.', true); return; }
    var fd = new FormData(); fd.append('action', 'ticket_reply'); fd.append('id', ID); fd.append('message', msg || 'See the attached file.'); if (token) fd.append('files[]', token);
    SL.post(EP, fd).then(function (j) { if (j && j.ok) location.reload(); else toast((j && j.error) || 'Could not send.', true); }).catch(function (er) { toast(er.message, true); });
  });
  var rate = document.getElementById('tk-rate'), score = 0;
  if (rate) {
    rate.addEventListener('click', function (e) {
      var s = e.target.closest('[data-star]');
      if (s) { score = +s.getAttribute('data-star'); rate.querySelectorAll('[data-star]').forEach(function (b) { var on = +b.getAttribute('data-star') <= score; b.classList.toggle('on', on); b.setAttribute('aria-checked', +b.getAttribute('data-star') === score ? 'true' : 'false'); }); rate.querySelector('[data-tk-rate-send]').disabled = false; return; }
      if (e.target.closest('[data-tk-rate-send]')) {
        SL.post(EP, { action: 'rate', id: ID, score: score }).then(function (j) { if (j && j.ok) { toast('Thank you for rating.'); location.reload(); } else toast((j && j.error) || 'Could not save.', true); });
      }
      if (e.target.closest('[data-tk-reopen]') && text) { text.focus(); text.placeholder = 'Tell us what is still wrong'; }
    });
  }
})();
</script>
