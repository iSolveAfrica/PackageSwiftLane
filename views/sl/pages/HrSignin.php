<?php
/** HrSignin — "Sign in for work" (hr_signin.php, dataJs/hr_signin.js, ajax/hrm/signin_ajax.php). */
if (!isset($d)) { $d = []; }
$names = array_map(function ($o) { return $o['name']; }, $d['offices'] ?? []);
?>
<main class="hrs" aria-labelledby="hrs_title">
  <style>
    .hrs { min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; }
    .hrs-card { width: min(440px, 100%); background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 28px 24px; text-align: center; box-shadow: 0 18px 40px rgba(0,0,0,.08); }
    .hrs-pin { width: 64px; height: 64px; margin: 0 auto 14px; border-radius: 50%; display: grid; place-items: center; background: var(--green-bg); color: var(--green-ink); }
    .hrs-pin.is-bad { background: var(--red-bg); color: var(--red-ink); }
    .hrs h1 { font-size: 22px; margin: 0 0 6px; }
    .hrs p { color: var(--muted); margin: 0 0 14px; line-height: 1.5; }
    .hrs-offices { font-size: 14px; color: var(--ink-2); background: var(--panel); border-radius: var(--r-md); padding: 10px 12px; margin: 0 0 18px; }
    .hrs-btn { width: 100%; height: 50px; border: 0; border-radius: var(--r-md); background: var(--ink); color: var(--inverse); font: 600 17px var(--font); cursor: pointer; }
    .hrs-btn[disabled] { opacity: .6; cursor: progress; }
    .hrs-msg { margin-top: 14px; font-size: 15px; min-height: 22px; }
    .hrs-msg.is-bad { color: var(--red-ink); } .hrs-msg.is-ok { color: var(--green-ink); }
    .hrs-out { display: inline-block; margin-top: 18px; color: var(--muted); font-size: 14px; }
  </style>
  <div class="hrs-card">
    <div class="hrs-pin" id="hrs_pin" aria-hidden="true"><i class="ic i-pin" style="width:28px;height:28px"></i></div>
    <h1 id="hrs_title">Sign in for work</h1>
    <p>Hello <?= h($d['name'] ?? '') ?>. To start work, confirm you are at your office. Your phone or computer will ask to share your location once.</p>
    <?php if ($names): ?><div class="hrs-offices">Within <?= (int) ($d['radius'] ?? 50) ?> m of: <b><?= h(implode(', ', $names)) ?></b></div><?php endif; ?>
    <button type="button" class="hrs-btn" id="hrs_go">Sign in for work</button>
    <div class="hrs-msg" id="hrs_msg" role="status" aria-live="polite"></div>
    <form method="post" action="logout.php"><input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><button type="submit" class="hrs-out" style="border:0;background:none;cursor:pointer;text-decoration:underline">Sign out</button></form>
  </div>
</main>
