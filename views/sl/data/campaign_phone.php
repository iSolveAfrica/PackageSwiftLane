<?php
/** Phone screens of one campaign: campaign.php (its delivery) and campaigns.php?check=ID (check before sending). */
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once CDP_ROOT . '/helpers/push_compose.php';

/** Who may do what with this campaign: the same rules ajax/comms/send_ajax.php applies again. */
function sl_campCan($user, object $row): array
{
    $rank = cdp_opsRank($user);
    $send = $user->cdp_hasPermission(['push_notifications', 'manage_newsletter']);
    return ['send' => $send, 'own' => $send && ((int) $row->created_by === cdp_opsUid() || $rank >= 3), 'admin' => $send && $rank >= 3,
        'approve' => $send && $rank >= 3 && ((int) $row->created_by !== cdp_opsUid() || $rank >= 4), 'self' => $rank >= 4 || ($rank >= 3 && !cdp_cmpNeedsApproval())];
}

function sl_campMon($user, int $id): array
{
    require_once CDP_ROOT . '/helpers/export_guard.php';
    $c = cdp_cmpGet($id);
    $people = cdp_cmpiRecipients($id, ['state' => 'failed', 'per' => 10]);
    return ['c' => cdp_cmpiDetail($id), 'queuedAll' => (int) $c['row']->launch_cursor < 0, 'can' => sl_campCan($user, $c['row']), 'export' => cdp_canExportData(), 'failed' => $people['rows'], 'logs' => $user->cdp_hasPermission('view_message_logs')];
}

function sl_campCheck($user, int $id): array
{
    $c = cdp_cmpGet($id); $row = $c['row'];
    $aud = $c['audience'];
    if ($ag = cdp_cmpAgencyScope()) $aud['agency_id'] = $ag;
    $reach = cdp_cmpReach($aud, $c['channels']);
    $first = cdp_cmpPeople($aud, $c['channels'], 0, 1)[0] ?? null;
    $who = $first && $first['id'] ? cdp_commUser($first['id']) : null;
    $vars = cdp_commBaseVars($who ?: (object) ['id' => 0, 'fname' => '', 'lname' => '', 'locker' => '']);
    $text = [];
    foreach ($c['channels'] as $ch) {
        $b = $c['bodies'][$ch] ?? [];
        $t = $ch === 'email' ? trim(preg_replace('/\s*\n\s*/', "\n", html_entity_decode(strip_tags(preg_replace(['~<(style|head)[^>]*>.*?</\1>~is', '~<br\s*/?>|</(p|div|h\d|tr|li)>~i'], ['', "\n"], (string) ($b['html'] ?? ''))), ENT_QUOTES, 'UTF-8'))) : (string) ($b['body'] ?? '');
        $text[$ch] = ['subject' => $ch === 'email' ? cdp_commRender($b['subject'] ?? '', $vars) : '', 'body' => mb_substr(cdp_commRender($t, $vars), 0, 1200), 'len' => mb_strlen($t)];
    }
    $cost = null;
    if (cdp_financeEnabled() && function_exists('cdp_pushCostRates')) {
        $r = cdp_pushCostRates();
        if (!empty($r['available'])) {
            $sum = 0;
            foreach ($c['channels'] as $ch) $sum += (int) ($reach['channels'][$ch]['ok'] ?? 0) * (float) ($r[$ch] ?? 0) * ($ch === 'sms' && !empty($r['sms_per_part']) ? max(1, (int) ceil(($text['sms']['len'] ?? 0) / 153)) : 1);
            if ($sum > 0) $cost = $r['currency'] . ' ' . number_format($sum, 2);
        }
    }
    $block = [];
    foreach ($c['channels'] as $ch) if (($w = cdp_cmpChannelProblem($ch)) !== '') $block[$ch] = $w;
    $at = $row->scheduled_at && strtotime($row->scheduled_at) > time() ? strtotime($row->scheduled_at) : 0;
    $b = $c['bodies'];
    return ['id' => $id, 'name' => (string) $row->name, 'status' => (string) $row->status, 'channels' => $c['channels'], 'reach' => $reach, 'audience' => cdp_cmpAudienceLabel($aud), 'who' => $first['name'] ?? '', 'text' => $text, 'cost' => $cost,
        'errors' => cdp_cmpValidateMessage($b, $c['channels'], true), 'block' => $block, 'at' => $at, 'can' => sl_campCan($user, $row),
        'quiet' => [(string) cdp_commSetting('quiet_start'), (string) cdp_commSetting('quiet_end'), cdp_commQuietUntil($at ?: time())],
        'post' => ['id' => $id, 'name' => (string) $row->name, 'audience' => cdp_opsJson($aud), 'bodies' => cdp_opsJson(array_filter($b, fn($k) => $k[0] !== '_' || $k === '_meta', ARRAY_FILTER_USE_KEY)), 'channels' => implode(',', $c['channels']),
            'wa_template' => (string) ($b['_wa_template'] ?? ''), 'wa_lang' => (string) ($b['_wa_lang'] ?? 'en'), 'wa_params' => (string) ($b['_wa_params'] ?? ''), 'throttle' => (int) ($row->throttle_per_min ?? 0)]];
}
