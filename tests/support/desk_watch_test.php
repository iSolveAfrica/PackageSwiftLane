<?php
/**
 * WhatsApp chats as tickets, Mr. GEE's reply modes (helpers/wa_desk.php) and the watch over every
 * conversation (helpers/cs_watch.php), with a stubbed provider and a stubbed AI. Needs a scratch database
 * (config/config.php): it writes test chats and tickets, and removes them again.
 * Run: SL_TEST_DB=1 php tests/support/desk_watch_test.php
 */
if (PHP_SAPI !== 'cli' || getenv('SL_TEST_DB') !== '1') {
    fwrite(STDERR, "CLI only, on a scratch database: SL_TEST_DB=1\n");
    exit(2);
}
chdir(dirname(__DIR__, 2));
require_once 'loader.php';
require_once 'helpers/querys.php';
require_once 'helpers/comms.php';
require_once 'helpers/wa_desk.php';
require_once 'helpers/cs_watch.php';

$pass = 0;
$fail = 0;
$ok = function ($name, $cond, $info = '') use (&$pass, &$fail) {
    $cond ? $pass++ : $fail++;
    echo ($cond ? 'ok   ' : 'FAIL ') . $name . ($cond || $info === '' ? '' : '  -> ' . (is_scalar($info) ? $info : json_encode($info))) . "\n";
};
$one = 'cdp_opsOne';
$phone = '233209' . random_int(100000, 999999);
$chat = $phone . '@c.us';

// ---- provider and AI
$sent = [];
$sendOk = true;
$GLOBALS['cdp_umTestTransport'] = function ($method, $path, $p) use (&$sent, &$sendOk) {
    if ($path === 'instance/status') {
        return ['ok' => true, 'http' => 200, 'data' => ['status' => ['accountStatus' => ['status' => 'authenticated', 'substatus' => 'connected']]]];
    }
    if (strpos($path, 'messages/') === 0) {
        if (!$sendOk) {
            return ['ok' => false, 'http' => 400, 'error' => 'refused', 'code' => 'api'];
        }
        $sent[] = $p['body'] ?? '';
        return ['ok' => true, 'http' => 200, 'data' => ['sent' => 'true', 'message' => 'ok', 'id' => count($sent)]];
    }
    return ['ok' => true, 'http' => 200, 'data' => []];
};
$ai = ['reply' => 'Your parcel is ready.', 'sure' => true, 'reason' => ''];
$asked = 0;
$GLOBALS['cdp_commAiTestComplete'] = function () use (&$ai, &$asked) {
    $asked++;
    return ['ok' => true, 'text' => json_encode($ai)];
};
$set = cdp_opsOne("SELECT id, api_ws_url, api_ws_token, active_whatsapp FROM cdb_settings LIMIT 1");
cdp_opsX("UPDATE cdb_settings SET api_ws_url = 'https://api.ultramsg.com/instance1/', api_ws_token = 'test', active_whatsapp = 1");
$keepComm = cdp_commSetting('bot_enabled');
$keep = [];
foreach (['desk_since' => '0', 'desk_tickets' => '1', 'desk_mode' => ''] as $k => $def) {
    $keep[$k] = cdp_umSetting($k, $def);
}
$keepCs = [];
foreach (['watch_on', 'watch_since', 'watch_step', 'watch_tickets', 'watch_remind_min', 'watch_step_min', 'watch_move_min'] as $k) {
    $keepCs[$k] = cdp_csSetting($k, '');
}
$n = 0;
$in = function ($text, $ago = 6, $me = false) use ($chat, $phone, &$n) {
    $n++;
    // Everything before is a minute older, so "6 seconds ago" is after it.
    cdp_opsX("UPDATE cdb_wa_messages SET ts = ts - 60 WHERE chat_id = :c", [':c' => $chat]);
    return cdp_umWebhookIngest(['event_type' => $me ? 'message_create' : 'message_received', 'data' => ['id' => ($me ? 'true' : 'false') . '_' . $chat . '_T' . $phone . $n, 'from' => $me ? '233200000001@c.us' : $chat, 'to' => $me ? $chat : '233200000001@c.us',
        'fromMe' => $me, 'body' => $text, 'type' => 'chat', 'pushname' => 'Esi', 'time' => time() - $ago]]);
};
$chatRow = function () use ($chat) { return cdp_wdChat($chat); };
$ticket = function () use ($chatRow) { return cdp_wdTicket($chatRow()); };
$draft = function () use ($chat) { return cdp_opsOne("SELECT * FROM cdb_wa_drafts WHERE chat_id = :c ORDER BY id DESC LIMIT 1", [':c' => $chat]); };
$mine = [];

try {
    $ok('desk is on', cdp_wdOn());
    cdp_umSettingSet('desk_since', (string) (time() - 3600));
    cdp_umSettingSet('desk_mode', '');
    cdp_umSettingSet('desk_tickets', '1');
    cdp_commSaveSettings(['bot_enabled' => '0']);
    $ok('watch tables', cdp_cwTables());

    // ---- a message becomes a ticket, once
    $ok('ingest', $in('Hello, where is my parcel?') === 'new');
    $ok('mirrored', cdp_wdMirror($chat) === 1);
    $t = $ticket();
    $mine[] = (int) ($t->id ?? 0);
    $ok('ticket opened', $t && $t->channel === 'whatsapp' && strpos($t->subject, 'where is my parcel') !== false, $t);
    $ok('second pass adds nothing', cdp_wdMirror($chat) === 0 && count(cdp_csMessages(null, $t->id, 'staff')) === 1);

    // ---- review first: a draft, nothing sent
    $ok('review by default', cdp_wdMode($chatRow()) === 'review');
    $ok('draft written', cdp_wdThink($chat) === 'pending' && $draft()->body === $ai['reply'], $draft());
    $ok('asked once per message', cdp_wdThink($chat) === '' && $asked === 1);
    $ok('nothing sent', !$sent);
    $r = cdp_wdDraftDecide((int) $draft()->id, 'send', 15, 'Your parcel is ready, Esi.');
    $ok('edited draft sent', $r['ok'] && $sent === ['Your parcel is ready, Esi.'], [$r, $sent]);
    $r = cdp_wdDraftDecide((int) $draft()->id, 'send', 15);
    $ok('second press sends nothing', !$r['ok'] && count($sent) === 1);
    $m = cdp_csMessages(null, $t->id, 'staff');
    $ok('reply on the ticket, by the person', count($m) === 2 && $m[1]['author_type'] === 'staff' && (int) $ticket()->assignee_id === 15, $m);

    // ---- reply from the ticket goes out on WhatsApp, once, without an account
    $in('Thank you. Which office?');
    cdp_wdMirror($chat);
    $r = cdp_csStaffSend((int) $t->id, 15, 'Accra Central.', 'public', ['client_msg_id' => 'w1' . $phone]);
    $ok('ticket reply sent on WhatsApp', !empty($r['ok']) && end($sent) === 'Accra Central.', $r);
    $c = count($sent);
    cdp_csStaffSend((int) $t->id, 15, 'Accra Central.', 'public', ['client_msg_id' => 'w1' . $phone]);
    $ok('same reply twice is sent once', count($sent) === $c);
    cdp_wdMirror($chat);
    $ok('not copied back', count(array_filter(cdp_csMessages(null, $t->id, 'staff'), function ($x) { return $x['body'] === 'Accra Central.'; })) === 1);
    $sendOk = false;
    $r = cdp_csStaffSend((int) $t->id, 15, 'Will fail', 'public', ['client_msg_id' => 'w2' . $phone]);
    $ok('a failed send is not recorded as sent', empty($r['ok']) && !array_filter(cdp_csMessages(null, $t->id, 'staff'), function ($x) { return $x['body'] === 'Will fail'; }), $r);
    $sendOk = true;

    // ---- autopilot: only when allowed; sure goes out, unsure waits for a person
    $in('Is it open today?');
    cdp_wdSetMode($chatRow(), 'auto');
    $ok('autopilot needs permission', cdp_wdMode($chatRow()) === 'review');
    cdp_commSaveSettings(['bot_enabled' => '1']);
    $ok('autopilot on', cdp_wdMode($chatRow()) === 'auto');
    $c = count($sent);
    $ok('sure answer sent', cdp_wdThink($chat) === 'sent' && count($sent) === $c + 1 && end($sent) === $ai['reply'], $draft());
    $ai = ['reply' => 'I am sorry about that.', 'sure' => false, 'reason' => 'Refund'];
    $in('I want my money back', 5);
    $ok('unsure answer waits', cdp_wdThink($chat) === 'pending' && $draft()->reason === 'Refund', $draft());
    $ok('customer told once, chat to review', count($sent) === $c + 2 && strpos(end($sent), 'will reply') !== false && cdp_wdMode($chatRow()) === 'review');
    cdp_wdMirror($chat);
    $w = array_values(array_filter(cdp_cwWaiting(), function ($x) use ($t) { return (int) $x->id === (int) $t->id; }));
    $ok('"someone will reply" is not an answer', count($w) === 1, $w);
    $in('Typed on the phone', 20, true);
    cdp_wdMirror($chat);
    $m = cdp_csMessages(null, $t->id, 'staff');
    $ok('a reply typed on the phone is on the ticket', end($m)['author_type'] === 'staff' && end($m)['body'] === 'Typed on the phone' && $draft()->status === 'superseded', end($m));
    // ---- a person takes over
    cdp_wdSetMode($chatRow(), 'manual');
    $in('Hello?', 5);
    $ok('taken over: Mr. GEE stays out', cdp_wdThink($chat) === '' && $draft()->status === 'superseded');

    // ---- the watch: remind, step in, move
    cdp_csX("INSERT INTO cdb_users (username, password, email, fname, lname, userlevel, active) VALUES (:u, 'x', :e, 'Kofi', 'Test', 2, 1)", [':u' => 'cw' . $phone, ':e' => 'cw' . $phone . '@example.test']);
    $kofi = (int) (cdp_csOne("SELECT id FROM cdb_users WHERE username = :u", [':u' => 'cw' . $phone])->id ?? 0);
    cdp_csX("INSERT INTO cdb_cs_teams (name, assign_mode, created_at) VALUES ('Watch test', 'manual', :n)", [':n' => cdp_csNow()]);
    $team = (int) cdp_csOne("SELECT MAX(id) AS i FROM cdb_cs_teams")->i;
    cdp_csX("INSERT INTO cdb_cs_team_members (team_id, user_id, capacity) VALUES (:t, 15, 50), (:t2, :k, 50)", [':t' => $team, ':t2' => $team, ':k' => $kofi]);
    cdp_csTicketUpdate((int) $t->id, ['team_id' => $team, 'assignee_id' => 15], 'system', null);
    foreach (['watch_on' => '1', 'watch_step' => '1', 'watch_remind_min' => '10', 'watch_step_min' => '20', 'watch_move_min' => '45', 'watch_since' => cdp_csNow(-86400)] as $k => $v) {
        cdp_csSettingSet($k, $v);
    }
    cdp_csSettings(true);
    cdp_wdMirror($chat);
    $age = function ($min) use ($t) { // the waiting message is now this old
        $a = (int) (cdp_csOne("SELECT MAX(id) AS i FROM cdb_cs_messages WHERE ticket_id = :t AND author_type = 'staff'", [':t' => (int) $t->id])->i ?? 0);
        cdp_csX("UPDATE cdb_cs_messages SET created_at = :n WHERE ticket_id = :t AND id > :a AND author_type = 'customer'", [':n' => cdp_csNow(-$min * 60), ':t' => (int) $t->id, ':a' => $a]);
    };
    $w = function () use ($t) { return cdp_csOne("SELECT * FROM cdb_cs_watch WHERE ticket_id = :t", [':t' => (int) $t->id]); };
    $age(5);
    cdp_cwSweep(3);
    $ok('five minutes: nothing', (int) $w()->level === 0, $w());
    $age(12);
    cdp_cwSweep(3);
    cdp_cwSweep(3);
    $ok('reminded once', (int) $w()->level === 1 && strpos((string) $w()->last_act, 'Reminded') === 0, $w());
    $ai = ['reply' => 'Hmm', 'sure' => false, 'reason' => 'Refund'];
    $c = count($sent);
    $age(22);
    cdp_cwSweep(3);
    $ok('steps in, unsure: customer told, draft kept', (int) $w()->level === 2 && count($sent) === $c + 1 && strpos(end($sent), 'Sorry for the wait') === 0 && $draft()->status === 'pending', [$w(), $sent, $draft()]);
    $age(50);
    cdp_cwSweep(3);
    $ok('still waiting: moved to a free colleague', (int) $w()->level === 3 && (int) $ticket()->assignee_id === $kofi, $w());
    $ai = ['reply' => 'We open until 5 pm.', 'sure' => true, 'reason' => ''];
    $in('Anyone there?', 5);
    cdp_wdMirror($chat);
    cdp_csStaffSend((int) $t->id, 15, 'Yes, one moment.', 'public', ['client_msg_id' => 'w3' . $phone]);
    cdp_cwSweep(3);
    $ok('answered by a person: not waiting', !array_filter(cdp_cwWaiting(), function ($x) use ($t) { return (int) $x->id === (int) $t->id; }));
    sleep(1);
    $in('Until when are you open?', 0);
    cdp_wdMirror($chat);
    $age(25);
    $c = count($sent);
    cdp_cwSweep(3);
    $ok('nobody answered: Mr. GEE does', count($sent) === $c + 1 && end($sent) === 'We open until 5 pm.' && strpos((string) $w()->last_act, 'answered for') !== false, [$w(), array_slice($sent, -2)]);
    cdp_cwSweep(3);
    $ok('and only once', count($sent) === $c + 1);

    // ---- a web chat a person took and left
    $cv = cdp_csConvCreate(902, 'web', 'Test');
    $cv = is_object($cv) ? (int) $cv->id : (int) $cv;
    cdp_csMessageAdd($cv, null, 'customer', 902, 'Can I talk to someone?', 'public');
    cdp_csX("UPDATE cdb_cs_messages SET created_at = :n WHERE conversation_id = :c", [':n' => cdp_csNow(-1500), ':c' => $cv]);
    cdp_csX("UPDATE cdb_cs_conversations SET last_customer_at = :n WHERE id = :c", [':n' => cdp_csNow(-1500), ':c' => $cv]);
    cdp_cwTicketAll();
    $wt = (int) cdp_csConv($cv)->ticket_id;
    $mine[] = $wt;
    $ok('a web chat has a ticket without a person', $wt > 0 && !cdp_csTicket($wt)->assignee_id);
    cdp_csHandover($cv, 'Asked for a person');
    cdp_csAccept($cv, 15);
    cdp_csX("UPDATE cdb_cs_conversations SET handover_at = :n, accepted_at = :n2 WHERE id = :c", [':n' => cdp_csNow(-1500), ':n2' => cdp_csNow(-1400), ':c' => $cv]);
    cdp_cwSweep(5);
    $last = cdp_csMessages($cv, $wt, 'customer');
    $last = end($last);
    $ok('Mr. GEE answers the silent web chat', $last['author_type'] === 'king' && $last['body'] === 'We open until 5 pm.' && cdp_csConv($cv)->owner_state === 'ai_active', $last);


    // ---- the same number, or only the same ending
    $ok('024… and 233… are one number', cdp_umSamePhone('024 111 2233', '233241112233') && cdp_umSamePhone('+233 24 111 2233', '0241112233'));
    $ok('another area code is another person', !cdp_umSamePhone('614 555 1234', '12145551234') && cdp_umSamePhone('(214) 555-1234', '12145551234') && !cdp_umSamePhone('0241112233', '12241112233'));

    // ---- a second chat: the rarer turns
    $chat0 = $chat; $phone0 = $phone;
    $phone = '233208' . random_int(100000, 999999); $chat = $phone . '@c.us';
    $in2 = function ($text, $ago = 6, $me = false) use (&$chat, &$phone, &$n) {
        $n++;
        cdp_opsX("UPDATE cdb_wa_messages SET ts = ts - 60 WHERE chat_id = :c", [':c' => $chat]);
        return cdp_umWebhookIngest(['event_type' => $me ? 'message_create' : 'message_received', 'data' => ['id' => ($me ? 'true' : 'false') . '_' . $chat . '_U' . $phone . $n, 'from' => $me ? '233200000001@c.us' : $chat, 'to' => $me ? $chat : '233200000001@c.us',
            'fromMe' => $me, 'body' => $text, 'type' => 'chat', 'pushname' => 'Ama', 'time' => time() - $ago]]);
    };
    $row2 = function () use (&$chat) { return cdp_wdChat($chat); };
    $draft2 = function () use (&$chat) { return cdp_opsOne("SELECT * FROM cdb_wa_drafts WHERE chat_id = :c ORDER BY id DESC LIMIT 1", [':c' => $chat]); };
    $ai = ['reply' => 'You owe [amount].', 'sure' => true, 'reason' => ''];
    $in2('What do I owe?');
    cdp_wdMirror($chat);
    $mine[] = $t2 = (int) $row2()->cs_ticket_id;
    cdp_wdThink($chat);
    $ok('a reply with a hole in it is never "sure"', (string) $draft2()->reason !== '', $draft2());
    $c = count($sent);
    $ok('stepping in never sends it', cdp_wdStepIn($chat) === 'held' && count($sent) === $c + 1 && strpos(end($sent), 'Sorry for the wait') === 0, end($sent));
    $ok('and says so once', cdp_wdStepIn($chat) === 'held' && count($sent) === $c + 1);
    $ai = ['reply' => 'You owe nothing.', 'sure' => true, 'reason' => ''];
    $ok('another reply after "someone will reply"', cdp_wdThink($chat, true) === 'pending' && $draft2()->body === 'You owe nothing.', $draft2());
    $old = (int) $draft2()->id;
    $in2('Never mind, cancel it', 0);
    $r = cdp_wdDraftDecide($old, 'send', 15);
    $ok('an outdated draft is not sent', !$r['ok'] && !empty($r['gone']) && count($sent) === $c + 1, $r);
    // the app's own code message
    cdp_opsX("INSERT INTO cdb_message_log (created_at, channel, source, source_label, body, recipient_to, status, sent_by, sent_by_name, sent_by_role, ip, endpoint) VALUES (:n, 'whatsapp', 'pickup_code', 'x', 'Your pickup code: ••••', :p, 'sent', 0, '', '', '', '')", [':n' => date('Y-m-d H:i:s'), ':p' => '+' . $phone]);
    $in2('Your pickup code: 877404', 12, true);
    cdp_wdMirror($chat);
    $ok('a code sent by the app never lands on the ticket', !array_filter(cdp_csMessages(null, $t2, 'staff'), function ($x) { return strpos($x['body'], '877404') !== false; }));
    // STOP on autopilot
    cdp_wdSetMode($row2(), 'auto');
    $in2('STOP', 8);
    cdp_wdSetMode($row2(), 'auto');
    $ai = ['reply' => 'Hm.', 'sure' => false, 'reason' => 'Complaint'];
    $in2('Where is my box?', 6);
    $c = count($sent);
    cdp_wdThink($chat);
    $ok('a number that said STOP gets nothing by itself', in_array($phone, cdp_umStoppedPhones([$phone]), true) && count($sent) === $c && $draft2()->reason === 'This number replied STOP', [$draft2(), array_slice($sent, $c)]);
    // without tickets a reply on the phone still ends autopilot
    cdp_umSettingSet('desk_tickets', '0');
    cdp_wdSetMode($row2(), 'auto');
    $in2('I am on it', 40, true);
    cdp_wdMirror($chat);
    $ok('tickets off: a person on the phone still takes the chat', cdp_wdMode($row2()) === 'review');
    cdp_umSettingSet('desk_tickets', '1');
    // two files, the second refused
    $files = [];
    foreach (['a', 'b'] as $k) {
        file_put_contents(cdp_csFileDir() . '/dwt_' . $k . '.txt', $k);
        $files[] = $tok = md5('dwt' . $k . $phone);
        cdp_csX("INSERT INTO cdb_cs_files (token, stored_name, original_name, mime, size_bytes, uploaded_by, created_at) VALUES (:t, :s, :o, 'text/plain', 1, 15, :n)", [':t' => $tok, ':s' => 'dwt_' . $k . '.txt', ':o' => $k . '.txt', ':n' => cdp_csNow()]);
    }
    $k = 0;
    $was = $GLOBALS['cdp_umTestTransport'];
    $GLOBALS['cdp_umTestTransport'] = function ($m, $p, $x) use ($was, &$k) {
        return strpos($p, 'messages/') === 0 && ++$k === 2 ? ['ok' => false, 'http' => 400, 'error' => 'too big', 'code' => 'api'] : $was($m, $p, $x);
    };
    $r = cdp_csStaffSend($t2, 15, 'Two files', 'reply', ['client_msg_id' => 'w9' . $phone, 'attachments' => [['token' => $files[0], 'name' => 'a.txt'], ['token' => $files[1], 'name' => 'b.txt']]]);
    $GLOBALS['cdp_umTestTransport'] = $was;
    $m = cdp_csMessages(null, $t2, 'staff');
    $ok('half-sent files: recorded with a warning', !empty($r['ok']) && strpos((string) ($r['warning'] ?? ''), 'b.txt') !== false && end($m)['body'] === 'Two files' && count(end($m)['attachments'] ?? end($m)['files'] ?? []) === 1, [$r, end($m)]);

    // ---- a chat Mr. GEE had, handed over: a normal ticket from then on
    cdp_csSettings(true);
    $cv2 = cdp_csConvCreate(902, 'web', 'Test');
    cdp_csX("UPDATE cdb_cs_conversations SET owner_state = 'ai_active' WHERE id = :c", [':c' => $cv2]);
    cdp_csMessageAdd($cv2, null, 'customer', 902, 'My parcel is lost', 'public');
    cdp_csMessageAdd($cv2, null, 'king', null, 'I will ask the team.', 'public');
    cdp_csX("UPDATE cdb_cs_messages SET created_at = :n WHERE conversation_id = :c", [':n' => cdp_csNow(-7200), ':c' => $cv2]);
    cdp_csX("UPDATE cdb_cs_conversations SET last_customer_at = :n WHERE id = :c", [':n' => cdp_csNow(-7200), ':c' => $cv2]);
    cdp_cwTicketAll();
    $mine[] = $q = (int) cdp_csConv($cv2)->ticket_id;
    cdp_csHandover($cv2, 'Lost', 'king', null, ['priority' => 'high', 'subject' => 'Lost parcel']);
    $k = cdp_csTicket($q);
    $ok('a quiet ticket is routed at the handover', $k->priority === 'high' && $k->subject === 'Lost parcel' && cdp_csTs($k->sla_first_due) > time(), $k);
    $wait = function () use ($q) { $x = array_values(array_filter(cdp_cwWaiting(), function ($x) use ($q) { return (int) $x->id === $q; })); return $x ? $x[0]->wait_key . $x[0]->wait_since : ''; };
    $a = $wait();
    $ok('the wait starts at the handover, not at an older answer', $a !== '' && time() - cdp_csTs(substr($a, -19)) < 60, $a);
    cdp_csMessageAdd($cv2, $q, 'customer', 902, 'Anyone there?', 'public');
    cdp_csMessageAdd($cv2, $q, 'king', null, 'Thanks, added.', 'public', ['meta' => ['kind' => 'queued_ack']]);
    $ok('writing again does not restart the wait', $a !== '' && $a === $wait(), [$a, $wait()]);

    // ---- the AI is out for a moment: asked again in the next pass
    cdp_csTicketUpdate($q, ['team_id' => $team], 'system', null);
    cdp_csX("UPDATE cdb_cs_events SET created_at = :n WHERE conversation_id = :c", [':n' => cdp_csNow(-21 * 60), ':c' => $cv2]);
    cdp_csX("UPDATE cdb_cs_conversations SET handover_at = :n WHERE id = :c", [':n' => cdp_csNow(-21 * 60), ':c' => $cv2]);
    cdp_csX("UPDATE cdb_cs_messages SET created_at = :n WHERE conversation_id = :c", [':n' => cdp_csNow(-21 * 60), ':c' => $cv2]);
    $aiWas = $GLOBALS['cdp_commAiTestComplete'];
    $GLOBALS['cdp_commAiTestComplete'] = function () { return ['ok' => false, 'error' => 'timeout']; };
    cdp_cwSweep(5);
    $lv = function () use ($q) { return (int) (cdp_csOne("SELECT level FROM cdb_cs_watch WHERE ticket_id = :t", [':t' => $q])->level ?? -1); };
    $ok('no answer from the AI: tried again later', $lv() === 1, $lv());
    $GLOBALS['cdp_commAiTestComplete'] = $aiWas;
    $ai = ['reply' => 'We found it.', 'sure' => true, 'reason' => ''];
    cdp_cwSweep(5);
    $m = cdp_csMessages($cv2, $q, 'customer');
    $ok('and answered then', end($m)['body'] === 'We found it.', end($m));
    cdp_csAccept($cv2, 15, true);
    $ok('a colleague who just took an answered chat is not late', $wait() === '', $wait());
    // a picture without words, and an answer Mr. GEE is not sure of
    cdp_csX("UPDATE cdb_cs_conversations SET owner_state = 'ai_active' WHERE id = :c", [':c' => $cv2]);
    cdp_csMessageAdd($cv2, $q, 'customer', 902, '', 'public', ['attachments' => [['token' => 'x', 'name' => 'box.jpg']]]);
    $ai = ['reply' => 'I cannot see it.', 'sure' => false, 'reason' => 'Picture'];
    $tk = array_values(array_filter(cdp_cwWaiting(), function ($x) use ($q) { return (int) $x->id === $q; }))[0] ?? null;
    $c = $asked;
    $ok('a picture without words is handled once, by a person', $tk && cdp_cwAnswer($tk) === 'held' && cdp_csConv($cv2)->owner_state === 'handoff_queued' && $asked === $c + 1, [$tk->wait_key ?? '', $asked - $c]);
    $tk = array_values(array_filter(cdp_cwWaiting(), function ($x) use ($q) { return (int) $x->id === $q; }))[0] ?? null;
    $ok('and "sorry for the wait" is said once', $tk && cdp_cwAnswer($tk) === 'held' && count(array_filter(cdp_csMessages($cv2, $q, 'customer'), function ($x) { return strpos($x['body'], 'Sorry for the wait. Your message') === 0; })) === 1 && $asked === $c + 1);

    // ---- the connection dropped after WhatsApp had taken the reply
    $ai = ['reply' => 'It arrives Friday.', 'sure' => true, 'reason' => ''];
    cdp_wdSetMode($row2(), 'review');
    $in2('When does it come?', 8);
    cdp_wdThink($chat);
    $GLOBALS['cdp_umTestTransport'] = function ($m, $p, $x) use ($was) { return strpos($p, 'messages/') === 0 ? ['ok' => false, 'http' => 0, 'error' => 'timeout', 'code' => 'transport'] : $was($m, $p, $x); };
    $id = (int) $draft2()->id;
    $r = cdp_wdDraftDecide($id, 'send', 15);
    $GLOBALS['cdp_umTestTransport'] = $was;
    cdp_wdMirror($chat);
    $ok('no confirmation: said so', !$r['ok'] && strpos($r['error'], 'may have been sent') !== false, $r);
    $n++;
    cdp_umWebhookIngest(['event_type' => 'message_create', 'data' => ['id' => 'true_' . $chat . '_V' . $n, 'from' => '233200000001@c.us', 'to' => $chat, 'fromMe' => true, 'body' => 'It arrives Friday.', 'type' => 'chat', 'time' => time()]]);
    $c = count($sent);
    $r = cdp_wdDraftDecide($id, 'send', 15);
    $ok('it had arrived: not sent twice', $r['ok'] && !empty($r['duplicate']) && count($sent) === $c, $r);
    cdp_wdMirror($chat);
    $m = cdp_csMessages(null, $t2, 'staff');
    $ok('and it is on the ticket', end($m)['body'] === 'It arrives Friday.' && (int) end($m)['author_id'] === 15, end($m));

    // ---- the page
    $b = cdp_cwBoard();
    $ok('board', isset($b['stats']['waiting']) && count($b['feed']) > 0);
    $ok('order of steps checked', !cdp_cwSave(['on' => 1, 'remind' => 30, 'step_min' => 20, 'move' => 45], 15)['ok']);
} catch (Throwable $e) {
    $ok('no exception', false, $e->getMessage() . ' ' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    foreach (array_filter(array_unique($mine)) as $id) {
        foreach (['cdb_cs_messages', 'cdb_cs_events', 'cdb_cs_ticket_tags', 'cdb_cs_followers', 'cdb_cs_outbox', 'cdb_cs_watch', 'cdb_wa_tickets'] as $tb) {
            cdp_csX("DELETE FROM $tb WHERE ticket_id = :i", [':i' => $id]);
        }
        cdp_csX("DELETE FROM cdb_cs_tickets WHERE id = :i", [':i' => $id]);
    }
    if (!empty($cv2)) {
        cdp_csX("DELETE FROM cdb_cs_conversations WHERE id = :i", [':i' => $cv2]);
    }
    foreach (['a', 'b'] as $k) {
        @unlink(cdp_csFileDir() . '/dwt_' . $k . '.txt');
    }
    cdp_csX("DELETE FROM cdb_cs_files WHERE stored_name LIKE 'dwt\\_%'");
    if (!empty($cv)) {
        cdp_csX("DELETE FROM cdb_cs_conversations WHERE id = :i", [':i' => $cv]);
    }
    if (!empty($team)) {
        cdp_csX("DELETE FROM cdb_cs_team_members WHERE team_id = :i", [':i' => $team]);
        cdp_csX("DELETE FROM cdb_cs_teams WHERE id = :i", [':i' => $team]);
        cdp_csX("DELETE FROM cdb_users WHERE id = :i", [':i' => $kofi]);
    }
    foreach (array_filter([[$phone, $chat], isset($chat0) ? [$phone0, $chat0] : null]) as [$phone, $chat]) {
        cdp_opsX("DELETE m FROM cdb_comm_messages m JOIN cdb_comm_threads t ON t.id = m.thread_id WHERE t.phone = :p", [':p' => $phone]);
        cdp_opsX("DELETE FROM cdb_comm_threads WHERE phone = :p", [':p' => $phone]);
        foreach (['cdb_wa_messages', 'cdb_wa_drafts', 'cdb_wa_chats'] as $tb) {
            cdp_opsX("DELETE FROM $tb WHERE chat_id = :c", [':c' => $chat]);
        }
        cdp_opsX("DELETE FROM cdb_comm_optouts WHERE address = :p OR address = :p2", [':p' => $phone, ':p2' => '+' . $phone]);
        cdp_opsX("DELETE FROM cdb_message_log WHERE recipient_to = :p", [':p' => '+' . $phone]);
    }
    cdp_opsX("UPDATE cdb_settings SET api_ws_url = :u, api_ws_token = :t, active_whatsapp = :a", [':u' => $set->api_ws_url, ':t' => $set->api_ws_token, ':a' => $set->active_whatsapp]);
    cdp_commSaveSettings(['bot_enabled' => $keepComm]);
    foreach ($keep as $k => $v) {
        cdp_umSettingSet($k, $v);
    }
    foreach ($keepCs as $k => $v) {
        cdp_csSettingSet($k, $v);
    }
}
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
