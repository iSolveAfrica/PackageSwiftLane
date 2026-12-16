<?php
/** Data for the Log Center page (log_center.php): the client config; everything else loads over ajax/sl/log_center_ajax.php. */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/log_intel.php';
require_once CDP_ROOT . '/helpers/export_guard.php';

function sl_logCenterData($user, $core, array $allowed): array
{
    li_tablesReady();
    $tabs = array_merge(['overview'], $allowed);
    $tab = (string) ($_GET['tab'] ?? '');
    if (!in_array($tab, $tabs, true)) {
        $tab = count($allowed) === 1 ? $allowed[0] : 'overview';
    }
    $range = (string) ($_GET['range'] ?? '7d');
    if (!isset(li_ranges()[$range]) && $range !== 'custom') {
        $range = '7d';
    }
    $sources = [];
    foreach ($allowed as $k) {
        $s = li_source($k);
        $fields = [];
        foreach ($s['fields'] as $name => $f) {
            if (!empty($f['hidden'])) continue;
            $fields[] = ['name' => $name, 'label' => $f['label'], 'type' => $f['type'], 'alias' => $f['alias'] ?? []];
        }
        $sources[$k] = ['key' => $k, 'label' => $s['label'], 'noun' => $s['noun'], 'kind' => $s['kind'], 'ready' => li_sourceReady($k), 'fields' => $fields, 'facets' => $s['facets']];
    }
    return [
        'config' => [
            'endpoint' => 'ajax/sl/log_center_ajax.php',
            'tab' => $tab,
            'tabs' => $tabs,
            'q' => mb_substr((string) ($_GET['q'] ?? ''), 0, 2000),
            'range' => $range,
            'from' => (string) ($_GET['from'] ?? ''),
            'to' => (string) ($_GET['to'] ?? ''),
            'sources' => $sources,
            'ai' => li_aiAvailable($user),
            'king' => function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE',
            'canExport' => cdp_canExportData(),
            'links' => [
                'activity' => sl_route('ActivityLogs'),
                'system' => sl_route('SystemLogs'),
                'staff' => sl_route('StaffProductivity'),
                'staffDay' => sl_route('StaffActivity'),
                'messages' => 'comms_outbox.php',
            ],
            'today' => date('Y-m-d'),
        ],
        'labels' => ['overview' => 'Overview'] + array_map(fn($s) => $s['label'], $sources),
    ];
}
