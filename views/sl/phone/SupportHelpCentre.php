<?php
/**
 * M-CHelp "Help centre" (support.php?view=help): published help articles for customers from cdb_cs_kb
 * (views/sl/data/support_customer.php, sl_scHelpData). Search is a plain GET (?q=); "Was this helpful?"
 * posts kb_vote to ajax/support/customer_ajax.php. Chat stays on support.php (M-CSupport).
 */
$hp = (array) ($d['help'] ?? []);
$q = (string) ($hp['q'] ?? '');
$hits = (array) ($hp['hits'] ?? []);
$popular = (array) ($hp['popular'] ?? []);
$cats = (array) ($hp['categories'] ?? []);
$read = $hp['read'] ?? fn($a) => '1 min read';
$hours = trim((string) ($d['cfg']['hours'] ?? ''));
$catIcon = function (string $c): string {
    $c = strtolower($c);
    foreach (['storage' => 'clock', 'invoice' => 'receipt', 'bill' => 'receipt', 'pay' => 'receipt', 'warehouse' => 'warehouse', 'prohibit' => 'ban', 'pickup' => 'calendar', 'deliver' => 'route', 'account' => 'user', 'ship' => 'box', 'custom' => 'shield'] as $k => $ic) if (strpos($c, $k) !== false) return $ic;
    return 'book';
};
$slPhone['tab'] = 'Menu';
$cmShare = 'Help centre';
$sub = (int) ($hp['total'] ?? 0) > 0 ? sl_num((int) $hp['total']) . ' articles' : 'Answers from our team';
?>
<?= sl_phoneTop('Help centre', $sub, ['back' => 'support.php'], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<nav class="b3-ls" aria-label="Sections"><a href="support.php">Chat</a><a href="support.php?view=requests">My requests</a><a class="on" href="support.php?view=help" aria-current="page">Help</a></nav>
<form class="b3-sr" method="get" action="support.php" role="search"><input type="hidden" name="view" value="help"><label class="b3-sp"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Search help" placeholder="Search help articles" enterkeyhint="search"></label></form>
<?php if ($cats): ?>
<div class="b3-pl"><?php foreach ($cats as $c): ?><a href="<?= h('support.php?view=help&q=' . urlencode($c)) ?>"<?= strcasecmp($c, $q) === 0 ? ' class="on"' : '' ?>><i class="ic ic-sm i-<?= h($catIcon($c)) ?>" aria-hidden="true"></i><?= h($c) ?></a><?php endforeach; ?></div>
<?php endif; ?>
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('alert', 'Help is not available right now', 'Please try again in a few minutes.') ?>
<?php elseif ($q !== '' && !$hits): ?>
<?= sl_mxEmpty('search', 'Nothing matches "' . $q . '"', 'Try another word, or ask us directly in the chat.', 'Chat with us', 'support.php') ?>
<?php elseif ($q === '' && !$popular): ?>
<?= sl_mxEmpty('book', 'No help articles yet', 'Our team is writing them. Until then, ask us in the chat and a person replies.', 'Chat with us', 'support.php') ?>
<?php endif; ?>
<?php foreach ($hits as $i => $a): ?>
<details class="b3-cd b3-art" id="kb<?= (int) $a['id'] ?>"<?= $i === 0 ? ' open' : '' ?>><summary><span class="mx-li"><i class="ic i-<?= h($catIcon((string) $a['category'])) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['title']) ?></b><small><?= h(trim(((string) $a['category'] !== '' ? $a['category'] . ' · ' : '') . $read($a))) ?></small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<div class="b3-artb"><?= nl2br(h(strip_tags((string) $a['body']))) ?></div>
<div class="b3-vote" data-kb="<?= (int) $a['id'] ?>"><small>Was this helpful?</small><button type="button" data-kb-vote="1"><i class="ic ic-sm i-thumb" aria-hidden="true"></i>Yes</button><button type="button" data-kb-vote="0"><i class="ic ic-sm i-x" aria-hidden="true"></i>No</button><?php if ((int) ($a['helpful'] ?? 0) > 0): ?><em><?= sl_num((int) $a['helpful']) ?> found this helpful</em><?php endif; ?></div>
</details>
<?php endforeach; ?>
<?php if ($q === '' && $popular): ?>
<div class="mx-sec"><h2>Popular</h2></div>
<section class="mx-card mx-list"><?php foreach ($popular as $a): ?><a class="mx-row b3-wr" href="<?= h('support.php?view=help&q=' . urlencode($a['title']) . '#kb' . (int) $a['id']) ?>"><span class="mx-li"><i class="ic i-<?= h($catIcon((string) $a['category'])) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['title']) ?></b><small><?= h(mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string) $a['body']))), 0, 70, '…')) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<p class="b3-cap">Still stuck? <?= $hours !== '' ? 'A person replies ' . h($hours) . '.' : 'A person replies in the chat.' ?></p>
<div class="b3-row2"><a class="b3-cta" href="support.php"><i class="ic ic-sm i-message" aria-hidden="true"></i>Chat with us</a><a class="b3-gh" href="support.php?view=new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New request</a></div>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-kb-vote]'); if (!b) return;
  var box = b.closest('[data-kb]'); if (!box || box.getAttribute('data-done')) return;
  box.setAttribute('data-done', '1');
  SL.post('ajax/support/customer_ajax.php', { action: 'kb_vote', id: box.getAttribute('data-kb'), helpful: b.getAttribute('data-kb-vote') }).then(function (j) {
    box.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
    if (SL.toast) SL.toast(j && j.ok ? 'Thanks for the feedback.' : (j && j.error) || 'Could not save your vote.', !(j && j.ok));
  });
});
</script>
