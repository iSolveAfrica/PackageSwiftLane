<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * Staff side of the AI assistant (swift_ai.php).
 *
 * Any staff member (swiftai_canAnswer):
 *   stats, inbox, conversation, reply, take, handback, close,
 *   knowledge_list, knowledge_save, knowledge_status, knowledge_delete, try
 * Admins and super admins only (swiftai_canManage):
 *   settings_save, test
 */

require_once(__DIR__ . '/../../loader.php');
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/swift_ai.php');
require_login();

header('Content-Type: application/json; charset=utf-8');

function swa_out(array $data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$user = new User();
if (!swiftai_canAnswer($user)) {
    swa_out(['ok' => false, 'error' => 'Not allowed'], 403);
}
if (!swiftai_ensureTables()) {
    swa_out(['ok' => false, 'error' => 'Could not create the AI assistant tables. Check the database user may CREATE TABLE.'], 500);
}

$me     = (int) $user->uid;
$action = (string) ($_POST['action'] ?? '');
$manage = ['settings_save', 'test'];
if (in_array($action, $manage, true) && !swiftai_canManage($user)) {
    swa_out(['ok' => false, 'error' => 'Only admins can change the assistant settings.'], 403);
}

function swa_conv($id)
{
    $conv = swiftai_conversation((int) $id);
    if (!$conv) {
        swa_out(['ok' => false, 'error' => 'Chat not found'], 404);
    }
    return $conv;
}

switch ($action) {

    case 'stats': {
        $db = new Conexion;
        $db->cdp_query("SELECT
                (SELECT COUNT(*) FROM cdb_swiftai_conversations WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS chats,
                (SELECT COUNT(*) FROM cdb_swiftai_conversations WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY) AND handover_reason IS NULL) AS ai_only,
                (SELECT COUNT(*) FROM cdb_swiftai_conversations WHERE status = 'waiting') AS waiting,
                (SELECT COUNT(*) FROM cdb_swiftai_messages WHERE sender = 'ai' AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS ai_replies,
                (SELECT COUNT(*) FROM cdb_swiftai_messages WHERE feedback = 1 AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS thumbs_up,
                (SELECT COUNT(*) FROM cdb_swiftai_messages WHERE feedback = -1 AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS thumbs_down,
                (SELECT COUNT(*) FROM cdb_swiftai_knowledge WHERE status = 'approved') AS known,
                (SELECT COUNT(*) FROM cdb_swiftai_knowledge WHERE status = 'gap') AS gaps,
                (SELECT COUNT(*) FROM cdb_swiftai_knowledge WHERE status = 'pending') AS pending,
                (SELECT COUNT(*) FROM cdb_swiftai_knowledge WHERE source = 'learned' AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)) AS learned_30d");
        $r = $db->cdp_registro();
        swa_out(['ok' => true, 'stats' => $r, 'ready' => swiftai_aiReady(), 'reason' => swiftai_notReadyReason(),
                 'last_error' => (string) swiftai_setting('last_error')]);
    }

    case 'inbox': {
        $filter = (string) ($_POST['filter'] ?? 'open');
        $where = [
            'open'    => "c.status IN ('waiting','staff')",
            'waiting' => "c.status = 'waiting'",
            'mine'    => "c.status = 'staff' AND c.assigned_to = " . $me,
            'ai'      => "c.status = 'ai'",
            'closed'  => "c.status = 'closed'",
            'all'     => "1=1",
        ][$filter] ?? "c.status IN ('waiting','staff')";
        $search = trim((string) ($_POST['search'] ?? ''));
        $db = new Conexion;
        $sql = "SELECT c.*, u.fname, u.lname, u.locker, s.fname AS staff_fname,
                       (SELECT body FROM cdb_swiftai_messages m WHERE m.conversation_id = c.id AND m.sender <> 'system' ORDER BY m.id DESC LIMIT 1) AS last_body,
                       (SELECT COUNT(*) FROM cdb_swiftai_messages m WHERE m.conversation_id = c.id) AS n_msgs
                FROM cdb_swiftai_conversations c
                LEFT JOIN cdb_users u ON u.id = c.customer_id
                LEFT JOIN cdb_users s ON s.id = c.assigned_to
                WHERE $where";
        if ($search !== '') {
            $sql .= " AND (CONCAT(u.fname, ' ', u.lname) LIKE :q OR u.locker LIKE :q2
                       OR EXISTS (SELECT 1 FROM cdb_swiftai_messages m WHERE m.conversation_id = c.id AND m.body LIKE :q3))";
        }
        $sql .= " ORDER BY (c.status = 'waiting') DESC, c.staff_unread DESC, c.updated_at DESC LIMIT 100";
        $db->cdp_query($sql);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $db->bind(':q', $like);
            $db->bind(':q2', $like);
            $db->bind(':q3', $like);
        }
        $out = [];
        foreach ((array) $db->cdp_registros() as $c) {
            $out[] = [
                'id'       => (int) $c->id,
                'customer' => trim($c->fname . ' ' . $c->lname) ?: ('Customer #' . (int) $c->customer_id),
                'locker'   => (string) $c->locker,
                'status'   => (string) $c->status,
                'reason'   => (string) $c->handover_reason,
                'staff'    => (string) $c->staff_fname,
                'unread'   => (int) $c->staff_unread,
                'last'     => mb_substr((string) $c->last_body, 0, 140),
                'messages' => (int) $c->n_msgs,
                'updated'  => date('d M H:i', strtotime($c->updated_at)),
            ];
        }
        swa_out(['ok' => true, 'chats' => $out, 'waiting' => swiftai_waitingCount()]);
    }

    case 'conversation': {
        $conv = swa_conv($_POST['id'] ?? 0);
        $db = new Conexion;
        $db->cdp_query("SELECT id, fname, lname, locker, email, phone FROM cdb_users WHERE id = :id");
        $db->bind(':id', (int) $conv->customer_id);
        $cust = $db->cdp_registro();
        if ((int) $conv->staff_unread > 0) {
            $db->cdp_query("UPDATE cdb_swiftai_conversations SET staff_unread = 0 WHERE id = :id");
            $db->bind(':id', (int) $conv->id);
            $db->cdp_execute();
        }
        $msgs = [];
        foreach (swiftai_messages((int) $conv->id, (int) ($_POST['after'] ?? 0), 500) as $m) {
            $msgs[] = [
                'id' => (int) $m->id, 'sender' => $m->sender, 'body' => $m->body,
                'name' => $m->sender === 'staff' ? (trim((string) $m->staff_fname) ?: 'Team') : '',
                'time' => date('d M H:i', strtotime($m->created_at)), 'feedback' => (int) $m->feedback,
            ];
        }
        swa_out(['ok' => true, 'conversation' => [
            'id' => (int) $conv->id, 'status' => $conv->status, 'reason' => (string) $conv->handover_reason,
            'assigned_to' => (int) $conv->assigned_to,
            'customer' => $cust ? ['id' => (int) $cust->id, 'name' => trim($cust->fname . ' ' . $cust->lname),
                                   'locker' => (string) $cust->locker, 'email' => (string) $cust->email,
                                   'phone' => (string) ($cust->phone ?? '')] : null,
        ], 'messages' => $msgs]);
    }

    case 'reply': {
        $conv = swa_conv($_POST['id'] ?? 0);
        $text = trim((string) ($_POST['text'] ?? ''));
        if ($text === '') {
            swa_out(['ok' => false, 'error' => 'Type a reply first.'], 422);
        }
        if ($conv->status === 'closed') {
            swa_out(['ok' => false, 'error' => 'This chat is closed. The customer starts a new one by writing again.'], 409);
        }
        swiftai_addMessage((int) $conv->id, 'staff', mb_substr($text, 0, 4000), ['staff_id' => $me]);
        swiftai_setStatus((int) $conv->id, 'staff', ['assigned_to' => $me]);

        // Learn from the answer once the response has gone back to the browser.
        require_once(__DIR__ . '/../../helpers/after_response.php');
        $convId = (int) $conv->id;
        cdp_afterResponse(function () use ($convId, $me) {
            require_once(__DIR__ . '/../../helpers/swift_ai_engine.php');
            swiftai_learnFromStaffReply($convId, $me);
        });
        swa_out(['ok' => true]);
    }

    case 'take': {
        $conv = swa_conv($_POST['id'] ?? 0);
        swiftai_setStatus((int) $conv->id, 'staff', ['assigned_to' => $me]);
        swa_out(['ok' => true]);
    }

    case 'handback': {
        $conv = swa_conv($_POST['id'] ?? 0);
        swiftai_setStatus((int) $conv->id, 'ai', ['assigned_to' => null]);
        swiftai_addMessage((int) $conv->id, 'system', 'The assistant is back to help. Ask for a person any time.');
        swa_out(['ok' => true]);
    }

    case 'close': {
        $conv = swa_conv($_POST['id'] ?? 0);
        swiftai_setStatus((int) $conv->id, 'closed');
        swa_out(['ok' => true]);
    }

    case 'knowledge_list': {
        $status = (string) ($_POST['status'] ?? 'approved');
        if (!in_array($status, ['approved', 'pending', 'gap', 'rejected'], true)) {
            $status = 'approved';
        }
        $search = trim((string) ($_POST['search'] ?? ''));
        $db = new Conexion;
        $sql = "SELECT k.*, u.fname AS by_fname FROM cdb_swiftai_knowledge k
                LEFT JOIN cdb_users u ON u.id = k.updated_by
                WHERE k.status = :s";
        if ($search !== '') {
            $sql .= " AND (k.question LIKE :q OR k.answer LIKE :q2)";
        }
        $sql .= $status === 'gap' ? " ORDER BY k.asked_count DESC, k.id DESC" : " ORDER BY k.updated_at DESC";
        $db->cdp_query($sql . " LIMIT 300");
        $db->bind(':s', $status);
        if ($search !== '') {
            $db->bind(':q', '%' . $search . '%');
            $db->bind(':q2', '%' . $search . '%');
        }
        $out = [];
        foreach ((array) $db->cdp_registros() as $k) {
            $out[] = [
                'id' => (int) $k->id, 'question' => $k->question, 'answer' => (string) $k->answer,
                'source' => $k->source, 'asked' => (int) $k->asked_count, 'used' => (int) $k->used_count,
                'helpful' => (int) $k->helpful, 'unhelpful' => (int) $k->unhelpful,
                'conversation_id' => (int) $k->conversation_id,
                'by' => (string) $k->by_fname, 'updated' => date('d M Y', strtotime($k->updated_at)),
            ];
        }
        $db->cdp_query("SELECT status, COUNT(*) AS n FROM cdb_swiftai_knowledge GROUP BY status");
        $counts = [];
        foreach ((array) $db->cdp_registros() as $r) {
            $counts[$r->status] = (int) $r->n;
        }
        swa_out(['ok' => true, 'items' => $out, 'counts' => $counts]);
    }

    case 'knowledge_save': {
        $id = (int) ($_POST['id'] ?? 0);
        $q  = trim((string) ($_POST['question'] ?? ''));
        $a  = trim((string) ($_POST['answer'] ?? ''));
        if ($q === '' || $a === '') {
            swa_out(['ok' => false, 'error' => 'Write both the question and the answer.'], 422);
        }
        $q = mb_substr($q, 0, 1000);
        $a = mb_substr($a, 0, 6000);
        if ($id > 0) {
            // Saving an answer to a listed question (or editing one) puts it to use.
            $db = new Conexion;
            $db->cdp_query("UPDATE cdb_swiftai_knowledge
                            SET question = :q, answer = :a, status = 'approved', updated_by = :u, updated_at = :t
                            WHERE id = :id");
            $db->bind(':q', $q);
            $db->bind(':a', $a);
            $db->bind(':u', $me);
            $db->bind(':t', swiftai_now());
            $db->bind(':id', $id);
            $db->cdp_execute();
        } else {
            $id = swiftai_knowledgeInsert($q, $a, 'approved', 'manual', $me);
        }
        swa_out(['ok' => true, 'id' => $id]);
    }

    case 'knowledge_status': {
        $id = (int) ($_POST['id'] ?? 0);
        $st = (string) ($_POST['status'] ?? '');
        if (!in_array($st, ['approved', 'rejected', 'pending'], true)) {
            swa_out(['ok' => false, 'error' => 'Bad status'], 422);
        }
        $db = new Conexion;
        if ($st === 'approved') {
            $db->cdp_query("SELECT answer FROM cdb_swiftai_knowledge WHERE id = :id");
            $db->bind(':id', $id);
            $r = $db->cdp_registro();
            if (!$r || trim((string) $r->answer) === '') {
                swa_out(['ok' => false, 'error' => 'Write an answer before approving.'], 422);
            }
        }
        $db->cdp_query("UPDATE cdb_swiftai_knowledge SET status = :s, updated_by = :u, updated_at = :t WHERE id = :id");
        $db->bind(':s', $st);
        $db->bind(':u', $me);
        $db->bind(':t', swiftai_now());
        $db->bind(':id', $id);
        $db->cdp_execute();
        swa_out(['ok' => true]);
    }

    case 'knowledge_delete': {
        $db = new Conexion;
        $db->cdp_query("DELETE FROM cdb_swiftai_knowledge WHERE id = :id");
        $db->bind(':id', (int) ($_POST['id'] ?? 0));
        $db->cdp_execute();
        swa_out(['ok' => true]);
    }

    case 'customers': {
        // Customer picker for the "Try it" box (select2 format).
        $q = trim((string) ($_POST['q'] ?? ''));
        $out = [];
        if (mb_strlen($q) >= 2) {
            $db = new Conexion;
            $db->cdp_query("SELECT u.id, u.fname, u.lname, u.locker FROM cdb_users u
                            LEFT JOIN cdb_user_roles r ON r.role_id = u.userlevel
                            WHERE (r.is_client = 1 OR (r.role_id IS NULL AND u.userlevel = 1))
                              AND (CONCAT(u.fname, ' ', u.lname) LIKE :q OR u.email LIKE :q2 OR u.locker LIKE :q3)
                            ORDER BY u.fname LIMIT 20");
            $like = '%' . $q . '%';
            $db->bind(':q', $like);
            $db->bind(':q2', $like);
            $db->bind(':q3', $like);
            foreach ((array) $db->cdp_registros() as $r) {
                $out[] = ['id' => (int) $r->id, 'text' => trim($r->fname . ' ' . $r->lname) . ($r->locker ? ' (' . $r->locker . ')' : '')];
            }
        }
        swa_out(['results' => $out]);
    }

    case 'try': {
        // Staff try the assistant. With a customer chosen it sees that
        // customer's records, exactly as they would; nothing is saved.
        if (!swiftai_aiReady()) {
            swa_out(['ok' => false, 'error' => swiftai_notReadyReason()], 409);
        }
        $history = json_decode((string) ($_POST['history'] ?? '[]'), true);
        if (!is_array($history) || !$history) {
            swa_out(['ok' => false, 'error' => 'Type a question first.'], 422);
        }
        $messages = [];
        foreach (array_slice($history, -20) as $h) {
            $role = ($h['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $text = mb_substr(trim((string) ($h['text'] ?? '')), 0, 2000);
            if ($text === '') {
                continue;
            }
            if ($messages && $messages[count($messages) - 1]['role'] === $role) {
                $messages[count($messages) - 1]['content'] .= "\n\n" . $text;
            } else {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }
        while ($messages && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        $customer = (object) ['id' => 0, 'fname' => 'Test', 'lname' => 'Customer', 'locker' => '', 'email' => '', 'phone' => ''];
        $custId = (int) ($_POST['customer_id'] ?? 0);
        if ($custId > 0) {
            $db = new Conexion;
            $db->cdp_query("SELECT * FROM cdb_users WHERE id = :id LIMIT 1");
            $db->bind(':id', $custId);
            $row = $db->cdp_registro();
            if ($row && swiftai_isCustomer((object) ['logged_in' => true, 'userlevel' => $row->userlevel])) {
                $customer = $row;
            }
        }
        session_write_close();
        @set_time_limit(150);
        require_once(__DIR__ . '/../../helpers/swift_ai_engine.php');
        try {
            $res = swiftai_reply((object) ['id' => 0], $customer, $messages);
        } catch (Throwable $e) {
            swa_out(['ok' => false, 'error' => swiftai_describeError($e)], 502);
        }
        swa_out(['ok' => true, 'text' => $res['text'], 'handover' => $res['handover'], 'knowledge_ids' => $res['knowledge_ids'],
                 'model' => $res['model'] ?? '', 'tokens' => ($res['input_tokens'] ?? 0) + ($res['output_tokens'] ?? 0)]);
    }

    case 'settings_save': {
        $fields = ['assistant_name' => 80, 'greeting' => 600, 'business_info' => 30000];
        foreach ($fields as $k => $max) {
            if (isset($_POST[$k])) {
                swiftai_settingSet($k, mb_substr(trim((string) $_POST[$k]), 0, $max), $me);
            }
        }
        if (isset($_POST['enabled'])) {
            swiftai_settingSet('enabled', $_POST['enabled'] === '1' ? '1' : '0', $me);
        }
        if (isset($_POST['model']) && array_key_exists($_POST['model'], swiftai_models())) {
            swiftai_settingSet('model', $_POST['model'], $me);
        }
        if (isset($_POST['effort']) && in_array($_POST['effort'], ['low', 'medium', 'high'], true)) {
            swiftai_settingSet('effort', $_POST['effort'], $me);
        }
        if (isset($_POST['learn_mode']) && in_array($_POST['learn_mode'], ['auto', 'review'], true)) {
            swiftai_settingSet('learn_mode', $_POST['learn_mode'], $me);
        }
        if (isset($_POST['max_per_hour'])) {
            swiftai_settingSet('max_per_hour', (string) max(5, min(500, (int) $_POST['max_per_hour'])), $me);
        }
        // The key is written only when a new one is typed; the page never shows it.
        $key = trim((string) ($_POST['api_key'] ?? ''));
        if ($key !== '') {
            swiftai_settingSet('api_key', $key, $me);
            swiftai_settingSet('last_error', '', $me);
        }
        if (!empty($_POST['clear_key'])) {
            swiftai_settingSet('api_key', '', $me);
        }
        swa_out(['ok' => true, 'ready' => swiftai_aiReady(), 'reason' => swiftai_notReadyReason()]);
    }

    case 'test': {
        if (swiftai_apiKey() === '') {
            swa_out(['ok' => false, 'message' => 'Save a Claude API key first.']);
        }
        if (!swiftai_libraryReady()) {
            swa_out(['ok' => false, 'message' => swiftai_notReadyReason()]);
        }
        require_once(__DIR__ . '/../../helpers/swift_ai_engine.php');
        $res = swiftai_testConnection();
        if ($res['ok']) {
            swiftai_settingSet('last_error', '', $me);
        }
        swa_out($res);
    }
}

swa_out(['ok' => false, 'error' => 'Unknown action'], 400);
