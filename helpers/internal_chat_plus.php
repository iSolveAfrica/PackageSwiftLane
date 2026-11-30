<?php
/**
 * Internal Chat extras: polls (decisions), the company announcements channel and
 * per-person notification settings (WhatsApp / e-mail through the comms outbox,
 * helpers/comms.php cdp_commQueueRaw).
 *
 * Tables: migrations/2026_12_01_internal_chat_plus.sql (installed on first use).
 * Defaults: every channel ON; a person can switch each one off.
 * Chat notifications are throttled to one per conversation per 30 minutes while
 * the person has unread messages there; announcements always go out.
 */
require_once __DIR__ . '/internal_chat.php';

function ic_plusInstall(PDO $db): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $db->query('SELECT 1 FROM cdb_internal_chat_prefs LIMIT 1');
        return;
    } catch (Throwable $e) {
    }
    $db->exec(file_get_contents(CDP_ROOT . '/migrations/2026_12_01_internal_chat_plus.sql'));
}

/* ------------------------------------------------------------ preferences */

const IC_PREF_KEYS = ['chat_whatsapp', 'chat_email', 'announce_whatsapp', 'announce_email'];

function ic_prefs(InternalChat $s, int $uid): array
{
    $r = $s->sql('SELECT chat_whatsapp, chat_email, announce_whatsapp, announce_email FROM cdb_internal_chat_prefs WHERE user_id=?', [$uid])->fetch(PDO::FETCH_ASSOC);
    $out = [];
    foreach (IC_PREF_KEYS as $k) $out[$k] = $r ? (bool) $r[$k] : true;
    return $out;
}

function ic_prefsSave(InternalChat $s, int $uid, array $in): array
{
    $v = [];
    foreach (IC_PREF_KEYS as $k) $v[$k] = !empty($in[$k]) && $in[$k] !== '0' ? 1 : 0;
    $s->sql('INSERT INTO cdb_internal_chat_prefs(user_id,chat_whatsapp,chat_email,announce_whatsapp,announce_email,updated_at) VALUES(?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE chat_whatsapp=VALUES(chat_whatsapp),chat_email=VALUES(chat_email),announce_whatsapp=VALUES(announce_whatsapp),announce_email=VALUES(announce_email),updated_at=NOW()',
        [$uid, $v['chat_whatsapp'], $v['chat_email'], $v['announce_whatsapp'], $v['announce_email']]);
    return ic_prefs($s, $uid);
}

/* ---------------------------------------------------------- announcements */

/** Admins and super admins post announcements; everyone reads them. */
function ic_canAnnounce(): bool
{
    return function_exists('sl_userIs') && (sl_userIs('admin') || sl_userIs('superadmin'));
}

/** The one company announcements channel, with every active staff member in it. */
function ic_announceChat(InternalChat $s): int
{
    $id = (int) $s->sql("SELECT id FROM cdb_internal_chats WHERE direct_key='announce' LIMIT 1")->fetchColumn();
    if (!$id) {
        $s->sql("INSERT INTO cdb_internal_chats(kind,direct_key,title,owner_id,created_at,updated_at) VALUES('announce','announce','Company announcements',?,NOW(),NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)", [$s->uid]);
        $id = (int) $s->sql('SELECT LAST_INSERT_ID()')->fetchColumn();
    }
    $isMember = (bool) $s->sql('SELECT 1 FROM cdb_internal_chat_members WHERE chat_id=? AND user_id=?', [$id, $s->uid])->fetchColumn();
    if ($isMember && random_int(1, 20) !== 1) return $id;
    $roles = ic_roleIds() ?: [0];
    $s->sql('INSERT IGNORE INTO cdb_internal_chat_members(chat_id,user_id,joined_at) SELECT ?, id, NOW() FROM cdb_users WHERE active=1 AND userlevel IN (' . implode(',', array_map('intval', $roles)) . ')', [$id]);
    return $id;
}

/* ------------------------------------------------------------------ polls */

function ic_pollCreate(InternalChat $s, int $chatId, string $question, array $options, bool $multi): int
{
    $question = ic_text($question, 300, true);
    $opts = [];
    foreach ($options as $o) {
        if (!is_string($o)) continue;
        $o = trim($o);
        if ($o !== '' && mb_strlen($o) <= 120 && !in_array($o, $opts, true)) $opts[] = $o;
    }
    if (count($opts) < 2 || count($opts) > 10) throw new DomainException('A poll needs 2 to 10 different options');
    $chat = $s->requireMember($chatId);
    if ($chat->archived) throw new DomainException('This group is archived');
    if ($chat->kind === 'announce' && !ic_canAnnounce()) throw new DomainException('Only admins can post in announcements');
    $s->sql("INSERT INTO cdb_internal_chat_messages(chat_id,sender_id,client_key,kind,body,created_at) VALUES(?,?,?,'poll',?,NOW())", [$chatId, $s->uid, bin2hex(random_bytes(12)), $question]);
    $mid = (int) $s->sql('SELECT LAST_INSERT_ID()')->fetchColumn();
    $s->sql('INSERT INTO cdb_internal_chat_polls(message_id,chat_id,question,options,multi,closed,created_by,created_at) VALUES(?,?,?,?,?,0,?,NOW())',
        [$mid, $chatId, $question, json_encode($opts, JSON_UNESCAPED_UNICODE), $multi ? 1 : 0, $s->uid]);
    $s->sql('UPDATE cdb_internal_chats SET updated_at=NOW() WHERE id=?', [$chatId]);
    $s->sql('UPDATE cdb_internal_chat_members SET last_read_id=GREATEST(last_read_id,?) WHERE chat_id=? AND user_id=?', [$mid, $chatId, $s->uid]);
    return $mid;
}

function ic_pollRow(InternalChat $s, int $mid): array
{
    $p = $s->sql('SELECT * FROM cdb_internal_chat_polls WHERE message_id=?', [$mid])->fetch(PDO::FETCH_ASSOC);
    if (!$p) throw new DomainException('Poll not found');
    $s->requireMember((int) $p['chat_id']);
    return $p;
}

function ic_pollVote(InternalChat $s, int $mid, array $choices): void
{
    $p = ic_pollRow($s, $mid);
    if ($p['closed']) throw new DomainException('This poll is closed');
    $n = count(json_decode($p['options'], true) ?: []);
    $pick = array_values(array_unique(array_filter(array_map('intval', $choices), fn($i) => $i >= 0 && $i < $n)));
    if (!$p['multi']) $pick = array_slice($pick, 0, 1);
    $s->sql('DELETE FROM cdb_internal_chat_votes WHERE message_id=? AND user_id=?', [$mid, $s->uid]);
    foreach ($pick as $i) $s->sql('INSERT INTO cdb_internal_chat_votes(message_id,user_id,option_idx,created_at) VALUES(?,?,?,NOW())', [$mid, $s->uid, $i]);
}

/** Close a poll (its creator or an admin) and post the decision into the chat. */
function ic_pollClose(InternalChat $s, int $mid): void
{
    $p = ic_pollRow($s, $mid);
    if ($p['closed']) return;
    if ((int) $p['created_by'] !== $s->uid && !ic_canAnnounce()) throw new DomainException('Only the person who started the poll can close it');
    $s->sql('UPDATE cdb_internal_chat_polls SET closed=1, closed_at=NOW() WHERE message_id=?', [$mid]);
    $st = ic_pollState($s, $p);
    $top = $st['winners'] ? implode(' / ', array_map(fn($i) => $st['options'][$i]['label'], $st['winners'])) : 'no votes';
    $s->system((int) $p['chat_id'], 'poll_closed', 'Decision on "' . $p['question'] . '": ' . $top . ' (' . $st['voters'] . ' voted)');
}

function ic_pollState(InternalChat $s, array $p): array
{
    $labels = json_decode($p['options'], true) ?: [];
    $counts = array_fill(0, count($labels), 0);
    $names = array_fill(0, count($labels), []);
    $mine = [];
    $voters = [];
    $rows = $s->sql('SELECT v.user_id, v.option_idx, u.fname, u.lname FROM cdb_internal_chat_votes v JOIN cdb_users u ON u.id=v.user_id WHERE v.message_id=?', [(int) $p['message_id']])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $i = (int) $r['option_idx'];
        if (!isset($counts[$i])) continue;
        $counts[$i]++;
        $names[$i][] = trim($r['fname'] . ' ' . $r['lname']);
        $voters[(int) $r['user_id']] = 1;
        if ((int) $r['user_id'] === $s->uid) $mine[] = $i;
    }
    $max = $counts ? max($counts) : 0;
    $winners = $max > 0 ? array_keys(array_filter($counts, fn($c) => $c === $max)) : [];
    $opts = [];
    foreach ($labels as $i => $l) $opts[] = ['label' => $l, 'votes' => $counts[$i], 'names' => $names[$i]];
    return ['id' => (int) $p['message_id'], 'question' => $p['question'], 'options' => $opts, 'multi' => (bool) $p['multi'], 'closed' => (bool) $p['closed'],
        'mine' => $mine, 'voters' => count($voters), 'winners' => $winners, 'can_close' => !$p['closed'] && ((int) $p['created_by'] === $s->uid || ic_canAnnounce())];
}

/** Every poll of a chat (latest 50), for drawing and live refresh. */
function ic_polls(InternalChat $s, int $chatId): array
{
    $s->requireMember($chatId);
    $rows = $s->sql('SELECT * FROM cdb_internal_chat_polls WHERE chat_id=? ORDER BY message_id DESC LIMIT 50', [$chatId])->fetchAll(PDO::FETCH_ASSOC);
    return array_map(fn($p) => ic_pollState($s, $p), $rows);
}

/* ---------------------------------------------------------- notifications */

/**
 * Queue WhatsApp / e-mail for the other members of a chat after a message.
 * Runs after the response is sent when helpers/after_response.php is there.
 */
function ic_notify(PDO $db, int $chatId, int $senderId, string $text): void
{
    $task = function () use ($db, $chatId, $senderId, $text) {
        try {
            require_once CDP_ROOT . '/helpers/comms.php';
            if (!function_exists('cdp_commQueueRaw')) return;
            $s = new InternalChat($db, $senderId, ic_roleIds());
            $chat = $s->sql('SELECT kind,title FROM cdb_internal_chats WHERE id=?', [$chatId])->fetch(PDO::FETCH_ASSOC);
            if (!$chat) return;
            $announce = $chat['kind'] === 'announce';
            $from = trim((string) $s->sql("SELECT CONCAT(fname,' ',lname) FROM cdb_users WHERE id=?", [$senderId])->fetchColumn());
            $where = $announce ? 'Company announcement' : ($chat['kind'] === 'group' ? 'Group "' . $chat['title'] . '"' : 'Direct message');
            $site = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
            $link = ($site !== '' ? $site . '/' : '') . 'internal_chat.php';
            $snippet = mb_strlen($text) > 400 ? mb_substr($text, 0, 400) . '…' : $text;
            $rows = $s->sql('SELECT u.id,u.fname,u.email,u.phone,m.last_read_id,n.at last_at
                FROM cdb_internal_chat_members m JOIN cdb_users u ON u.id=m.user_id
                LEFT JOIN cdb_internal_chat_notify_log n ON n.chat_id=m.chat_id AND n.user_id=m.user_id
                WHERE m.chat_id=? AND m.user_id<>? AND u.active=1', [$chatId, $senderId])->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $u) {
                $uid = (int) $u['id'];
                if (!$announce && $u['last_at'] && strtotime($u['last_at']) > time() - 1800) continue;
                $p = ic_prefs($s, $uid);
                $wa = $announce ? $p['announce_whatsapp'] : $p['chat_whatsapp'];
                $em = $announce ? $p['announce_email'] : $p['chat_email'];
                $body = ($announce ? '📢 ' : '💬 ') . $where . ($from !== '' ? ' from ' . $from : '') . ":\n" . $snippet . "\n\nOpen chat: " . $link;
                $o = ['event' => 'internal_chat', 'kind' => 'transactional', 'name' => (string) $u['fname'], 'body' => $body,
                    'subject' => ($announce ? 'Announcement: ' : 'New message: ') . ($from !== '' ? $from : $where)];
                $sent = false;
                if ($wa && trim((string) $u['phone']) !== '') $sent = cdp_commQueueRaw($u['phone'], 'whatsapp', [], $o)['queued'] > 0 || $sent;
                if ($em && filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $sent = cdp_commQueueRaw($u['email'], 'email', [], $o)['queued'] > 0 || $sent;
                if ($sent) $s->sql('INSERT INTO cdb_internal_chat_notify_log(chat_id,user_id,at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE at=NOW()', [$chatId, $uid]);
            }
        } catch (Throwable $e) {
            error_log('Internal chat notify failed: ' . $e->getMessage());
        }
    };
    if (is_file(CDP_ROOT . '/helpers/after_response.php')) {
        require_once CDP_ROOT . '/helpers/after_response.php';
        if (function_exists('cdp_afterResponse')) {
            cdp_afterResponse($task);
            return;
        }
    }
    $task();
}

/* ---------------------------------------------------------------- lookup */

/**
 * Everything about a locker ID, tracking number, phone or e-mail typed in a chat:
 * the customer (photo, contact, counts, latest parcels) or the parcel itself.
 * Staff with view_client_list see customers; view_shipment_list adds parcels.
 */
function ic_lookup(InternalChat $s, $user, string $q): array
{
    $q = trim($q);
    if ($q === '' || mb_strlen($q) > 80) throw new DomainException('Type a locker ID, tracking number, phone or e-mail');
    $canCust = $user->cdp_hasPermission('view_client_list');
    $canShip = $user->cdp_hasPermission('view_shipment_list') || $canCust;
    $route = fn($n, $a) => function_exists('sl_route') ? sl_route($n, $a) : '#';
    $out = ['q' => $q, 'customers' => [], 'parcels' => []];
    $parcel = function ($table, $kind, $where, $args) use ($s, $route) {
        $rows = $s->sql("SELECT p.order_id,p.order_prefix,p.order_no,p.order_date,p.total_weight,p.total_order,p.status_invoice,p.sender_id,s.mod_style status
            FROM $table p LEFT JOIN cdb_styles s ON s.id=p.status_courier WHERE $where ORDER BY p.order_id DESC LIMIT 5", $args)->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($r) => ['kind' => $kind, 'trk' => $r['order_prefix'] . $r['order_no'], 'date' => substr((string) $r['order_date'], 0, 10),
            'kg' => (float) $r['total_weight'], 'amount' => (float) $r['total_order'], 'status' => (string) $r['status'], 'paid' => (string) $r['status_invoice'],
            'sender_id' => (int) $r['sender_id'],
            'href' => $route($kind === 'Air shipment' ? 'ShipmentDetail' : 'PackageDetail', ['id' => $r['order_id']])], $rows);
    };
    $digits = preg_replace('/\D+/', '', $q);
    if ($canShip) {
        $out['parcels'] = array_merge(
            $parcel('cdb_add_order', 'Air shipment', 'p.is_deleted=0 AND CONCAT(p.order_prefix,p.order_no)=?', [$q]),
            $parcel('cdb_customers_packages', 'Sea package', 'CONCAT(p.order_prefix,p.order_no)=?', [$q]));
    }
    if ($canCust) {
        $where = 'u.userlevel=1 AND (u.locker=? OR u.email=?' . (strlen($digits) >= 9 ? ' OR REPLACE(REPLACE(REPLACE(u.phone," ",""),"+",""),"-","") LIKE ?' : '') . ')';
        $args = [$q, $q];
        if (strlen($digits) >= 9) $args[] = '%' . substr($digits, -9);
        $ids = $s->sql("SELECT u.id FROM cdb_users u WHERE $where LIMIT 3", $args)->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids && $out['parcels']) $ids = array_values(array_unique(array_column($out['parcels'], 'sender_id')));
        foreach (array_slice($ids, 0, 3) as $id) {
            $u = $s->sql('SELECT id,fname,lname,locker,email,phone,avatar,created FROM cdb_users WHERE id=?', [(int) $id])->fetch(PDO::FETCH_ASSOC);
            if (!$u) continue;
            $air = (int) $s->sql('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id=? AND is_deleted=0', [$id])->fetchColumn();
            $sea = (int) $s->sql('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id=?', [$id])->fetchColumn();
            $owed = 0.0;
            try {
                $owed = (float) $s->sql("SELECT COALESCE(SUM(total_order),0) FROM (SELECT total_order,status_invoice FROM cdb_add_order WHERE sender_id=? AND is_deleted=0 UNION ALL SELECT total_order,status_invoice FROM cdb_customers_packages WHERE sender_id=?) x WHERE status_invoice=23", [$id, $id])->fetchColumn();
            } catch (Throwable $e) {
            }
            $out['customers'][] = ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']), 'locker' => (string) $u['locker'],
                'email' => (string) $u['email'], 'phone' => (string) $u['phone'], 'avatar' => ic_avatar($u['avatar'] ?? ''), 'since' => substr((string) ($u['created'] ?? ''), 0, 10),
                'air' => $air, 'sea' => $sea, 'owed' => $owed, 'href' => $route('CustomerProfile', ['id' => $u['id']]),
                'recent' => $canShip ? array_slice(array_merge($parcel('cdb_add_order', 'Air shipment', 'p.is_deleted=0 AND p.sender_id=?', [$id]), $parcel('cdb_customers_packages', 'Sea package', 'p.sender_id=?', [$id])), 0, 6) : []];
        }
    }
    return $out;
}

/** Locker IDs / tracking numbers / phones mentioned in text (for AI context). */
function ic_refs(string $text): array
{
    preg_match_all('/\b(?=[A-Z0-9-]*\d)(?=[A-Z0-9-]*[A-Z])[A-Z][A-Z0-9-]{3,19}\b|\+?\b\d{9,13}\b/i', $text, $m);
    return array_slice(array_values(array_unique($m[0])), 0, 4);
}
