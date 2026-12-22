<?php
/**
 * M-Sessions (sessions.php): where the person's own account is signed in, from helpers/user_sessions.php.
 * Writes: ajax/sl/sessions_ajax.php (end one, end the others). $d: list, viewing (an administrator is looking), ended.
 */
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/personal.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/more_rows.js';
$here = null; $others = [];
foreach ($d['list'] as $s) { if ($s['here']) $here = $s; else $others[] = $s; }
$app = fn(array $s) => ['customer' => 'Customer app', 'rider' => 'Rider app', 'staff' => 'Staff app'][$s['app']] ?? '';
$when = fn(int $t) => date('Y-m-d', $t) === date('Y-m-d') ? sl_ago($t) : date(time() - $t < 6 * 86400 ? 'D H:i' : 'M j, H:i', $t);
$n = count($others);
if (!$d['viewing']) {
    foreach ($others as $s) {
        sl_phoneSheet('dev' . $s['id'], $s['label'], '<div class="v2-shb"><section class="mx-kv" style="padding:0">'
            . '<div><span>Signed in</span><b>' . h(date('D, M j, H:i', $s['start'])) . '</b></div><div><span>Last active</span><b>' . h($when($s['seen'])) . '</b></div>'
            . ($s['ip'] !== '' ? '<div><span>Internet address</span><b class="mono">' . h($s['ip']) . '</b></div>' : '') . ($app($s) !== '' ? '<div><span>Opened in</span><b>' . h($app($s)) . '</b></div>' : '')
            . '</section><p>If you sign it out, it needs your password to come back.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-pp-end="' . (int) $s['id'] . '">Sign this device out</button><button type="button" class="mx-btn sec" data-sheet-close>Leave it signed in</button></div></div>');
    }
    if ($n) sl_phoneSheet('others', 'Sign out the others?', '<div class="v2-shb"><p>' . h($n === 1 ? 'The other device needs your password to come back.' : 'The other ' . $n . ' devices need your password to come back.') . ' This phone stays signed in.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-pp-end="others">Sign out the others</button><button type="button" class="mx-btn sec" data-sheet-close>Leave them signed in</button></div></div>');
}
?>
<?= sl_phoneTop('Signed-in devices', '', ['back' => sl_route('AccountSecurity')], sl_phoneMore(sl_ppMore('sessions.php'))) ?>
<main class="mx-body">
<?php if ($d['viewing']): ?><div class="mx-ban info"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>You are viewing this account. Only its owner can sign devices out.</span></div><?php endif; ?>
<?php if ($d['ended'] !== null && !$n): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= $d['ended'] > 1 ? 'The other ' . (int) $d['ended'] . ' devices were signed out. They need your password to come back.' : ($d['ended'] === 1 ? 'The other device was signed out. It needs your password to come back.' : 'Only this phone is signed in now.') ?></span></div><?php endif; ?>
<?php if ($here): ?>
<div class="mx-sec"><h2>Now</h2></div>
<section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $here['mobile'] ? 'phone' : 'monitor' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b>This phone</b><small><?= h(implode(' · ', array_filter([$here['label'], $app($here), 'active now']))) ?></small></span><span class="mx-rr"><span class="sl-pill delivered">You</span></span></div></section>
<?php endif; ?>
<div class="mx-sec"><h2>Also signed in</h2></div>
<?php if ($others): ?>
<section class="mx-card mx-list" data-more="10" data-more-word="devices">
<?php foreach ($others as $s): $sub = implode(' · ', array_filter([$app($s), ucfirst($when($s['seen'])), $s['ip'], $s['new'] ? 'new address' : '']));
$in = '<span class="mx-li"><i class="ic i-' . ($s['mobile'] ? 'phone' : 'monitor') . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($s['label']) . '</b><small>' . h($sub) . '</small></span>' . ($s['new'] ? '<span class="mx-rr"><span class="sl-pill onway">New</span></span>' : ''); ?>
<?php if ($d['viewing']): ?><div class="mx-row"><?= $in ?></div>
<?php else: ?><button type="button" class="mx-row" data-sheet="dev<?= (int) $s['id'] ?>" aria-haspopup="dialog"><?= $in ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button><?php endif; ?>
<?php endforeach; ?>
</section>
<?php if (!$d['viewing']): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="others" aria-haspopup="dialog"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Sign out the others</button></div><?php endif; ?>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('shield', 'No other device', 'Your account is open on this ' . ($here && !$here['mobile'] ? 'device' : 'phone') . ' only.') ?></section>
<?php endif; ?>
<?php if (!$d['viewing']): ?>
<section class="mx-card mx-list" data-lock-row hidden>
<button type="button" class="mx-row" role="switch" aria-checked="false" data-lock-toggle><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>Privacy lock</b><small>Cover Swift Lane when you open another app, and ask for your password or fingerprint when you come back</small></span><span class="mx-sw" aria-hidden="true"></span></button>
</section>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('PasswordReset')) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Don’t recognise one?</b><small>Change your password as well</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
<p class="mx-note">A device leaves this list when it signs out, or after <?= max(1, (int) round(((int) ini_get('session.gc_maxlifetime') ?: 28800) / 3600)) ?> hours without use.</p>
</main>
