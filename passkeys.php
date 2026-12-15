<?php
/**
 * Fingerprint sign-in (M-CPasskeys): the signed-in person's own passkeys (helpers/webauthn.php, cdb_passkeys).
 * Every role, own account only. Writes go through dataJs/sl/passkey.js to ajax/sl/passkey_ajax.php (reg_options,
 * reg_verify, list, delete). When the feature is off for this system the screen says so and offers nothing fake.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_mx.php';
sl_gate();
$uid = (int) $_SESSION['userid'];
$enabled = false; $keys = []; $label = ''; $here = 0;
try {
    require_once 'helpers/webauthn.php';
    $enabled = cdp_passkeysEnabled();
    if ($enabled) {
        $label = cdp_waDeviceLabel();
        if (sl_tableExists('cdb_passkeys')) {
            foreach (sl_rows('SELECT id, label, created_at, last_used_at FROM cdb_passkeys WHERE user_id = :u ORDER BY id DESC', [':u' => $uid]) as $k) {
                $isHere = (string) $k->label === $label;
                if ($isHere) $here = (int) $k->id;
                $keys[] = ['id' => (int) $k->id, 'label' => (string) $k->label, 'added' => sl_date($k->created_at, 'j M Y'), 'used' => $k->last_used_at ? sl_ago($k->last_used_at) : 'never', 'here' => $isHere,
                    'mobile' => (bool) preg_match('/iPhone|iPad|Android|phone|Pixel|Galaxy/i', (string) $k->label)];
            }
        }
    }
} catch (Throwable $e) {
    $enabled = false;
}
if (is_file('helpers/sl_device.php')) require_once 'helpers/sl_device.php';
$dev = function_exists('sl_device') ? (array) sl_device() : [];
$dev += ['biometric' => 'Fingerprint', 'label' => 'This device', 'form' => 'desktop'];
$back = sl_userIs('client') ? sl_route('AccountSecurity') : (sl_userIs('driver') ? sl_route('RiderAccount') : sl_route('AccountSecurity'));
sl_render('Passkeys', sl_mxPage(['id' => 'acctsec', 'title' => 'Fingerprint sign-in', 'board' => 'AccountSecurity', 'scripts' => $enabled ? ['dataJs/sl/passkey.js'] : []]),
    ['enabled' => $enabled, 'keys' => $keys, 'label' => $label, 'here' => $here, 'dev' => $dev, 'back' => $back, 'place' => $dev['form'] === 'phone' ? 'phone' : ($dev['form'] === 'tablet' ? 'tablet' : 'computer')]);
