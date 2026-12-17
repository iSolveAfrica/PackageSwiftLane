<?php
/**
 * What Mr. GEE has learned (helpers/support_learn.php), from the AI for Customers page.
 * POST action=approve id [question] [answer]   suggested / unanswered -> approved (Mr. GEE may use it)
 * POST action=dismiss id                       not useful: kept out of Mr. GEE's answers
 * POST action=teach question answer            a new answer written by the team
 * Customer service administrators only: what Mr. GEE tells customers is their call. Every change is logged.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/support_king.php';
require_once __DIR__ . '/../../helpers/support_learn.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_login();

header('Content-Type: application/json; charset=utf-8');
$reply = function (array $body, $code = 200) {
    if ($code !== 200) {
        http_response_code($code);
    }
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $reply(['ok' => false, 'error' => 'POST required'], 405);
}
if (!cdp_csIsAdmin($user)) {
    $reply(['ok' => false, 'error' => 'Only customer service administrators can teach ' . cdp_kingName() . '.'], 403);
}
if (!cdp_csLearnEnsure()) {
    $reply(['ok' => false, 'error' => 'The learning tables could not be created.']);
}
$uid = cdp_csUid();
$now = cdp_csNow();
$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$question = cdp_csClip(trim((string) ($_POST['question'] ?? '')), 1000);
$answer = cdp_csClip(trim((string) ($_POST['answer'] ?? '')), 4000);
$log = function (string $what, int $rowId, string $label) {
    cdp_activityLog(['module' => 'support', 'action' => 'king_learn.' . $what, 'verb' => 'update', 'outcome' => 'ok',
        'summary' => $what . ' an answer for ' . cdp_kingName(), 'entity_type' => 'king_answer', 'entity_id' => $rowId, 'entity_label' => mb_substr($label, 0, 120)]);
};

switch ($action) {
    case 'approve':
        $row = cdp_csOne("SELECT id, question, answer FROM cdb_cs_learned WHERE id = :i", [':i' => $id]);
        if (!$row) {
            $reply(['ok' => false, 'error' => 'Not found.']);
        }
        $q = $question !== '' ? $question : (string) $row->question;
        $a = $answer !== '' ? $answer : trim((string) $row->answer);
        if ($a === '') {
            $reply(['ok' => false, 'error' => 'Write the answer first.']);
        }
        cdp_csX("UPDATE cdb_cs_learned SET question = :q, question_key = :k, answer = :a, status = 'approved', approved_by = :u, answered_by = COALESCE(answered_by, :u2), updated_at = :n WHERE id = :i",
            [':q' => $q, ':k' => cdp_csLearnKey($q), ':a' => $a, ':u' => $uid, ':u2' => $uid, ':n' => $now, ':i' => $id]);
        $log('approved', $id, $q);
        $reply(['ok' => true, 'message' => cdp_kingName() . ' will use this answer']);

    case 'dismiss':
        cdp_csX("UPDATE cdb_cs_learned SET status = 'dismissed', approved_by = :u, updated_at = :n WHERE id = :i", [':u' => $uid, ':n' => $now, ':i' => $id]);
        $log('dismissed', $id, '#' . $id);
        $reply(['ok' => true, 'message' => 'Removed. ' . cdp_kingName() . ' will not use it']);

    case 'teach':
        if ($question === '' || $answer === '') {
            $reply(['ok' => false, 'error' => 'Write both the question and the answer.']);
        }
        $r = cdp_csX("INSERT INTO cdb_cs_learned (question, question_key, answer, status, source, answered_by, approved_by, times_asked, created_at, updated_at)
            VALUES (:q, :k, :a, 'approved', 'manual', :u, :u2, 0, :n, :n2)",
            [':q' => $question, ':k' => cdp_csLearnKey($question), ':a' => $answer, ':u' => $uid, ':u2' => $uid, ':n' => $now, ':n2' => $now]);
        $log('taught', (int) ($r['id'] ?? 0), $question);
        $reply(['ok' => true, 'message' => cdp_kingName() . ' learned a new answer']);
}
$reply(['ok' => false, 'error' => 'Unknown action.'], 400);
