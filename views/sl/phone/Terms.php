<?php
/**
 * M-CTerms "Terms and conditions" (terms.php, public): the sections terms.php passes in ($d['sections'],
 * the same text as views/sl/pages/Terms.php) as a table of contents and accordions, the site's contact e-mail,
 * Register / Sign in.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$sections = (array) ($d['sections'] ?? []);
$email = trim((string) ($d['email'] ?? ''));
$site = (string) ($d['site'] ?? 'Swift Lane');
?>
<main class="mx-body">
<header class="b4-brand"><a class="mx-ib" href="<?= h(sl_route('SignUp')) ?>" data-mx-back aria-label="Back"><i class="ic i-left" aria-hidden="true"></i></a><a class="b4-logo" href="<?= h(sl_route('Login')) ?>"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Public page</span></header>
<div class="b4-head"><div class="b4-pills"><span class="b4-pill">Legal</span><?php if (($d['updated'] ?? '') !== ''): ?><span class="b4-pill gr">Updated <?= h($d['updated']) ?></span><?php endif; ?></div>
<h1 class="b4-h1">Terms and conditions</h1>
<p class="b4-lede">These terms cover every parcel you ship with <?= h($site) ?> and your use of this site and app.</p>
</div>
<?php if (!$sections): ?>
<?= sl_mxEmpty('file', 'Terms not published yet', 'Please check back later.') ?>
<?php else: ?>
<nav class="b4-toc" aria-label="Sections"><?php foreach ($sections as $i => $s): ?><a href="#tc<?= $i + 1 ?>" style="flex:none;padding:8px 12px;border-radius:999px;background:var(--card);border:1px solid var(--line);font-size:12.5px;color:inherit"><?= $i + 1 ?> · <?= h($s[0]) ?></a><?php endforeach; ?></nav>
<section class="b4-accs"><?php foreach ($sections as $i => $s): ?><details class="b4-acc" id="tc<?= $i + 1 ?>"<?= $i === 0 ? ' open' : '' ?>><summary><span class="b4-num"><?= $i + 1 ?></span><b><?= h($s[0]) ?></b><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><p><?= h($s[1]) ?></p></details><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($email !== ''): ?><a class="b4-mail" href="mailto:<?= h($email) ?>"><span class="mx-li"><i class="ic i-mail" aria-hidden="true"></i></span><span class="mx-rm"><b>Questions about these terms?</b><small><?= h($email) ?></small></span><i class="ic ic-sm i-ext" aria-hidden="true"></i></a><?php endif; ?>
<div class="mx-btns"><a class="mx-btn go" href="<?= h(sl_route('SignUp')) ?>">Register</a><a class="mx-btn sec" href="<?= h(sl_route('Login')) ?>">Sign in</a></div>
</main>
<script>document.querySelectorAll('.b4-toc a').forEach(function (a) { a.addEventListener('click', function () { var d = document.querySelector(a.getAttribute('href')); if (d) d.open = true; }); });</script>
