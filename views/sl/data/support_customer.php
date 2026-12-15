<?php
/**
 * The customer's support screens rendered server-side (support.php?view=help | requests | new, support.php?t=ID):
 * M-CHelp, M-CTickets, M-CTicketNew, M-CTicket. Reads helpers/support.php; every query is scoped to cdp_csUid().
 * Writes stay on ajax/support/customer_ajax.php (ticket_create, ticket_reply, rate, kb_vote, upload).
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/support.php';

/** A ticket row as the customer may see it (the same fields ajax/support/customer_ajax.php gives). */
function sl_scTicket($t): array
{
    $cats = cdp_csCategories();
    $status = (string) $t->status;
    $cls = ['new' => 'air', 'open' => 'air', 'pending_customer' => 'am', 'pending_internal' => 'air', 'on_hold' => '', 'resolved' => 'ok', 'closed' => ''][$status] ?? '';
    return [
        'id' => (int) $t->id, 'ref' => (string) $t->public_ref, 'subject' => (string) $t->subject,
        'status' => $status === 'pending_customer' ? 'Waiting on you' : ($status === 'resolved' ? 'Solved' : cdp_csPublicStatus($status)),
        'statusKey' => $status, 'cls' => $cls,
        'category' => $cats[$t->category] ?? 'General question', 'categoryKey' => (string) $t->category,
        'created' => sl_date($t->created_at, 'j M H:i'), 'updated' => sl_ago($t->last_activity_at),
        'canRate' => in_array($status, ['resolved', 'closed'], true) && $t->csat_score === null && cdp_csSetting('csat_enabled', '1') === '1',
        'rating' => $t->csat_score === null ? null : (int) $t->csat_score,
        'closed' => $status === 'closed', 'solved' => in_array($status, ['resolved', 'closed'], true),
        'waiting' => $status === 'pending_customer', 'conversationId' => (int) $t->conversation_id,
        'assignee' => $t->assignee_id ? explode(' ', cdp_csUserName($t->assignee_id))[0] : '',
    ];
}

/** M-CTickets: the customer's requests with the last public message of each. $filter: all|open|waiting|solved. */
function sl_scRequestsData(int $uid, string $filter): array
{
    $rows = cdp_csQ("SELECT * FROM cdb_cs_tickets WHERE customer_id = :c AND is_internal = 0 AND disposition IN ('none','archived') AND merged_into IS NULL
        ORDER BY (status IN ('resolved','closed')), last_activity_at DESC LIMIT 100", [':c' => $uid]);
    $all = []; $n = ['all' => 0, 'open' => 0, 'waiting' => 0, 'solved' => 0];
    foreach ($rows as $t) {
        $x = sl_scTicket($t);
        $last = cdp_csOne("SELECT m.author_type, m.created_at, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS nm FROM cdb_cs_messages m LEFT JOIN cdb_users u ON u.id = m.author_id
            WHERE (m.ticket_id = :t" . ($x['conversationId'] ? ' OR m.conversation_id = :c' : '') . ") AND m.visibility = 'public' ORDER BY m.id DESC LIMIT 1", $x['conversationId'] ? [':t' => $x['id'], ':c' => $x['conversationId']] : [':t' => $x['id']]);
        $who = 'You';
        if ($last && $last->author_type === 'staff') $who = explode(' ', trim((string) $last->nm))[0] ?: 'Support team';
        elseif ($last && $last->author_type === 'king') $who = cdp_csSetting('king_name', 'King');
        elseif ($last && $last->author_type === 'system') $who = 'Swift Lane';
        $x['last'] = $last ? $who . ' · ' . sl_ago($last->created_at) : 'You · ' . $x['updated'];
        $x['newReply'] = $last && $last->author_type !== 'customer' && $x['waiting'];
        $link = cdp_csOne("SELECT entity_ref FROM cdb_cs_links WHERE ticket_id = :t ORDER BY id LIMIT 1", [':t' => $x['id']]);
        $x['about'] = $link ? (string) $link->entity_ref : '';
        $n['all']++;
        if ($x['solved']) $n['solved']++; elseif ($x['waiting']) { $n['waiting']++; $n['open']++; } else $n['open']++;
        $all[] = $x;
    }
    $list = array_values(array_filter($all, function ($x) use ($filter) {
        if ($filter === 'open') return !$x['solved'];
        if ($filter === 'waiting') return $x['waiting'];
        if ($filter === 'solved') return $x['solved'];
        return true;
    }));
    return ['tickets' => $list, 'counts' => $n, 'filter' => $filter];
}

/** M-CTicket: one request of this customer with its public messages, or null. */
function sl_scTicketData(int $uid, int $id): ?array
{
    $t = cdp_csTicketForCustomer($id, $uid);
    if (!$t) return null;
    $x = sl_scTicket($t);
    $msgs = [];
    foreach (cdp_csMessages($t->conversation_id, $t->id, 'customer') as $m) {
        if (trim((string) $m['body']) === '' && !$m['attachments']) continue;
        $msgs[] = ['mine' => $m['author_type'] === 'customer', 'author' => $m['author_type'] === 'customer' ? 'You' : $m['author'] . ($m['author_type'] === 'king' ? ' · Automated assistant' : ' · ' . ($GLOBALS['core']->site_name ?? 'Swift Lane')),
            'body' => (string) $m['body'], 'at' => sl_date($m['created_at'], 'j M H:i'), 'files' => (array) $m['attachments']];
    }
    $x['messages'] = $msgs;
    $x['links'] = cdp_csLinks($t->id);
    $x['about'] = $x['links'] ? (string) $x['links'][0]['ref'] : '';
    return $x;
}

/** M-CTicketNew: categories a customer may pick and the records a request can be about. */
function sl_scNewData(int $uid, string $about): array
{
    $cats = cdp_csCategories();
    unset($cats['technical'], $cats['business']);
    $labels = ['general' => 'Other', 'account' => 'My account', 'warehouse' => 'Warehouse package', 'shipment' => 'Track my shipment', 'billing' => 'Invoice or payment', 'delivery' => 'Delivery issue', 'claim' => 'Lost or damaged', 'complaint' => 'Complaint'];
    $order = ['shipment', 'warehouse', 'billing', 'delivery', 'claim', 'account', 'complaint', 'general'];
    $out = [];
    foreach ($order as $k) if (isset($cats[$k])) $out[$k] = $labels[$k] ?? $cats[$k];
    $entity = null;
    if ($about !== '' && strpos($about, ':') !== false) {
        [$et, $eid] = explode(':', $about, 2);
        $e = cdp_csEntity($et, (int) $eid);
        if ($e && (int) $e['owner'] === $uid) $entity = $e;
    }
    return ['categories' => $out, 'entities' => cdp_csCustomerEntities($uid, 25), 'entity' => $entity];
}

/** M-CHelp: published help articles for customers, grouped by category, with an optional search. */
function sl_scHelpData(string $q): array
{
    $pub = fn($a) => in_array($a['audience'], ['public', 'customer'], true);
    $all = array_values(array_filter(cdp_csKbList(false), $pub));
    $hits = $q === '' ? $all : array_values(array_filter(cdp_csKbSearch($q, ['public', 'customer'], 20), $pub));
    $cats = [];
    foreach ($all as $a) { $c = trim((string) $a['category']); if ($c !== '') $cats[$c] = ($cats[$c] ?? 0) + 1; }
    arsort($cats);
    usort($all, fn($a, $b) => ($b['helpful'] ?? 0) <=> ($a['helpful'] ?? 0));
    $read = fn(array $a) => max(1, (int) ceil(str_word_count(strip_tags((string) $a['body'])) / 200)) . ' min read';
    return ['q' => $q, 'hits' => $hits, 'popular' => array_slice($all, 0, 6), 'categories' => array_slice(array_keys($cats), 0, 6), 'total' => count($all), 'read' => $read];
}
