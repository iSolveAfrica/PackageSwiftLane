<?php
// *************************************************************************
// * Mr. GEE's watch: no customer conversation is left without an answer.  *
// *                                                                       *
// * Every conversation is a ticket (web chat, request form, WhatsApp).    *
// * As long as a customer waits for an answer, the ticket climbs:         *
// *   0  Mr. GEE reads it once: topic, language, mood; an upset customer  *
// *      gets half the waiting times and the team leads are told          *
// *   1  after watch_remind_min: the owner is reminded; without an owner  *
// *      the ticket goes to the available colleague with the least work   *
// *   2  after watch_step_min: Mr. GEE answers. Sure of the answer: it    *
// *      goes out. Not sure: the customer hears a colleague will reply    *
// *   3  after watch_move_min, still unanswered: another colleague gets   *
// *      the ticket and the team leads are told                           *
// * A person's answer ends it. "Someone will reply" lines do not count as *
// * an answer (message meta kind 'hold').                                 *
// *                                                                       *
// * Runs in cron/support_worker.php and, at most every 30 seconds, after  *
// * the answer to an open staff page. Minutes are support settings        *
// * (cdp_csSettingDefaults), changed on the Live Watch page.              *
// * Conversations from before the watch was switched on are only shown.   *
// *************************************************************************

require_once __DIR__ . '/support.php';

if (!function_exists('cdp_cwOn')) {

    /** The channels a customer writes on; phone and branch tickets are written by staff. */
    define('CDP_CW_CHANNELS', "'web','portal','whatsapp','email'");

    function cdp_cwTables()
    {
        static $ok = null;
        if ($ok === null) {
            $ok = cdp_csEnsureTables() && (cdp_csOne("SELECT setting_value AS v FROM cdb_cs_settings WHERE setting_key = 'watch_since'") || cdp_csX("CREATE TABLE IF NOT EXISTS cdb_cs_watch (
                ticket_id INT NOT NULL, wait_key VARCHAR(40) NOT NULL DEFAULT '', wait_since DATETIME NULL, level TINYINT NOT NULL DEFAULT 0,
                mood VARCHAR(10) NOT NULL DEFAULT '', note VARCHAR(255) NULL, read_at DATETIME NULL, acted_at DATETIME NULL, last_act VARCHAR(255) NULL,
                PRIMARY KEY (ticket_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci")['ok']);
            if ($ok && cdp_csSetting('watch_since', '') === '') {
                cdp_csSettingSet('watch_since', cdp_csNow()); // older conversations are shown, never acted on
                cdp_csSettings(true);
            }
        }
        return (bool) $ok;
    }

    function cdp_cwOn()
    {
        return cdp_cwTables() && cdp_csSetting('watch_on', '1') === '1';
    }

    /** The minutes of the three steps, always rising. */
    function cdp_cwMinutes()
    {
        $a = max(1, (int) cdp_csSetting('watch_remind_min', '10'));
        $b = max($a + 1, (int) cdp_csSetting('watch_step_min', '20'));
        return [$a, $b, max($b + 1, (int) cdp_csSetting('watch_move_min', '45'))];
    }

    /**
     * Conversations where the customer waits for an answer, longest first.
     * Each: the ticket row + owner_state, wait_key, wait_since, w_level, w_mood, w_note.
     * A chat Mr. GEE handed over waits from then on; a ticket without messages from its creation.
     */
    function cdp_cwWaiting($days = 7, $limit = 200)
    {
        // The last message of a kind, on the ticket or in its chat: two look-ups, so each can use its index.
        $max = function ($who) {
            $q = "COALESCE((SELECT MAX(m.id) FROM cdb_cs_messages m WHERE m.%s AND m.visibility = 'public' AND $who), 0)";
            return 'GREATEST(' . str_replace('%s', 'ticket_id = t.id', $q) . ', ' . str_replace('%s', 'conversation_id = t.conversation_id', $q) . ')';
        };
        $answer = "(m.author_type = 'staff' OR (m.author_type = 'king' AND COALESCE(m.meta, '') NOT REGEXP '\"kind\": *\"(hold|reclaim|queued_ack|queued_identity)\"'))";
        $rows = cdp_csQ("SELECT t.*, c.owner_state, c.handover_at, c.owner_user_id, w.wait_key AS w_key, w.level AS w_level, w.mood AS w_mood, w.note AS w_note, w.last_act AS w_act, w.read_at AS w_read, w.wait_since AS w_since,
                " . $max($answer) . " AS ans_id,
                " . $max("m.author_type = 'staff'") . " AS staff_id,
                " . $max("m.author_type = 'customer'") . " AS cust_id
            FROM cdb_cs_tickets t LEFT JOIN cdb_cs_conversations c ON c.id = t.conversation_id LEFT JOIN cdb_cs_watch w ON w.ticket_id = t.id
            WHERE t.disposition = 'none' AND t.is_internal = 0 AND t.merged_into IS NULL AND t.channel IN (" . CDP_CW_CHANNELS . ")
                AND t.status IN ('new','open','pending_internal') AND t.last_activity_at >= :d
            ORDER BY t.last_activity_at DESC LIMIT 500", [':d' => cdp_csNow(-$days * 86400)]);
        $out = [];
        foreach ($rows as $t) {
            $h = (int) $t->ans_id > (int) $t->staff_id && in_array($t->owner_state, ['handoff_queued', 'human_active'], true) ? cdp_cwPromised((int) $t->conversation_id) : null;
            if ($h) {
                // Promised a person, and none has written yet: one wait, however often the customer writes meanwhile.
                $t->wait_key = 'h' . (int) $h->id;
                $t->wait_since = (string) $h->created_at;
            } elseif ((int) $t->cust_id > (int) $t->ans_id) {
                $m = cdp_csOne("SELECT id, created_at FROM cdb_cs_messages m WHERE (m.ticket_id = :t OR m.conversation_id = :c) AND m.visibility = 'public' AND m.author_type = 'customer' AND m.id > :a ORDER BY m.id LIMIT 1",
                    [':t' => (int) $t->id, ':c' => (int) $t->conversation_id, ':a' => (int) $t->ans_id]);
                $t->wait_key = 'm' . (int) $m->id;
                $t->wait_since = (string) $m->created_at;
            } elseif (!(int) $t->ans_id && !(int) $t->cust_id && !$t->first_response_at) {
                $t->wait_key = 't';
                $t->wait_since = (string) $t->created_at;
            } else {
                continue;
            }
            $t->w_level = $t->w_key === $t->wait_key ? (int) $t->w_level : 0;
            $out[] = $t;
        }
        usort($out, function ($a, $b) { return strcmp($a->wait_since, $b->wait_since); });
        return array_slice($out, 0, $limit);
    }

    /** When Mr. GEE last passed this chat to the queue (its event), or null when a person came into it another way. */
    function cdp_cwPromised($convId)
    {
        foreach (cdp_csQ("SELECT id, event_type, data, created_at FROM cdb_cs_events WHERE conversation_id = :c AND event_type LIKE 'ownership.%' ORDER BY id DESC LIMIT 12", [':c' => (int) $convId]) as $e) {
            if (in_array(cdp_csDecode($e->data)['from'] ?? '', ['ai_active', 'resolved'], true)) { // moves between people do not start a new wait
                return $e->event_type === 'ownership.handoff_queued' ? $e : null;
            }
        }
        return null;
    }

    /** One pass. $ai: how many times Mr. GEE may be asked in it. Returns what was done. */
    function cdp_cwSweep($ai = 3)
    {
        $did = ['tickets' => 0, 'read' => 0, 'reminded' => 0, 'answered' => 0, 'moved' => 0];
        if (!cdp_cwOn() || (int) (cdp_csOne("SELECT GET_LOCK('swl-cs-watch', 0) AS l")->l ?? 0) !== 1) {
            return $did;
        }
        try {
            $did['tickets'] = cdp_cwTicketAll();
            list($m1, $m2, $m3) = cdp_cwMinutes();
            $since = (string) cdp_csSetting('watch_since', '');
            foreach (cdp_cwWaiting(2) as $t) {
                if ($t->wait_since < $since) {
                    continue; // from before the watch
                }
                cdp_csX("INSERT INTO cdb_cs_watch (ticket_id, wait_key, wait_since, level) VALUES (:t, :k, :s, 0)
                    ON DUPLICATE KEY UPDATE level = IF(wait_key = VALUES(wait_key), level, 0), last_act = IF(wait_key = VALUES(wait_key), last_act, NULL), wait_since = VALUES(wait_since), wait_key = VALUES(wait_key)",
                    [':t' => (int) $t->id, ':k' => $t->wait_key, ':s' => $t->wait_since]);
                $king = $t->owner_state === 'ai_active'; // Mr. GEE has this chat: nobody else is asked, unless he does not answer
                if (!$king && $ai > 0 && (!$t->w_read || $t->w_key !== $t->wait_key) && cdp_cwRead($t)) {
                    $did['read']++;
                    $ai--;
                }
                $real = (time() - cdp_csTs($t->wait_since)) / 60;
                $min = $real * ($t->w_mood === 'upset' ? 2 : 1); // upset: everything twice as soon
                if (!$king && $t->w_level < 1 && $min >= $m1 && cdp_cwClaim($t, 1)) {
                    cdp_cwRemind($t);
                    $did['reminded']++;
                }
                if ($t->w_level < 2 && $min >= ($at = $king ? min(5, $m2) : $m2) && cdp_csSetting('watch_step', '1') === '1' && $ai > 0 && $real < 24 * 60 && cdp_cwClaim($t, 2)) {
                    $ai--;
                    $r = cdp_cwStepIn($t, $min < $m3, $min < $at + 5);
                    if ($r === 'sent') {
                        $did['answered']++;
                        continue;
                    }
                    if ($r === 'again') { // the conversation moved on, or the AI was out for a moment: next pass
                        cdp_csX("UPDATE cdb_cs_watch SET level = 1 WHERE ticket_id = :t AND wait_key = :k AND level = 2", [':t' => (int) $t->id, ':k' => $t->wait_key]);
                        continue;
                    }
                }
                if ($t->w_level < 3 && $min >= $m3 && ($t->w_level === 2 || $real >= 24 * 60 || cdp_csSetting('watch_step', '1') !== '1') && cdp_cwClaim($t, 3)) {
                    cdp_cwMove($t);
                    $did['moved']++;
                }
            }
        } finally {
            cdp_csOne("SELECT RELEASE_LOCK('swl-cs-watch') AS l");
        }
        return $did;
    }

    /** Takes a step once, even with two workers. */
    function cdp_cwClaim($t, $level)
    {
        $r = cdp_csX("UPDATE cdb_cs_watch SET level = :l, acted_at = :n WHERE ticket_id = :t AND wait_key = :k AND level < :l2",
            [':l' => $level, ':l2' => $level, ':n' => cdp_csNow(), ':t' => (int) $t->id, ':k' => $t->wait_key]);
        if ($r['rows'] === 1) {
            $t->w_level = $level;
            return true;
        }
        return false;
    }

    /** What the watch did, on the ticket's history and the Live Watch page. */
    function cdp_cwDid($t, $what, $text)
    {
        cdp_csX("UPDATE cdb_cs_watch SET last_act = :a WHERE ticket_id = :t", [':a' => cdp_csClip($text, 250), ':t' => (int) $t->id]);
        cdp_csEvent('watch.' . $what, (int) $t->id, $t->conversation_id ?: null, 'king', null, ['text' => $text]);
    }

    /** Web chats Mr. GEE answers alone get a ticket too, quietly; a finished one is closed after half a day. */
    function cdp_cwTicketAll()
    {
        if (cdp_csSetting('watch_tickets', '1') !== '1') {
            return 0;
        }
        $n = 0;
        $since = (string) cdp_csSetting('watch_since', '');
        foreach (cdp_csQ("SELECT c.* FROM cdb_cs_conversations c WHERE c.ticket_id IS NULL AND c.customer_id IS NOT NULL AND c.last_customer_at >= :s AND c.last_customer_at < :q
                AND EXISTS (SELECT 1 FROM cdb_cs_messages m WHERE m.conversation_id = c.id AND m.author_type = 'customer' AND m.created_at >= :s2) LIMIT 20", [':s' => $since, ':s2' => $since, ':q' => cdp_csNow(-60)]) as $c) {
            // An old chat that goes on now starts now: its deadlines count from the first message since the watch.
            $first = cdp_csOne("SELECT id, body, created_at FROM cdb_cs_messages WHERE conversation_id = :c AND author_type = 'customer' AND created_at >= :s ORDER BY id LIMIT 1", [':c' => (int) $c->id, ':s' => $since]);
            $king = cdp_csOne("SELECT MIN(created_at) AS t FROM cdb_cs_messages WHERE conversation_id = :c AND author_type = 'king' AND id > :f", [':c' => (int) $c->id, ':f' => (int) $first->id]);
            $id = cdp_csTicketCreate(['conversation_id' => (int) $c->id, 'customer_id' => (int) $c->customer_id, 'subject' => cdp_csClip(preg_replace('/\s+/', ' ', (string) $first->body), 120) ?: 'Chat with ' . cdp_kingName(),
                'channel' => (string) $c->channel, 'language' => (string) ($c->language ?: 'en'), 'created_at' => (string) $first->created_at], 'system', null, ['skip_ack' => 1, 'quiet' => 1]);
            if ($id) {
                cdp_csX("UPDATE cdb_cs_tickets SET status = 'open', first_response_at = :f WHERE id = :i", [':f' => $king && $king->t ? $king->t : null, ':i' => $id]);
                if ($c->owner_state === 'resolved') { // solved before it had a ticket
                    cdp_csTicketUpdate($id, ['status' => 'resolved', 'resolution_summary' => 'Answered by ' . cdp_kingName()], 'king', null, null, ['quiet' => 1, 'no_rules' => 1, 'reason' => 'The chat is solved']);
                } elseif (in_array($c->owner_state, ['handoff_queued', 'human_active'], true)) {
                    cdp_csQuietRoute($id); // a person has it already
                }
                $n++;
            }
        }
        foreach (cdp_csQ("SELECT t.id FROM cdb_cs_tickets t JOIN cdb_cs_conversations c ON c.id = t.conversation_id AND c.owner_state = 'ai_active'
                WHERE t.status = 'open' AND t.assignee_id IS NULL AND t.created_at >= :s AND t.human_first_response_at IS NULL AND c.last_message_at < :q
                AND (SELECT m.author_type FROM cdb_cs_messages m WHERE m.conversation_id = c.id AND m.visibility = 'public' ORDER BY m.id DESC LIMIT 1) = 'king' LIMIT 50", [':s' => $since, ':q' => cdp_csNow(-43200)]) as $t) {
            cdp_csTicketUpdate((int) $t->id, ['status' => 'resolved', 'resolution_summary' => 'Answered by ' . cdp_kingName()], 'king', null, null, ['quiet' => 1, 'no_rules' => 1, 'reason' => 'Answered; the customer did not write again']);
        }
        return $n;
    }

    /** Mr. GEE reads a waiting conversation once: topic, language, mood. Priority only goes up. */
    function cdp_cwRead($t)
    {
        require_once __DIR__ . '/support_king.php';
        cdp_csX("UPDATE cdb_cs_watch SET read_at = :n WHERE ticket_id = :t", [':n' => cdp_csNow(), ':t' => (int) $t->id]);
        if (!cdp_csCopilotOn()) {
            return false;
        }
        $r = cdp_csCopilotClassify((int) $t->id, null, true);
        if (empty($r['ok'])) {
            return true; // asked, no usable answer: the times still count
        }
        $t->w_mood = $r['sentiment'] === 'negative' ? 'upset' : ($r['sentiment'] === 'positive' ? 'happy' : 'calm');
        $t->w_note = $r['reason'];
        cdp_csX("UPDATE cdb_cs_watch SET mood = :m, note = :r WHERE ticket_id = :t", [':m' => $t->w_mood, ':r' => cdp_csClip($r['reason'], 250), ':t' => (int) $t->id]);
        $rank = ['low' => 0, 'normal' => 1, 'high' => 2, 'urgent' => 3];
        if (($rank[$r['priority']] ?? 0) > ($rank[$t->priority] ?? 0)) {
            cdp_csTicketUpdate((int) $t->id, ['priority' => $r['priority']], 'king', null, null, ['reason' => cdp_kingName() . ': ' . $r['reason']]);
        }
        if ($t->w_mood === 'upset') {
            cdp_csNotifyTeam((int) $t->id, 'Upset customer on ' . $t->public_ref . ': ' . cdp_csClip($r['reason'], 120), true);
            cdp_cwDid($t, 'upset', 'Upset customer: team leads told');
        }
        return true;
    }

    /** The colleague with the least open work who is available. 0 when there is none. */
    function cdp_cwFree($t, $not = 0)
    {
        $c = array_filter($t->team_id ? cdp_csTeamMembers((int) $t->team_id) : [], function ($m) use ($not) { return $m['available'] && $m['open'] < $m['capacity'] && $m['user_id'] !== (int) $not; });
        usort($c, function ($a, $b) { return $a['open'] <=> $b['open']; });
        return $c ? (int) $c[0]['user_id'] : 0;
    }

    function cdp_cwRemind($t)
    {
        $mins = (int) round((time() - cdp_csTs($t->wait_since)) / 60);
        $line = $t->public_ref . ' has waited ' . $mins . ' min for an answer';
        if ((int) $t->assignee_id) {
            cdp_csNotifyStaff((int) $t->assignee_id, (int) $t->id, $line);
            cdp_cwDid($t, 'reminded', 'Reminded ' . cdp_csUserName($t->assignee_id));
            return;
        }
        $a = cdp_cwFree($t);
        if ($a && cdp_csTicketUpdate((int) $t->id, ['assignee_id' => $a], 'king', null, null, ['reason' => 'Waiting without an owner'])['ok']) {
            $t->assignee_id = $a;
            cdp_cwDid($t, 'assigned', 'Given to ' . cdp_csUserName($a));
            return;
        }
        cdp_csNotifyTeam((int) $t->id, $line . ' and has no owner');
        cdp_cwDid($t, 'reminded', 'Reminded the team: nobody is free to take it');
    }

    /**
     * Nobody answered: Mr. GEE does. Returns 'sent', 'held', '' or 'again' (look again in the next pass).
     * $retry: a chat that moved on may still be looked at again; $retryAi: so may one the AI gave no answer for.
     */
    function cdp_cwStepIn($t, $retry = false, $retryAi = false)
    {
        require_once __DIR__ . '/wa_desk.php';
        require_once __DIR__ . '/support_king.php';
        require_once __DIR__ . '/comms_ai.php';
        $king = cdp_kingName();
        if (!cdp_commAiAvailable((object) [])['ok']) {
            cdp_cwDid($t, 'silent', $king . ' is not set up, so nobody answered');
            return '';
        }
        $did = '';
        $chat = $t->channel === 'whatsapp' ? cdp_wdChatOfTicket((int) $t->id) : null;
        if ($chat) {
            $did = cdp_wdStepIn((string) $chat->chat_id);
            cdp_wdMirror((string) $chat->chat_id);
        } elseif ($t->channel !== 'whatsapp') {
            $did = cdp_cwAnswer($t);
        }
        if (($did === 'again' && $retry) || ($did === 'error' && $retryAi)) {
            return 'again';
        }
        $did = in_array($did, ['sent', 'held'], true) ? $did : '';
        $who = (int) $t->assignee_id ? cdp_csUserName($t->assignee_id) : 'the team';
        if ($did === 'sent') {
            cdp_cwDid($t, 'answered', $king . ' answered for ' . $who);
            if ((int) $t->assignee_id) {
                cdp_csNotifyStaff((int) $t->assignee_id, (int) $t->id, $king . ' answered ' . $t->public_ref . ' because nobody had. Please check it.');
            }
        } else {
            cdp_csNotifyTeam((int) $t->id, $t->public_ref . ' needs a person: ' . ($did === 'held' ? $king . ' could not be sure of the answer' : $king . ' could not answer'));
            cdp_cwDid($t, 'held', $did === 'held' ? 'Told the customer a colleague will reply' : $king . ' could not answer');
        }
        return $did;
    }

    /** The answer on a web chat or a request, checked the same way as on WhatsApp. */
    function cdp_cwAnswer($t)
    {
        $talk = '';
        $last = (int) (cdp_csOne("SELECT MAX(id) AS i FROM cdb_cs_messages WHERE (ticket_id = :t OR conversation_id = :c) AND visibility = 'public'", [':t' => (int) $t->id, ':c' => (int) $t->conversation_id])->i ?? 0);
        $held = false;
        foreach (array_slice(cdp_csMessages((int) $t->conversation_id ?: null, (int) $t->id, 'customer', 0, 400), -16) as $m) {
            $body = trim((string) $m['body']) ?: (!empty($m['attachments']) ? '[sent a picture or file]' : '');
            if ($body === '' || $m['author_type'] === 'system') {
                continue;
            }
            $talk .= ($m['author_type'] === 'customer' ? 'Customer' : 'Us') . ': ' . cdp_csClip($body, 700) . "\n";
            $held = $m['author_type'] === 'king' && ($m['meta']['kind'] ?? '') === 'hold';
        }
        if ($held) {
            return 'held'; // told already that a colleague will reply, and nothing new since
        }
        if ($talk === '') {
            $talk = 'Customer: ' . $t->subject . "\n" . cdp_csClip($t->description, 1500);
        }
        $facts = '(no customer account)';
        if ((int) $t->customer_id) {
            $facts = cdp_umFacts((int) $t->customer_id);
            try {
                $facts .= "\n" . mb_substr((string) cdp_csKingFacts((int) $t->customer_id), 0, 5000);
            } catch (Throwable $e) {
                error_log('[cs watch] facts: ' . $e->getMessage());
            }
        }
        $r = cdp_wdComposeFrom($facts, $talk, 'the support page of the website');
        if (!$r['ok']) {
            return 'error';
        }
        // Someone may have answered while Mr. GEE was writing, or the customer wrote more: look again next time.
        $new = cdp_csOne("SELECT id FROM cdb_cs_messages WHERE (ticket_id = :t OR conversation_id = :c) AND visibility = 'public' AND author_type IN ('staff','king','customer') AND id > :l LIMIT 1",
            [':t' => (int) $t->id, ':c' => (int) $t->conversation_id, ':l' => $last]);
        $now = cdp_csTicket((int) $t->id);
        if ($new || !$now || !in_array($now->status, ['new', 'open', 'pending_internal'], true)) {
            return 'again';
        }
        $conv = $t->conversation_id ? cdp_csConv((int) $t->conversation_id) : null;
        if (!$r['sure']) {
            $m = cdp_csMessageAdd($conv ? (int) $conv->id : null, (int) $t->id, 'king', null, 'Sorry for the wait. Your message is with our team and a colleague will reply to you here as soon as possible.', 'public', ['meta' => ['kind' => 'hold'], 'client_msg_id' => 'hold' . sha1($t->id . $t->wait_key)]);
            cdp_csMessageAdd($conv ? (int) $conv->id : null, (int) $t->id, 'king', null, "Suggested reply (check it first" . ($r['reason'] !== '' ? ': ' . $r['reason'] : '') . "):\n\n" . $r['reply'], 'internal', ['meta' => ['kind' => 'suggestion']]);
            if ($conv && $conv->owner_state === 'ai_active') { // the customer was promised a colleague: the chat waits for one now
                cdp_csHandover((int) $conv->id, cdp_kingName() . ' was not sure: ' . $r['reason'], 'king', null, ['short_note' => true]);
            }
            return $m['id'] ? 'held' : '';
        }
        if ($conv) {
            $conv = cdp_csAutoReclaim($conv, 1); // Mr. GEE has the chat again and answers the next message at once; a colleague can take it any time
            $id = $conv->owner_state === 'ai_active' ? cdp_csKingWrite((int) $conv->id, $r['reply'], ['kind' => 'watch', 'ai_run' => true], (int) $conv->owner_seq) : 0;
        } else {
            $id = cdp_csMessageAdd(null, (int) $t->id, 'king', null, $r['reply'], 'public', ['meta' => ['kind' => 'watch', 'ai_run' => true], 'client_msg_id' => 'watch' . sha1($t->id . $t->wait_key)])['id'];
        }
        if (!$id) {
            return '';
        }
        cdp_csX("UPDATE cdb_cs_tickets SET first_response_at = COALESCE(first_response_at, :n), last_activity_at = :n2 WHERE id = :i", [':n' => cdp_csNow(), ':n2' => cdp_csNow(), ':i' => (int) $t->id]);
        cdp_csNotifyCustomer((int) $t->id, 'reply', 'New reply on ' . $t->public_ref, $r['reply'], 'm' . (int) $id);
        return 'sent';
    }

    /** Still waiting: a colleague who is free gets it, and the leads are told. */
    function cdp_cwMove($t)
    {
        $mins = (int) round((time() - cdp_csTs($t->wait_since)) / 60);
        $from = (int) $t->assignee_id;
        $a = cdp_cwFree($t, $from);
        $ok = $a && cdp_csTicketUpdate((int) $t->id, ['assignee_id' => $a], 'king', null, null, ['reason' => 'No answer in ' . $mins . ' min'])['ok'];
        if ($ok && $t->conversation_id && $t->owner_state === 'human_active') {
            cdp_csOwnerMove((int) $t->conversation_id, 'handoff_queued', 'king', null, 'No answer in ' . $mins . ' min'); // free for the new owner to take
        }
        cdp_csNotifyTeam((int) $t->id, $t->public_ref . ' waited ' . $mins . ' min' . ($ok ? ', now with ' . cdp_csUserName($a) : ' and nobody is free to take it'), true);
        cdp_cwDid($t, 'moved', $ok ? ($from ? 'Moved from ' . cdp_csUserName($from) . ' to ' : 'Given to ') . cdp_csUserName($a) : 'Team leads told: nobody is free to take it');
    }

    // -----------------------------------------------------------------------
    // The Live Watch page
    // -----------------------------------------------------------------------

    function cdp_cwBoard()
    {
        list($m1, $m2, $m3) = cdp_cwMinutes();
        $on = cdp_cwOn();
        $since = (string) cdp_csSetting('watch_since', '');
        $king = cdp_kingName();
        $step = cdp_csSetting('watch_step', '1') === '1';
        $rows = [];
        foreach (cdp_cwWaiting() as $t) {
            $min = max(0, (int) floor((time() - cdp_csTs($t->wait_since)) / 60));
            $eff = $min * ($t->w_mood === 'upset' ? 2 : 1);
            $next = '';
            if ($on && $t->wait_since >= $since) {
                $f = $t->w_mood === 'upset' ? 2 : 1;
                foreach ([[1, $m1, (int) $t->assignee_id ? 'reminds ' . explode(' ', cdp_csUserName($t->assignee_id))[0] : 'finds an owner'], [2, $m2, $step ? 'answers' : ''], [3, $m3, 'moves it on']] as $s) {
                    if ((int) $t->w_level < $s[0] && $s[2] !== '') {
                        $left = (int) ceil(($s[1] - $eff) / $f);
                        $next = $king . ' ' . $s[2] . ($left > 0 ? ' in ' . $left . ' min' : ' now');
                        break;
                    }
                }
            }
            $last = cdp_csOne("SELECT body FROM cdb_cs_messages WHERE (ticket_id = :t OR conversation_id = :c) AND author_type = 'customer' AND visibility = 'public' ORDER BY id DESC LIMIT 1", [':t' => (int) $t->id, ':c' => (int) $t->conversation_id]);
            $rows[] = ['id' => (int) $t->id, 'ref' => (string) $t->public_ref, 'channel' => (string) $t->channel, 'name' => (string) ($t->contact_name ?: $t->contact_phone ?: 'No account'), 'said' => cdp_csClip($last->body ?? $t->subject, 140),
                'min' => $min, 'late' => $eff >= $m2 ? 2 : ($eff >= $m1 ? 1 : 0), 'mood' => (string) $t->w_mood, 'note' => (string) $t->w_note, 'king' => $t->owner_state === 'ai_active',
                'owner' => (int) $t->assignee_id ? cdp_csUserName($t->assignee_id) : '', 'act' => $t->w_key === $t->wait_key ? (string) $t->w_act : '', 'next' => $next];
        }
        $day = cdp_csNow(-86400);
        $n = function ($sql, $b = []) { return (int) (cdp_csOne($sql, $b)->n ?? 0); };
        $feed = [];
        foreach (cdp_csQ("SELECT e.event_type, e.data, e.created_at, e.ticket_id, t.public_ref, t.contact_name FROM cdb_cs_events e JOIN cdb_cs_tickets t ON t.id = e.ticket_id WHERE e.event_type LIKE 'watch.%' ORDER BY e.id DESC LIMIT 15") as $e) {
            $feed[] = ['id' => (int) $e->ticket_id, 'ref' => (string) $e->public_ref, 'name' => (string) $e->contact_name, 'text' => (string) (cdp_csDecode($e->data)['text'] ?? ''), 'min' => max(0, (int) floor((time() - cdp_csTs($e->created_at)) / 60)), 'type' => substr((string) $e->event_type, 6)];
        }
        return ['on' => $on, 'rows' => $rows, 'feed' => $feed,
            'stats' => ['waiting' => count($rows), 'late' => count(array_filter($rows, function ($r) { return $r['late'] > 0; })),
                'open' => $n("SELECT COUNT(*) AS n FROM cdb_cs_tickets WHERE disposition = 'none' AND is_internal = 0 AND status NOT IN ('resolved','closed')"),
                'king' => $n("SELECT COUNT(DISTINCT ticket_id) AS n FROM cdb_cs_events WHERE event_type = 'watch.answered' AND created_at >= :d", [':d' => $day])],
            'set' => ['on' => $on, 'tickets' => cdp_csSetting('watch_tickets', '1') === '1', 'step' => $step, 'remind' => $m1, 'step_min' => $m2, 'move' => $m3]];
    }

    function cdp_cwSave(array $in, $userId)
    {
        $a = max(1, min(1440, (int) ($in['remind'] ?? 10)));
        $b = max(2, min(1439, (int) ($in['step_min'] ?? 20)));
        $c = max(3, min(2880, (int) ($in['move'] ?? 45)));
        if (!($a < $b && $b < $c)) {
            return ['ok' => false, 'error' => 'Each step must come later than the one before it.'];
        }
        if (!empty($in['on']) && cdp_csSetting('watch_on', '1') !== '1') {
            cdp_csSettingSet('watch_since', cdp_csNow(), $userId); // what waited while it was off is not answered all at once
        }
        foreach (['watch_on' => !empty($in['on']) ? '1' : '0', 'watch_tickets' => !empty($in['tickets']) ? '1' : '0', 'watch_step' => !empty($in['step']) ? '1' : '0',
            'watch_remind_min' => $a, 'watch_step_min' => $b, 'watch_move_min' => $c] as $k => $v) {
            cdp_csSettingSet($k, (string) $v, $userId);
        }
        cdp_csSettings(true);
        return ['ok' => true];
    }

    /** From an open staff page: one pass after the response, at most every 30 seconds for everyone together. */
    function cdp_cwAfter()
    {
        require_once __DIR__ . '/ultramsg.php';
        require_once __DIR__ . '/after_response.php';
        if (cdp_umDue('cswatch', 30) && cdp_cwOn()) {
            cdp_afterResponse(function () {
                cdp_cwSweep(1);
            });
        }
    }
}
