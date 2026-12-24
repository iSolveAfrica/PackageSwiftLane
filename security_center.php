<?php
/**
 * Security Center in the Swift Lane design (views/sl/pages/SecurityCenter.php): score, sections as tabs
 * (Overview, Security checks, Devices & log-ins, Sign-ins, Sign-in policy, Features), the per-check pop-ups and the
 * per-person device / passkey actions. The older operations-console view stays at ?view=console.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_system_logs');

if (($_GET['view'] ?? '') !== 'console') {
    require_once 'views/sl/data/security.php';
    sl_render('SecurityCenter', ['id' => 'security', 'title' => 'Security and reliability', 'board' => 'SecurityCenter', 'scripts' => ['dataJs/sl/security_center.js']], sl_securityData($user, $core));
    exit;
}

require_once 'helpers/protected_area.php';
sl_protectedGuard('developer', 'Security Center'); // sl_render() asks for the password on the main view
$cs = [
    'title' => 'Security Center',
    'sub' => 'Security & reliability',
    'icon' => 'ph-shield-check',
    'endpoint' => 'ajax/console/security_ajax.php',
    'can_act' => false,
    'links' => [
        ['security_center.php?view=classic', 'Classic view', 'ph-layout'],
        [sl_route('SystemLogs'), 'System logs', 'ph-clipboard-text'],
    ],
    'nav' => [
        ['Posture', [
            ['overview', 'Overview', 'ph-gauge'],
            ['checks', 'Security checks', 'ph-list-checks'],
        ]],
        ['Identity', [
            ['people', 'Devices & log-ins', 'ph-identification-card'],
            ['signins', 'Sign-ins', 'ph-sign-in'],
        ]],
        ['Settings', [
            ['policy', 'Policy & coverage', 'ph-gavel'],
            ['x_classic', 'Classic view', 'ph-layout', 'security_center.php?view=classic'],
        ]],
    ],
];
include 'views/console/shell.php';
