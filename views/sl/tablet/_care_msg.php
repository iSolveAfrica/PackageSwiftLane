<?php
/**
 * Automatic messages on a tablet: the switches of every status and channel, and the text of one message (CommsHub, CommsStatuses, CommsAutomations).
 * Switches and texts post to ajax/comms/automation_ajax.php (save_rule, template_save, inapp_save, template_reset, inapp_reset, legacy_save,
 * test_send) through dataJs/sl/tablet/care.js. Data: views/sl/data/comms_automations.php.
 */
require_once CDP_ROOT . '/views/sl/data/comms_automations.php';
if (!function_exists('ca_msgSwitch')) {
    function ca_msgChannels(): array
    {
        return ['whatsapp' => ['whatsapp', 'WhatsApp'], 'sms' => ['message', 'SMS'], 'email' => ['mail', 'Email'], 'inapp' => ['bell', 'App']];
    }

    /** One channel of one message on or off. */
    function ca_msgSwitch(string $key, string $ch, bool $on, string $label, bool $can): string
    {
        return '<button type="button" class="sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h(ca_msgChannels()[$ch][1] . ': ' . $label) . '" ' . ($can ? 'data-ca-save="ajax/comms/automation_ajax.php" data-p-action="save_rule" data-p-key="' . h($key) . '" data-p-channel="' . h($ch) . '"' : 'disabled') . '></button>';
    }

    /** Statuses with a switch for each channel. $rows: sl_caStatusRows(). $sel: the open one. */
    function ca_msgMatrix(array $rows, int $sel, bool $can): string
    {
        $o = '<div class="ca-mx hd"><span>When this happens</span>';
        foreach (ca_msgChannels() as [, $l]) $o .= '<span>' . $l . '</span>';
        $o .= '<span class="n">This month</span></div><div class="rows" data-tb-scroll="rows">';
        foreach ($rows as $r) {
            $on = (int) $r['id'] === $sel;
            $o .= '<div class="ca-mx' . ($on ? ' on' : '') . '" data-ca-row><a class="tx" data-tb-swap href="' . h(sl_url(['status' => (int) $r['id']])) . '"' . ($on ? ' aria-current="true"' : '') . '><b>' . h($r['label']) . '</b><small>' . h($r['kind_label'] ?? '') . (!empty($r['urgent']) ? ', also in quiet hours' : '') . '</small></a>';
            foreach (array_keys(ca_msgChannels()) as $ch) $o .= '<span>' . ca_msgSwitch((string) $r['key'], $ch, !empty($r['cells'][$ch]['on']), $r['label'], $can) . '</span>';
            $o .= '<span class="n">' . sl_num((int) $r['sent']) . '</span></div>';
        }
        return $o . '</div>';
    }

    /**
     * The text of one message on one channel, ready to change. $t: key, ch, label, body, subject, vars (names without braces, or [TAGS]),
     * own (saved by us), on, legacy ([table, id]) for messages of the older screens, web = the page with the email designer.
     */
    function ca_msgText(array $t, bool $can): string
    {
        $aj = 'ajax/comms/automation_ajax.php';
        $post = fn(string $a, string $more = '') => 'data-ca-post="' . $aj . '" data-p-action="' . $a . '" data-p-key="' . h($t['key']) . '" data-p-channel="' . h($t['ch']) . '" data-p-language="en"' . $more;
        if ($t['ch'] === 'email') {
            return '<div class="ca-mail"><small>Subject</small><b>' . h($t['subject'] !== '' ? $t['subject'] : 'The standard subject') . '</b></div><p class="ca-to">' . h(trim(mb_strimwidth(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $t['body'])), ENT_QUOTES)), 0, 320, '…'))) . '</p>'
                . '<div class="ca-acts"><a class="tbtn pri" href="' . h($t['web']) . '"><i class="ic i-edit" aria-hidden="true"></i>' . ($can ? 'Change the email' : 'See the email') . '</a>' . ($can && $t['own'] && empty($t['legacy']) ? '<button type="button" class="tbtn" ' . $post('template_reset', ' data-sl-yes="Use the standard text" data-sl-confirm="Use the standard email again? Your own email is removed."') . '>Standard text</button>' : '') . '</div>';
        }
        $in = $t['ch'] === 'inapp';
        $max = $t['ch'] === 'sms' ? 640 : ($in ? 500 : 4000);
        $o = '<form class="ca-tf" data-ca-form action="' . $aj . '" autocomplete="off"><input type="hidden" name="action" value="' . (!empty($t['legacy']) ? 'legacy_save' : ($in ? 'inapp_save' : 'template_save')) . '"><input type="hidden" name="key" value="' . h($t['key']) . '"><input type="hidden" name="channel" value="' . h($t['ch']) . '"><input type="hidden" name="language" value="en">'
            . ($in ? '<input type="hidden" name="enabled" value="' . ($t['on'] ? 1 : 0) . '">' : '') . (!empty($t['legacy']) ? '<input type="hidden" name="table" value="' . h($t['legacy'][0]) . '"><input type="hidden" name="id" value="' . (int) $t['legacy'][1] . '"><input type="hidden" name="subject" value="' . h($t['subject']) . '">' : '')
            . '<div class="say"><textarea name="body" maxlength="' . $max . '" aria-label="' . h($t['label'] . ', text for ' . ca_msgChannels()[$t['ch']][1]) . '" data-ca-count' . ($can ? '' : ' readonly') . '>' . h($t['body']) . '</textarea></div>';
        if ($can && $t['vars']) {
            $o .= '<div class="chips ca-wr" aria-label="Put into the text">';
            foreach (array_slice($t['vars'], 0, 14) as $v) $o .= '<button type="button" data-ca-ins="' . h(($v[0] ?? '') === '[' ? $v : '{' . $v . '}') . '"><i class="ic ic-sm i-plus" aria-hidden="true"></i>' . h(['pay_url' => 'Payment link', 'prefs_url' => 'Choices link', 'company_phone' => 'Our phone', 'track_url' => 'Tracking link'][$v] ?? ucfirst(strtolower(str_replace('_', ' ', trim($v, '[]'))))) . '</button>';
            $o .= '</div>';
        }
        if ($can) $o .= '<div class="ca-acts"><button type="submit" class="tbtn pri"><i class="ic i-check" aria-hidden="true"></i>Save text</button>' . ($in ? '' : '<button type="button" class="tbtn" data-ca-test>Test to me</button>')
            . ($t['own'] && empty($t['legacy']) ? '<button type="button" class="tbtn" ' . $post($in ? 'inapp_reset' : 'template_reset', ' data-sl-yes="Use the standard text" data-sl-confirm="Use the standard text again? Your own text for this channel is removed."') . '>Standard text</button>' : '') . '</div>';
        return $o . '</form>';
    }

    /** Tabs of the channels of one message. */
    function ca_msgTabs(array $chs, string $now): string
    {
        $o = '';
        foreach ($chs as $ch) $o .= '<a data-tb-swap href="' . h(sl_url(['ch' => $ch])) . '"' . ($ch === $now ? ' class="on" aria-current="true"' : '') . '>' . ca_msgChannels()[$ch][1] . '</a>';
        return '<nav class="chips" aria-label="Channel">' . $o . '</nav>';
    }

    /** Head, tabs, text and figures of one status. $row: a row of sl_caStatusRows(). */
    function ca_msgStatus(array $row, bool $can, string $web): string
    {
        $ch = isset(ca_msgChannels()[$_GET['ch'] ?? '']) ? $_GET['ch'] : 'whatsapp';
        $v = sl_caTemplateValues((string) $row['key'], 'en');
        $in = $ch === 'inapp';
        $own = $in ? !empty($v['inapp']['custom']) : ($v['sources'][$ch] ?? '') === 'saved';
        $body = $in ? (string) ($v['inapp']['body'] ?? '') : (string) ($v['values'][$ch]['body'] ?? '');
        if ($ch === 'email') $body = (string) (cdp_commTriggerTemplate((string) $row['key'], 'email', 'en')['body'] ?? '');
        $vars = array_keys((array) ($v['tags'][$in ? 'sms' : $ch] ?? []));
        if ($in) $vars = array_values(array_filter($vars, fn($x) => strpos($x, 'pickup_code') !== 0));
        $src = cdp_commTriggerSource((string) $row['key']);
        $bad = sl_tableExists('cdb_message_log') ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_message_log WHERE source = :s AND status = 'failed' AND created_at >= :d", [':s' => $src, ':d' => date('Y-m-01 00:00:00')], 0) : 0;
        return '<div class="ca-h" style="border:0;padding-bottom:8px">' . ca_up() . '<div class="ca-ht"><h2>' . h($row['label']) . '</h2></div><span class="sl-pill ' . ($own ? 'transit' : 'plain') . '">' . ($own ? 'Own text' : 'Standard text') . '</span></div><div class="ca-sd">'
            . ca_msgTabs(array_keys(ca_msgChannels()), $ch)
            . (!empty($row['cells'][$ch]['on']) ? '' : '<div class="note"><i class="ic i-ban" aria-hidden="true"></i><span>' . ca_msgChannels()[$ch][1] . ' is off for this, so nobody gets this text</span></div>')
            . ca_msgText(['key' => (string) $row['key'], 'ch' => $ch, 'label' => $row['label'], 'body' => $body, 'subject' => (string) ($v['values']['email']['subject'] ?? ''), 'vars' => $vars, 'own' => $own, 'on' => !empty($row['cells'][$ch]['on']), 'web' => $web], $can)
            . ca_kv([['This month', sl_num((int) $row['sent'])], ['Did not arrive', sl_num($bad), $bad ? 'dn' : '']]) . '</div>';
    }

    /** What goes for every automatic message: all on or off, quiet hours, standard texts, who may choose. */
    function ca_msgAll(bool $admin): string
    {
        $s = cdp_commSettings();
        $aj = 'ajax/comms/automation_ajax.php';
        $sw = fn($a, $on, $l) => '<button type="button" class="sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($l) . '" ' . ($admin ? 'data-ca-save="' . $aj . '" data-p-action="' . $a . '" data-ca-again' : 'disabled') . '></button>';
        $a = (string) ($s['quiet_start'] ?? ''); $b = (string) ($s['quiet_end'] ?? '');
        $q = '<span class="gi"><i class="ic i-moon" aria-hidden="true"></i></span><span class="tx"><b>Quiet hours</b><small>' . h($a === '' || $b === '' || $a === $b ? 'None, messages go out at once' : $a . ' to ' . $b) . '</small></span>';
        return '<div class="lr"><span class="gi"><i class="ic i-send" aria-hidden="true"></i></span><span class="tx"><b>Automatic messages</b><small>' . (($s['enabled'] ?? '0') === '1' ? 'On' : 'Off, reminders do not go out') . '</small></span>' . $sw('master', ($s['enabled'] ?? '0') === '1', 'Automatic messages') . '</div>'
            . '<div class="lr"><span class="gi"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b>Standard texts</b><small>One written for each status</small></span>' . $sw('drafts', cdp_notifyDraftsOn(), 'Standard texts') . '</div>'
            . ($admin && ($u = ca_open(sl_route('CommsSettings'))) ? '<a class="lr" href="' . h($u) . '">' . $q . '<i class="ic ic-sm i-right" aria-hidden="true"></i></a>' : '<div class="lr">' . $q . '</div>');
    }

    /** The other pages of messages this person may open, for the More panel. $first: rows of the page itself. */
    function ca_msgMore(string $skip, array $first = []): void
    {
        global $user;
        foreach ([['CommsStatuses', 'layers', 'Status messages', 2], ['CommsAutomations', 'bolt', 'Automatic messages', 2], ['CommsOutbox', 'archive', 'Outbox', 0], ['CommsCustomers', 'clock', 'Message history', 0], ['CommsSurveys', 'star', 'Surveys', 2], ['Campaigns', 'users', 'Campaigns', 0],
            ['Broadcast', 'bell', 'App messages', 0], ['MessageTemplates', 'file', 'Old templates', 2], ['NotifyStudio', 'edit', 'Status texts studio', 2], ['CommsCenter', 'message', 'Communication center', 0], ['EmailBuilder', 'mail', 'Email designs', 0], ['MessageCosts', 'dollar', 'Message costs', 0], ['CommsSettings', 'cog', 'Message settings', 3]] as [$b, $ic, $l, $rank])
            if ($b !== $skip && cdp_opsRank($user) >= $rank && ($u = ca_open(sl_route($b)))) $first[] = ['icon' => $ic, 'label' => $l, 'href' => $u];
        $first[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web', 'status' => null, 'ch' => null, 'sel' => null])];
        sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $first)));
    }
}
