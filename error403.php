<?php
// *************************************************************************
// *  Access denied (HTTP 403) — permission notice.                        *
// *  Reached via `header("location: error403.php")` from guarded pages.    *
// *************************************************************************

require_once("loader.php");

$core = new Core();

// Staff who open a customer page go to the staff page of the same thing, when they may open it.
$slInstead = ['my_parcels' => 'courier_list.php', 'my_deliveries' => 'delivery_dispatch.php', 'delivery_request' => 'delivery_dispatch.php', 'my_payments' => 'global_payments_gateways.php',
    'my_rewards' => 'loyalty_rewards.php', 'my_account' => 'staff_profile.php', 'customer_workspace' => 'customers_list.php', 'customer_shared' => 'customers_list.php'][is_string($_GET['from'] ?? null) ? $_GET['from'] : ''] ?? '';
if ($slInstead !== '' && !empty($_SESSION['userid'])) {
    require_once __DIR__ . '/helpers/sl_view.php';
    require_once __DIR__ . '/helpers/sl_phone_tools.php';
    $user = new User();
    $permissions = $user->cdp_getUserPermissions();
    if (!sl_userIs('client') && !sl_userIs('driver') && sl_phoneMayOpen($slInstead)) {
        header('Location: ' . $slInstead);
        exit;
    }
}

// On a phone or tablet: the same message inside the app (views/sl/phone/Denied.php, Denied.public.php when signed out).
if (!empty($_SESSION['userid'])) {
    require_once __DIR__ . '/helpers/sl_view.php';
    require_once __DIR__ . '/helpers/sl_phone.php';
    if (sl_phoneView('Denied') !== '') {
        $user = new User();
        $userData = $user->cdp_getUserData();
        $slMe = sl_phoneMe();
        $slRole = '';
        try { $slRole = (string) (sl_row('SELECT role_name FROM cdb_user_roles WHERE role_id = :id', [':id' => (int) ($_SESSION['userlevel'] ?? 0)])->role_name ?? ''); } catch (Throwable $e) { }
        $slClient = sl_userIs('client');
        http_response_code(403);
        sl_render('Denied', ['title' => 'No access'], [
            'name' => (string) ($slMe['name'] ?? ''), 'role' => sl_userIs('driver') ? 'Rider' : $slRole,
            'who' => $slClient ? 'Swift Lane support' : 'Your administrator',
            'ask' => $slClient ? 'support.php' : (sl_userIs('driver') ? 'rider_chat.php' : 'internal_chat.php'),
            'askText' => $slClient ? 'Ask support' : (sl_userIs('driver') ? 'Message the office' : 'Ask in team chat'),
        ]);
        exit;
    }
} else {
    require_once __DIR__ . '/helpers/sl_view.php';
    require_once __DIR__ . '/helpers/sl_phone.php';
    require_once __DIR__ . '/helpers/csrf.php';
    if (sl_phoneView('Denied') !== '') {
        $user = new User();
        http_response_code(403);
        sl_render('Denied', ['title' => 'No access', 'plain' => true]);
        exit;
    }
}

http_response_code(403);
$user = $user ?? new User();
$slPage = ['id' => 'denied', 'title' => 'No access', 'board' => '', 'plain' => true, 'theme' => '', 'actions' => '', 'styles' => [], 'scripts' => []];
include __DIR__ . '/views/sl/inc/plain_start.php';
?>
<main style="min-height:100vh;display:grid;place-items:center;padding:24px;box-sizing:border-box">
  <section class="sl-card" style="width:min(420px,100%);padding:32px;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;gap:18px;text-align:center">
    <span class="sl-tile" style="width:56px;height:56px;border-radius:16px"><i class="ic i-lock" aria-hidden="true"></i></span>
    <h1 class="sl-ct" style="margin:0;font-size:20px">This page is not for your role</h1>
    <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px"><a class="sl-btn" href="index.php" style="min-height:44px">Back to home</a><button type="button" class="sl-btn ghost" onclick="history.back()" style="min-height:44px">Back</button></div>
  </section>
</main>
<?php include __DIR__ . '/views/sl/inc/plain_end.php';
