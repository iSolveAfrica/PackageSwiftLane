<?php
/** Shared by the tablet screens of Mr. GEE and the developer side: styles, script, and the row of pages that belong to one place. */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$slPhone['scripts'][] = 'dataJs/sl/tablet/dev.js';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/dev.css')) . '">';

/** The pages of one place as a row of buttons, only those this person may open; '' when there is only one. $right: what stands at the end of the row (trusted). */
function sl_tdvTabs(string $group, string $on, string $right = ''): string
{
    require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
    $all = [
        'health' => ['now' => ['activity', 'Now', sl_route('DevOverview'), 'overview'], 'code' => ['git', 'Code and tests', sl_route('DevEngineering'), 'engineering'], 'phone' => ['phone', 'Phone targets', 'dev_performance.php', 'metrics']],
        'logs' => ['log' => ['file', 'Log lines', sl_route('DevLogs'), 'logs'], 'req' => ['route', 'Requests', sl_route('DevTraces'), 'metrics']],
        'releases' => ['web' => ['globe', 'Web app', sl_route('DevDeployments'), 'deployments'], 'phone' => ['phone', 'Phone app', 'dev_release.php', 'deployments']],
        'security' => ['iso' => ['shield', 'Controls', sl_route('DevSecurity'), 'security'], 'server' => ['server', 'Server and backups', sl_route('DevInfrastructure'), 'infrastructure']],
    ][$group];
    $o = '';
    $n = 0;
    foreach ($all as $k => [$ic, $l, $u, $sec]) {
        if ($k !== $on && !sl_phDevCan($sec)) continue;
        $n++;
        $o .= '<a href="' . h($u) . '"' . ($k === $on ? ' class="on" aria-current="page"' : '') . '><i class="ic i-' . $ic . '" aria-hidden="true"></i>' . h($l) . '</a>';
    }
    if ($n < 2 && $right === '') return '';
    return '<div class="rowx dv-tabs"><nav class="chips" aria-label="Pages of this place">' . ($n > 1 ? $o : '') . '</nav>' . ($right !== '' ? '<div class="push rowx">' . $right . '</div>' : '') . '</div>';
}

/** A list row: icon tile, title, small line, and what stands at the end (trusted). */
function sl_tdvRow(string $icon, string $title, string $sub, string $end = '', string $href = '', string $attrs = '', string $cls = ''): string
{
    $tag = $href !== '' ? 'a' : (str_contains($attrs, 'data-') ? 'button' : 'div');
    return '<' . $tag . ' class="' . trim('lr ' . $cls) . '"' . ($href !== '' ? ' href="' . h($href) . '"' : ($tag === 'button' ? ' type="button"' : '')) . ($attrs !== '' ? ' ' . $attrs : '') . '>' . ($icon !== '' ? '<span class="gi"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span>' : '')
        . '<span class="tx"><b>' . h($title) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . $end . ($href !== '' && $end === '' ? '<i class="ic ic-sm i-right" aria-hidden="true"></i>' : '') . '</' . $tag . '>';
}
