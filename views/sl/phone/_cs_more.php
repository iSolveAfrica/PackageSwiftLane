<?php
/**
 * The "..." button of the support desk screens (views/sl/phone/Cs*.php): the other desk screens first, then the
 * shared rows of _na_more.php. $skip = the board this screen is; $first = rows of the screen itself.
 */
include_once __DIR__ . '/_na_more.php';
$slPhone['tab'] = 'Menu';
if (!function_exists('cs_more')) {
    function cs_more(string $skip, array $first = []): string
    {
        foreach ([['CsWatch', 'eye', 'Live watch'], ['CsReports', 'chart', 'Service reports'], ['CsPlaybook', 'book', 'Playbooks and knowledge'], ['CsRules', 'filter', 'Ticket rules'], ['CsAI', 'ai', 'Mr. GEE for customers'], ['CsChannels', 'cog', 'Support settings']] as [$b, $ic, $l])
            if ($b !== $skip) $first[] = ['icon' => $ic, 'label' => $l, 'href' => sl_route($b)];
        foreach ([['SupRecords', 'folder', 'Support records', 'support_records.php'], ['SupAuto', 'bolt', 'Support automations', 'support_automations.php']] as [$b, $ic, $l, $u])
            if ($b !== $skip) $first[] = ['icon' => $ic, 'label' => $l, 'href' => $u];
        return na_more($first);
    }
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
