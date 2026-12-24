<?php
/**
 * Bottom bars of the staff phone screens (helpers/sl_phone_sections.php): every page and tab exists, every tab lights itself,
 * no page is in two sections, and every staff phone screen is in a section or on the short list that keeps the person's own bar.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__));
chdir(CDP_ROOT);
require 'helpers/sl_routes.php';
require 'helpers/sl_phone_sections.php';
$bad = []; $seen = [];
foreach (sl_phoneSections() as $k => $s) {
    if (count($s['tabs']) < 4) $bad[] = "$k has fewer than four places";
    foreach ($s['tabs'] as $t) if (!is_file($t[2])) $bad[] = "$k: tab {$t[0]} opens {$t[2]}, which does not exist";
    $urls = array_column($s['tabs'], 2);
    foreach ($s['pages'] as $p => $tab) {
        if (is_int($p)) $p = $tab; elseif (!in_array($tab, $urls, true)) $bad[] = "$k: $p lights $tab, which is not a tab";
        if (!is_file($p)) $bad[] = "$k: $p does not exist";
        if (isset($seen[$p])) $bad[] = "$p is in $seen[$p] and in $k";
        $seen[$p] = $k;
    }
}
// Pages that keep the person's own bar: home, your own pages, and pages of customers, riders, developers or everybody.
$own = '/^(index|logout|dashboard_roles|menu|my_\w+|workspace|ai_assistant|notifications_list|appearance|comfort|sessions|passkeys|sync|switch_workspace|account_security|customers_profile_edit|close_account|privacy\w*|error\w+|dev_\w+|iso_readiness|message_costs|rider_(?!detail|dispatch|settings|sla|tracking)\w+|customer_(menu|notifications|shared)|support|survey|track|cotizar|login\w*|auth-\w+|forgot-\w+|sign-up|terms|link_gone|newsletter_unsubscribe|comms_preferences|delivery_(offer|schedule)|pay_checkout|payment_return|pickup_codes|get_parcel|hr_signin|print_\w+|waybill_print|recipients_list|approvals)\.php$/';
foreach (glob('*.php') as $f) {
    if (isset($seen[$f]) || preg_match($own, $f)) continue;
    if (!preg_match_all("/(?:sl_render|cdp_opsRender)\\(\\s*'(\\w+)'/", (string) file_get_contents($f), $m)) continue;
    foreach ($m[1] as $v) if (is_file("views/sl/phone/$v.php") || is_file("views/sl/phone/$v.staff.php")) { $bad[] = "$f ($v) is in no section"; break; }
}
if ($bad) { fwrite(STDERR, implode("\n", $bad) . "\n"); exit(1); }
echo 'Phone sections passed: ' . count(sl_phoneSections()) . ' sections, ' . count($seen) . " pages.\n";
