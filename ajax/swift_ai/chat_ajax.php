<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * Customer side of the AI chat (views/inc/swift_ai_widget.php).
 *
 * POST action=
 *   open      the open conversation, its messages and the assistant's name/greeting
 *   send      text=...  the customer's message; the assistant answers unless a person has the chat
 *   poll      after=ID  messages newer than ID (team replies arrive this way)
 *   feedback  message_id=ID value=1|-1  thumbs up / down on an assistant reply
 *   human     pass the chat to the team
 *   restart   close this chat and start a fresh one
 *
 * Every action works on the logged-in customer's own conversation only.
 */

require_once(__DIR__ . '/../../loader.php');
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/swift_ai.php');
require_login();

header('Content-Type: application/json; charset=utf-8');

function swc_out(array $data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$user = new User();
if (!swiftai_isCustomer($user)) {
    swc_out(['ok' => false, 'error' => 'Only customers use this chat.'], 403);
}
if (!swiftai_enabled()) {
    swc_out(['ok' => false, 'error' => 'The chat is switched off.'], 403);
}
if (!swiftai_ensureTables()) {
    swc_out(['ok' => false, 'error' => 'The chat is not available right now.'], 500);
}

$customer = $user->cdp_getUserData();
$cid      = (int) $user->uid;
$action   = (string) ($_POST['action'] ?? 'open');

/** One message as the widget shows it. */
function swc_shape($m)
{
    $name = '';
    if ($m->sender === 'ai') {
        $name = swiftai_setting('assistant_name') ?: 'Swift Assistant';
    } elseif ($m->sender === 'staff') {
        $name = trim((string) ($m->staff_fname ?? '')) ?: 'Team';
    }
    return [
        'id'       => (int) $m->id,
        'sender'   => (string) $m->sender,
        'name'     => $name,
        'body'     => (string) $m->body,
        'time'     => date('H:i', strtotime($m->created_at)),
        'feedback' => (int) $m->feedback,
    ];
}

function swc_state($conv, $after = 0)
{
    $msgs = $conv ? array_map('swc_shape', swiftai_messages((int) $conv->id, (int) $after)) : [];
    if ($conv && (int) $conv->customer_unread > 0) {
        $db = new Conexion;
        $db->cdp_query("UPDATE cdb_swiftai_conversations SET customer_unread = 0 WHERE id = :id");
        $db->bind(':id', (int) $conv->id);
        $db->cdp_execute();
    }
    return [
        'ok'       => true,
        'status'   => $conv ? (string) $conv->status : 'ai',
        'ai_ready' => swiftai_aiReady(),
        'messages' => $msgs,
    ];
}

function swc_handover($conv, $reason, $note)
{
    swiftai_setStatus((int) $conv->id, 'waiting', ['reason' => $reason]);
    swiftai_addMessage((int) $conv->id, 'system', $note);
}

switch ($action) {

    case 'open': {
        $conv = swiftai_openConversation($cid);
        $state = swc_state($conv);
        $state['assistant_name'] = swiftai_setting('assistant_name') ?: 'Swift Assistant';
        $state['greeting'] = swiftai_aiReady()
            ? (string) swiftai_setting('greeting')
            : 'Hi! Send us a message and someone from our team will reply right here.';
        $state['first_name'] = trim((string) ($customer->fname ?? ''));
        swc_out($state);
    }

    case 'poll': {
        $conv = swiftai_openConversation($cid);
        swc_out(swc_state($conv, (int) ($_POST['after'] ?? 0)));
    }

    case 'send': {
        $text = trim((string) ($_POST['text'] ?? ''));
        $after = (int) ($_POST['after'] ?? 0);
        if ($text === '') {
            swc_out(['ok' => false, 'error' => 'Type a message first.'], 422);
        }
        if (mb_strlen($text) > 2000) {
            $text = mb_substr($text, 0, 2000);
        }
        $limit = max(5, (int) swiftai_setting('max_per_hour'));
        if (swiftai_customerMessagesLastHour($cid) >= $limit) {
            swc_out(['ok' => false, 'error' => 'You have sent a lot of messages in the last hour. Please wait a little, or call us.'], 429);
        }

        $conv = swiftai_conversationFor($cid);
        swiftai_addMessage((int) $conv->id, 'customer', $text);

        if ($conv->status === 'ai') {
            if (!swiftai_aiReady()) {
                // No AI right now: the message goes straight to the team.
                swc_handover($conv, 'Customer message (assistant not set up)', 'Your message has been sent to our team. Someone will reply here.');
            } else {
                // The reply can take a few seconds: release the session so the
                // customer's other pages and the poll are not blocked meanwhile.
                session_write_close();
                @set_time_limit(150);
                require_once(__DIR__ . '/../../helpers/swift_ai_engine.php');
                try {
                    $res = swiftai_reply($conv, $customer);
                    if (!empty($res['text'])) {
                        swiftai_addMessage((int) $conv->id, 'ai', $res['text'], [
                            'knowledge_ids' => $res['knowledge_ids'] ?? [],
                            'model'         => $res['model'] ?? null,
                            'input_tokens'  => $res['input_tokens'] ?? null,
                            'output_tokens' => $res['output_tokens'] ?? null,
                        ]);
                        swiftai_knowledgeCountUse($res['knowledge_ids'] ?? []);
                    }
                    if (!empty($res['handover'])) {
                        swc_handover($conv, $res['handover'], 'Passed to our team. A team member will reply in this chat.');
                    }
                } catch (Throwable $e) {
                    error_log('[swift_ai] reply failed: ' . get_class($e) . ': ' . $e->getMessage());
                    require_once(__DIR__ . '/../../helpers/swift_ai_engine.php');
                    swiftai_settingSet('last_error', date('Y-m-d H:i') . ' - ' . swiftai_describeError($e));
                    // The customer is never left without an answer: a person takes over.
                    swiftai_addMessage((int) $conv->id, 'ai', "Sorry, I'm having trouble answering right now, so I've sent your message to our team. Someone will reply here.");
                    swc_handover($conv, 'Assistant error: ' . swiftai_describeError($e), 'Passed to our team.');
                }
            }
        }
        swc_out(swc_state(swiftai_conversation((int) $conv->id), $after));
    }

    case 'feedback': {
        $mid = (int) ($_POST['message_id'] ?? 0);
        $val = (int) ($_POST['value'] ?? 0);
        if (!in_array($val, [1, -1], true)) {
            swc_out(['ok' => false, 'error' => 'Bad value'], 422);
        }
        $db = new Conexion;
        $db->cdp_query("SELECT m.id, m.feedback, m.knowledge_ids FROM cdb_swiftai_messages m
                        JOIN cdb_swiftai_conversations c ON c.id = m.conversation_id
                        WHERE m.id = :m AND c.customer_id = :c AND m.sender = 'ai' LIMIT 1");
        $db->bind(':m', $mid);
        $db->bind(':c', $cid);
        $m = $db->cdp_registro();
        if (!$m) {
            swc_out(['ok' => false, 'error' => 'Not found'], 404);
        }
        if ((int) $m->feedback !== $val) {
            $db->cdp_query("UPDATE cdb_swiftai_messages SET feedback = :v WHERE id = :m");
            $db->bind(':v', $val);
            $db->bind(':m', $mid);
            $db->cdp_execute();
            if ((int) $m->feedback === 0) {
                swiftai_knowledgeScore(explode(',', (string) $m->knowledge_ids), $val);
            }
        }
        swc_out(['ok' => true]);
    }

    case 'human': {
        $conv = swiftai_conversationFor($cid);
        if ($conv->status === 'ai') {
            swc_handover($conv, 'Customer asked for a person', 'You asked for a person. A team member will reply in this chat.');
        }
        swc_out(swc_state(swiftai_conversation((int) $conv->id), (int) ($_POST['after'] ?? 0)));
    }

    case 'restart': {
        $conv = swiftai_openConversation($cid);
        if ($conv) {
            swiftai_setStatus((int) $conv->id, 'closed');
        }
        swc_out(['ok' => true, 'status' => 'ai', 'messages' => []]);
    }
}

swc_out(['ok' => false, 'error' => 'Unknown action'], 400);
