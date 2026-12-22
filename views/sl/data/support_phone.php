<?php
/**
 * Phone-only data of the support desk: the reply screen (support_ticket.php?reply=1), support_records.php and
 * support_automations.php. Support times are stored on the support clock: read them with cdp_csTs().
 */
require_once CDP_ROOT . '/views/sl/data/support.php';

/** "2 h 14 min", "3 days" */
function sl_csSpan(int $s): string
{
    $s = abs($s);
    if ($s < 3600) return max(1, (int) round($s / 60)) . ' min';
    if ($s < 86400) return floor($s / 3600) . ' h' . (floor($s % 3600 / 60) ? ' ' . floor($s % 3600 / 60) . ' min' : '');
    $n = (int) floor($s / 86400);
    return $n . ' day' . ($n === 1 ? '' : 's');
}

/** "today, 14:10" · "tomorrow, 10:00" · "Mon 14 Dec, 10:00" */
function sl_csWhen(int $ts): string
{
    $day = date('Y-m-d', $ts);
    $w = $day === date('Y-m-d') ? 'today' : ($day === date('Y-m-d', strtotime('tomorrow')) ? 'tomorrow' : ($day === date('Y-m-d', strtotime('yesterday')) ? 'yesterday' : date('D j M', $ts)));
    return $w . ', ' . date('H:i', $ts);
}

/** The clock on the reply screen: ['title' => text before the time, 'due' => ISO or '', 'sub', 'pill' => [class, text]]. */
function sl_csReplyClock(int $id, array $d): array
{
    $t = cdp_csTicket($id);
    $n = $d['slaViz']['next'];
    $first = $t->human_first_response_at ? cdp_csTs($t->human_first_response_at) : 0;
    $created = cdp_csTs($t->created_at);
    $sub = [];
    if ($first) $sub[] = 'First answer sent in ' . sl_csSpan($first - $created) . '.';
    $solve = $t->sla_resolve_due ? cdp_csTs($t->sla_resolve_due) : 0;
    if ($n['mode'] !== 'done') {
        if ($t->sla_paused_at) $sub[] = 'The time to solve it is paused.';
        elseif ($solve) $sub[] = $solve > time() ? 'Solve by ' . sl_csWhen($solve) . '.' : 'Should have been solved by ' . sl_csWhen($solve) . '.';
    }
    $out = ['title' => '', 'due' => '', 'sub' => '', 'pill' => ['plain', 'No limit']];
    if ($n['mode'] === 'done') {
        $out['title'] = 'This ticket is ' . strtolower($d['ticket']['statusLabel']);
        $out['pill'] = ['delivered', 'Done'];
    } elseif ($n['mode'] === 'customer') {
        $out['title'] = 'Waiting for the customer';
        $out['pill'] = ['plain', 'Waiting'];
    } elseif ($n['mode'] === 'waiting') {
        // Unanswered: the first-reply limit of the ticket; later replies: the limit for its priority, from the customer's message
        $since = cdp_csTs(date('Y-m-d H:i:s', (int) $n['since']));
        $due = !$first ? ($t->sla_first_due ? cdp_csTs($t->sla_first_due) : 0) : $since + (int) $n['target'] * 60;
        if (!$due) $out['title'] = 'No reply time limit is set';
        elseif ($due > time()) {
            $out['title'] = 'Reply due in';
            $out['due'] = date('c', $due);
            $out['left'] = sl_csSpan($due - time());
            $out['pill'] = $due - time() < 3600 ? ['onway', 'Soon'] : ['delivered', 'On time'];
        } else {
            $out['title'] = 'Reply is ' . sl_csSpan(time() - $due) . ' late';
            $out['pill'] = ['overdue', 'Late'];
        }
        array_unshift($sub, 'Customer has waited ' . sl_csSpan(time() - $since) . '.');
    } else {
        $out['title'] = 'No reply is waiting';
        $out['pill'] = ['delivered', 'Up to date'];
    }
    $out['sub'] = implode(' ', $sub);
    return $out;
}

/** Where a reply goes: ['can' => bool, 'text' => sentence]. */
function sl_csReplyReach(array $d): array
{
    $t = $d['ticket'];
    if ($t['internal'] || !$t['customer_id']) return ['can' => false, 'text' => 'This ticket has no customer account to reply to. Leave a note for the team.'];
    $on = array_intersect(array_map('trim', explode(',', (string) cdp_csSetting('notify_channels', 'email'))), ['email', 'whatsapp', 'sms']);
    $by = array_map(fn($c) => ['email' => 'email', 'whatsapp' => 'WhatsApp', 'sms' => 'text message'][$c], array_values($on));
    $name = trim($t['from']) !== '' && $t['from'] !== 'No account' ? trim($t['from']) : trim((string) cdp_csUserName($t['customer_id']));
    if ($name === '') $name = 'the customer';
    return ['can' => true, 'who' => $name === 'the customer' ? $name : explode(' ', $name)[0], 'text' => 'Goes to ' . $name . ' in Help in the app' . ($by ? ', with a message by ' . implode(' and ', $by) : '') . '.'];
}

/** Message id => time it was written, for the messages of one ticket. */
function sl_csMsgTimes(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    $o = [];
    if ($ids) foreach (cdp_csQ('SELECT id, created_at FROM cdb_cs_messages WHERE id IN (' . implode(',', $ids) . ')') as $r) $o[(int) $r->id] = sl_csWhen(cdp_csTs($r->created_at));
    return $o;
}

/** Pill class and words of a ticket status, for the phone. */
function sl_csPhonePill(string $status): array
{
    return [['new' => 'pending', 'open' => 'onway', 'pending' => 'sorting', 'pending_customer' => 'sorting', 'pending_internal' => 'sorting', 'on_hold' => 'plain', 'resolved' => 'delivered', 'closed' => 'plain'][$status] ?? 'plain',
        $status === 'resolved' ? 'Solved' : (sl_csStatusPill($status)[0] ?: ucfirst($status))];
}

/**
 * Support records: phone calls (tickets of the channel "phone"), follow-ups (cdb_cs_tasks) and, for one customer, the
 * linked parcels and other tickets. $ticketId or $customerId narrow it; both 0 = everybody.
 * Null when that ticket or customer does not exist.
 */
function sl_csRecordsData($user, int $ticketId, int $customerId): ?array
{
    $d = sl_csBase($user, 'records');
    $d += ['calls' => [], 'tasks' => [], 'parcels' => [], 'others' => [], 'open' => [], 'title' => '', 'back' => sl_route('CsInbox'), 'ticketId' => 0, 'customerId' => 0, 'who' => ''];
    if (!$d['ready']) return $d;
    if ($ticketId) {
        $t = cdp_csTicket($ticketId);
        if (!$t) return null;
        $customerId = (int) $t->customer_id;
        $d['ticketId'] = $ticketId;
        $d['title'] = (string) $t->public_ref . ' · ' . (string) $t->subject;
        $d['back'] = sl_route('CsTicket', ['id' => $ticketId]);
        $d['who'] = (string) $t->contact_name;
    } elseif ($customerId) {
        $u = cdp_csOne('SELECT id, userlevel FROM cdb_users WHERE id = :i', [':i' => $customerId]);
        if (!$u || cdp_roleRankById((int) $u->userlevel) !== 0) return null;
        $d['back'] = sl_route('CsCustomer', ['id' => $customerId]);
    }
    if ($customerId) {
        $d['customerId'] = $customerId;
        $d['who'] = $d['who'] ?: trim((string) cdp_csUserName($customerId));
        if (!$ticketId) $d['title'] = $d['who'];
    }
    // For a ticket: its customer's calls and follow-ups; a ticket without a customer keeps to itself
    $w = $customerId ? ['t.customer_id = :c', [':c' => $customerId]] : ($ticketId ? ['t.id = :c', [':c' => $ticketId]] : ['1 = 1', []]);
    foreach (cdp_csQ("SELECT t.* FROM cdb_cs_tickets t WHERE {$w[0]} AND t.channel = 'phone' AND t.disposition = 'none' AND t.merged_into IS NULL ORDER BY t.id DESC LIMIT 60", $w[1]) as $t) {
        $d['calls'][] = ['id' => (int) $t->id, 'who' => trim((string) ($t->contact_name ?: cdp_csUserName($t->customer_id))) ?: 'No name', 'sub' => (string) $t->subject . ' · ' . sl_csWhen(cdp_csTs($t->created_at)), 'pill' => sl_csPhonePill((string) $t->status)];
    }
    foreach (cdp_csQ("SELECT k.*, t.public_ref FROM cdb_cs_tasks k LEFT JOIN cdb_cs_tickets t ON t.id = k.ticket_id WHERE {$w[0]} AND (k.done_at IS NULL OR k.done_at > :old) ORDER BY k.done_at IS NOT NULL, k.due_at IS NULL, k.due_at, k.id DESC LIMIT 60", $w[1] + [':old' => cdp_csNow(-7 * 86400)]) as $k) {
        $due = $k->due_at ? (int) strtotime((string) $k->due_at) : 0; // a due time is stored as the person typed it
        $pill = $k->done_at !== null ? ['delivered', 'Done'] : (!$due ? null : ($due < time() ? ['overdue', 'Late'] : (date('Y-m-d', $due) === date('Y-m-d') ? ['onway', 'Today'] : null)));
        $d['tasks'][] = ['id' => (int) $k->id, 'ticket' => (int) $k->ticket_id, 'ref' => (string) $k->public_ref, 'title' => (string) $k->title, 'done' => $k->done_at !== null, 'pill' => $pill,
            'sub' => implode(' · ', array_filter([(string) cdp_csUserName($k->assignee_id), $due ? sl_csWhen($due) : 'No date', (string) $k->public_ref]))];
    }
    if ($ticketId) foreach (cdp_csLinks($ticketId) as $l) $d['parcels'][$l['type'] . $l['entity_id']] = ['ref' => $l['ref'], 'sub' => $l['label'] . ' · ' . $l['status'], 'url' => $l['url'], 'linked' => true];
    if ($customerId) {
        foreach (cdp_csCustomerEntities($customerId, 12) as $e) {
            if (isset($d['parcels'][$e['type'] . $e['id']])) continue;
            $d['parcels'][$e['type'] . $e['id']] = ['ref' => $e['ref'], 'sub' => $e['label'] . ' · ' . $e['status'], 'url' => cdp_csEntityTypes()[$e['type']]['url'] . $e['id'], 'linked' => false];
        }
        foreach (cdp_csQ("SELECT id, public_ref, subject, status, channel, created_at FROM cdb_cs_tickets WHERE customer_id = :c AND id <> :x AND disposition = 'none' AND merged_into IS NULL ORDER BY id DESC LIMIT 12", [':c' => $customerId, ':x' => $ticketId]) as $t) {
            if ($t->channel !== 'phone') $d['others'][] = ['id' => (int) $t->id, 'title' => (string) $t->subject, 'sub' => $t->public_ref . ' · ' . sl_csWhen(cdp_csTs($t->created_at)), 'pill' => sl_csPhonePill((string) $t->status)];
        }
    }
    if (!$ticketId) {
        foreach (cdp_csQ("SELECT t.id, t.public_ref, t.subject FROM cdb_cs_tickets t WHERE {$w[0]} AND t.disposition = 'none' AND t.status NOT IN ('resolved','closed') ORDER BY t.last_activity_at DESC LIMIT 80", $w[1]) as $t) $d['open'][(int) $t->id] = $t->public_ref . ' · ' . $t->subject;
    }
    return $d;
}

/** Automations: the support rules and ready-made ones, with what ran in the last 7 days. */
function sl_csAutoData($user, $core): array
{
    $d = sl_csRulesData($user, $core);
    $d['ran'] = 0;
    $d['ranBy'] = [];
    if (!$d['ready']) return $d;
    $ran = [];
    foreach (cdp_csQ('SELECT rule_id, COUNT(*) AS n FROM cdb_cs_rule_runs WHERE created_at >= :f GROUP BY rule_id', [':f' => cdp_csNow(-7 * 86400)]) as $r) $ran[(int) $r->rule_id] = (int) $r->n;
    $d['ran'] = array_sum($ran);
    $d['ranBy'] = $ran;
    return $d;
}

/** One plain sentence for a rule: when it runs, and what it does. */
function sl_csRulePlain(array $r): string
{
    $when = ['ticket.created' => 'New ticket', 'message.customer' => 'The customer writes', 'handover.requested' => 'A chat goes to a person', 'ticket.awaiting_customer' => 'A ticket starts waiting for the customer',
        'ticket.resolved' => 'A ticket is solved', 'ticket.reopened' => 'A ticket opens again', 'sla.warning' => 'The time limit is near', 'sla.breached' => 'The time limit has passed', 'schedule.no_reply' => 'The customer stays silent',
        'csat.poor' => 'The customer rates us 1 or 2', 'manual' => 'Started by hand'][$r['trigger_event']] ?? $r['trigger_event'];
    $says = $more = [];
    $fields = cdp_csRuleFields();
    foreach ($r['conditions'] as $c) {
        $f = $fields[$c['field']] ?? null;
        $v = $f && ($f['type'] ?? '') === 'enum' ? ($f['options'][$c['value']] ?? $c['value']) : $c['value'];
        if (in_array($c['field'], ['message', 'subject'], true) && $c['op'] === 'contains') $says[] = '“' . $v . '”';
        elseif ($c['field'] === 'hours_since_customer' || $c['field'] === 'hours_open') $more[] = ($c['op'] === 'lt' ? 'for less than ' : 'for more than ') . ((int) $v >= 48 && (int) $v % 24 === 0 ? (int) $v / 24 . ' days' : (int) $v . ' hours');
        elseif ($c['field'] === 'business_hours') $more[] = $c['value'] === 'no' ? 'at the weekend' : 'on a working day';
        elseif ($c['field'] === 'category') $more[] = 'about ' . (preg_match('/^[A-Z]{2}/', (string) $v) ? $v : lcfirst((string) $v));
    }
    $any = $r['match_mode'] === 'any' ? ' or ' : ' and ';
    $if = array_filter([implode(' ', $more), $says ? 'saying ' . implode(', ', array_slice($says, 0, 3)) . (count($says) > 3 ? ' and more' : '') : '']);
    $do = [];
    foreach ($r['actions'] as $a) {
        $do[] = ['assign_team' => 'gives it to a team', 'assign_agent' => 'gives it to a person', 'auto_assign' => 'gives it to someone in the team', 'set_priority' => 'makes it ' . lcfirst(cdp_csPriorities()[$a['value']] ?? 'more important'),
            'set_status' => 'sets the status to ' . lcfirst(cdp_csStatuses()[$a['value']] ?? (string) $a['value']), 'set_category' => 'sorts it', 'add_tag' => 'adds a label', 'reply_canned' => 'sends a saved reply', 'add_note' => 'leaves a note for the team',
            'create_task' => 'makes a follow-up', 'notify_team' => 'tells the team', 'notify_leads' => 'tells the team leads', 'ai_classify' => 'suggests language and labels', 'ai_summarize' => 'writes a summary'][$a['type']] ?? 'does one more step';
    }
    $do = array_values(array_unique($do));
    $last = count($do) > 1 ? ' and ' . array_pop($do) : '';
    return trim($when . ' ' . implode($any, $if)) . ': ' . implode(', ', $do) . $last . '.';
}
