<?php
/**
 * Notifications & Messages area tabs on a phone (.na-nav): the same list as the web tabs
 * (views/sl/pages/partials/comms_tabs.php, from helpers/sl_nav.php sl_navCommsChildren), filtered
 * with the same permission rules. Set $naTab to the current page id before including; when it is
 * not set the tab whose page is being served is marked.
 */
require_once CDP_ROOT . '/helpers/sl_nav.php';
$naTab = isset($naTab) ? (string) $naTab : '';
if ($naTab === 'commshub') $naTab = 'commsoverview';
$naTabs = sl_navResolveChildren(sl_navCommsChildren(), $naTab);
if (count($naTabs) > 1): ?>
<nav class="na-nav" aria-label="Notifications and messages">
<?php foreach ($naTabs as $it): $naOn = $it['cls'] === 'is-active'; ?>
<a class="<?= $naOn ? 'na-cur' : '' ?>" href="<?= h($it['href']) ?>"<?= $naOn ? ' aria-current="page"' : '' ?>><?= h($it['label']) ?><?php if ($it['c1'] !== ''): ?><em title="Waiting for a person"><?= (int) $it['c1'] ?></em><?php endif; ?></a>
<?php endforeach; ?>
</nav>
<script>(function(){var a=document.querySelector('.na-nav a.na-cur'),n=a&&a.parentNode;if(n&&a.offsetLeft-n.offsetLeft+a.offsetWidth>n.clientWidth-24){n.scrollLeft=a.offsetLeft-n.offsetLeft-16;}})();</script>
<?php endif;
