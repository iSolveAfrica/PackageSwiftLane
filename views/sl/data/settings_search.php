<?php
/**
 * One search over every setting this person may open (settings_search.php): the hub's own index, the fields of each
 * settings form, the modules, and the look of this phone. Nothing is listed that the person cannot open.
 */
require_once CDP_ROOT . '/views/sl/data/settings_hub.php';
require_once CDP_ROOT . '/helpers/sl_settings_forms.php';
require_once CDP_ROOT . '/helpers/sl_modules.php';

function sl_settingsSearchData($user): array
{
    $rows = [];
    $seen = [];
    $add = function (string $t, string $d, string $href, string $icon, string $kw = '', string $sheet = '') use (&$rows, &$seen) {
        $k = mb_strtolower($t) . '|' . strtok($href . $sheet, '#');
        if ($t === '' || isset($seen[$k])) return;
        $seen[$k] = 1;
        $rows[] = ['t' => $t, 'd' => $d, 'href' => $href, 'icon' => preg_replace('/^i-/', '', $icon), 'kw' => $kw, 'sheet' => $sheet];
    };
    $pages = sl_settingsSearchIndex($user);
    foreach ($pages as $x) $add($x['t'], $x['g'] === 'Pages' ? $x['d'] : $x['g'], $x['href'], $x['icon'], $x['kw'] . ' ' . $x['d']);
    foreach (sl_settingsForms() as $key => $f) {
        if (in_array($key, ['smtp', 'google'], true) || !$user->cdp_hasPermission($f['perm'])) continue; // those two moved to other pages
        foreach ($f['fields'] as $name => $x) $add((string) $x[0], $f['title'], 'settings_form.php?f=' . $key, 'sliders', str_replace('_', ' ', $name) . ' ' . ($x[2] ?? ''));
    }
    require_once CDP_ROOT . '/helpers/ai_assistant.php';
    if (cdp_aiCanManage($user) || cdp_aiCanSeeInsights($user)) $add('Mr. GEE models', 'Which model does what, voice and tone', 'ai_models.php', 'cpu', 'artificial intelligence mr gee assistant voice speech listening provider claude openai elevenlabs');
    if ($user->cdp_hasPermission('view_tools')) $add('Login pictures', 'One page at a time', 'login_settings.php?pics=1', 'image', 'sign in register code forgot background photo');
    @include_once CDP_ROOT . '/helpers/devops.php';
    @include_once CDP_ROOT . '/helpers/dev_access.php';
    if (function_exists('cdp_devSectionAllowed') ? cdp_devSectionAllowed($user, 'modules') : sl_userIs('superadmin')) {
        foreach (sl_modules() as $m) $add($m['label'] . ' on or off', 'Modules', sl_route('ModuleController'), 'sliders', (string) $m['desc'] . ' switch enable disable');
    }
    if (!$rows) return ['rows' => [], 'often' => []];
    $often = sl_settingsOften($rows);
    foreach ([['Dark mode', 'moon', 'light theme colours night match phone'], ['Text size', 'eye', 'bigger letters large font reading'], ['Movement', 'play', 'animation motion'], ['Outdoor contrast', 'sun', 'bright sunlight glare']] as [$t, $ic, $kw]) $add($t, 'Appearance · only this phone', '', $ic, $kw, 'appearance');
    return ['rows' => $rows, 'often' => $often];
}

/** The settings pages this person changed most in the last 180 days, from the activity log (at least twice each). */
function sl_settingsOften(array $rows): array
{
    if (!sl_tableExists('cdb_activity_log')) return [];
    $map = ['login_page' => 'login_settings.php', 'settings.ai_assistant' => 'ai_models.php', 'receipts.' => 'receipt_studio.php', 'api_connection' => 'api_connections.php', 'promo.' => 'promos.php', 'carrier_logo' => 'carrier_logo_settings.php',
        'settings.maps' => 'maps_settings.php', 'rider_fees' => sl_route('RiderSettings'), 'labels.' => 'label_studio.php', 'comms.settings' => 'comms_settings.php', 'mailbox_' => 'shipping_addresses.php', 'rate_band' => 'shipping_tariffs.php', 'cargo_art' => 'status_pictures.php'];
    $forms = [];
    foreach (sl_settingsForms() as $k => $f) $forms[basename((string) $f['endpoint'])] = 'settings_form.php?f=' . $k;
    $n = [];
    foreach (sl_rows("SELECT action, endpoint, COUNT(*) AS n FROM cdb_activity_log WHERE user_id = :u AND module = 'settings' AND verb <> 'view' AND outcome = 'ok' AND created_at > :f GROUP BY action, endpoint", [':u' => (int) $_SESSION['userid'], ':f' => date('Y-m-d H:i:s', time() - 180 * 86400)]) as $r) {
        $to = $forms[basename((string) $r->endpoint)] ?? (strpos((string) $r->endpoint, 'config_general_ajax') !== false ? 'tools.php#language' : '');
        if ($to === '') foreach ($map as $p => $u) if (strpos((string) $r->action, $p) === 0) { $to = $u; break; }
        if ($to !== '') $n[$to] = ($n[$to] ?? 0) + (int) $r->n;
    }
    arsort($n);
    $out = [];
    foreach ($n as $to => $c) {
        if ($c < 2) continue;
        foreach ($rows as $x) if ($x['href'] === $to || (strpos($to, '?') === false && strtok($x['href'], '?#') === strtok($to, '#'))) { $out[] = $x + ['n' => $c]; break; } // only what the person may open is in $rows
        if (count($out) === 4) break;
    }
    return $out;
}
