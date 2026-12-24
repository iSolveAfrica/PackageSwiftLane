<?php /** No access, on a phone (design board M-Denied). Reached from error403.php. $d: role, name, ask (url or ''), askText. */ ?>
<?= sl_phoneTop('No access', '', ['back' => sl_route('Main')], sl_phoneMore()) ?>
<main class="mx-body">
<section class="v2-st"><span class="v2-ico"><i class="ic i-lock" aria-hidden="true"></i></span><h2>You can’t open this</h2><p>Your role does not include that page. Nothing was changed and nobody was notified.</p></section>
<section class="mx-card mx-list">
<div class="mx-row"><span class="mx-li"><i class="ic i-user" aria-hidden="true"></i></span><span class="mx-rm"><b>You are signed in as</b><small><?= h(implode(' · ', array_filter([$d['name'], $d['role']]))) ?></small></span></div>
<div class="mx-row"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><?php if (sl_userIs('superadmin')): ?><b>This page is for customers</b><?php else: ?><b>Who can give access</b><small><?= h($d['who']) ?></small><?php endif; ?></span></div>
</section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Main')) ?>">Back to home</a><?php if ($d['ask'] !== '' && !sl_userIs('superadmin')): ?><a class="mx-btn sec" href="<?= h($d['ask']) ?>"><i class="ic ic-sm i-message" aria-hidden="true"></i><?= h($d['askText']) ?></a><?php endif; ?></div>
</main>
