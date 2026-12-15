<?php
/** CommsCenter: the old Communication Center address. Forwards to the Notifications & Messages page named after the #hash; these rows are the no-JavaScript fallback. */
$labels = ['overview' => ['grid', 'Overview'], 'automations' => ['spark', 'Automations'], 'templates' => ['message', 'Status messages'], 'send' => ['send', 'Send'], 'outbox' => ['inbox', 'Outbox'],
    'customers' => ['users', 'Customer history'], 'surveys' => ['star', 'Surveys'], 'settings' => ['settings', 'Settings']];
?>
<?= sl_phoneTop('Notifications & Messages', 'The Communication Center moved here', ['back' => sl_route('Main')]) ?>
<main class="mx-body">
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Taking you to the page that replaced this section…</span></div>
<section class="mx-card mx-list">
<?php foreach ($labels as $k => [$ic, $l]): if (empty($d['targets'][$k])) continue; ?>
<a class="mx-row" href="<?= h($d['targets'][$k]) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l) ?></b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
</main>
<script>
(function () {
  var t = <?= json_encode($d['targets'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;
  var h = (location.hash || '').replace(/^#/, '').toLowerCase();
  location.replace(t[h] || <?= json_encode($d['home'] ?? 'comms_hub.php', JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>);
})();
</script>
