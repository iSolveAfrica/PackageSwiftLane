<?php
/**
 * Cost Management AI: insights on the budget dashboard, or an answer to a question about budgets.
 * POST (CSRF): mode=insights|ask, question (for ask), type, role (dashboard filters).
 * Returns JSON {success, text} — or {success:false, text:<reason>}.
 */
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/cost_management.php';
require_once CDP_ROOT . '/helpers/ai_assistant.php';
require_once CDP_ROOT . '/helpers/ai_assistant_llm.php';

$user = new User();
require_login();
require_protected('finance');
$user->cdp_getUserPermissions();
header('Cache-Control: private, no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !cdp_csrf_validate_request()) sl_json(['success' => false, 'text' => 'Your session expired. Reload the page and try again.'], 403);
if (!cm_canView($user)) sl_json(['success' => false, 'text' => 'You do not have access to budgets.'], 403);
if (!cdp_aiConfigured() || (function_exists('cdp_aiCanUse') && !cdp_aiCanUse($user)) || (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO))
    sl_json(['success' => false, 'text' => 'Mr. GEE is not switched on for this account.'], 403);

$hits = array_filter((array) ($_SESSION['cm_ai_hits'] ?? []), fn($t) => $t > time() - 300);
if (count($hits) >= 10) sl_json(['success' => false, 'text' => 'Please wait a few minutes before asking again.'], 429);
$hits[] = time();
$_SESSION['cm_ai_hits'] = $hits;
session_write_close(); // the answer can take a minute; this person's other pages must not wait for it

$mode = ($_POST['mode'] ?? '') === 'ask' ? 'ask' : 'insights';
$question = trim(mb_substr((string) ($_POST['question'] ?? ''), 0, 500));
if ($mode === 'ask' && mb_strlen($question) < 3) sl_json(['success' => false, 'text' => 'Type a question about your budgets.'], 422);

try {
    $dash = cm_dashboard(['type' => (int) ($_POST['type'] ?? 0), 'role' => (int) ($_POST['role'] ?? 0)]);
    $facts = json_encode(cm_aiSummary($dash), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Cost management AI data failed: ' . $e->getMessage());
    sl_json(['success' => false, 'text' => 'Budget data could not be loaded.'], 500);
}

$system = 'You are a management accountant for a courier company. You read budget-vs-actual facts (JSON, amounts in major currency units, '
    . 'used_pct is actual ÷ budget × 100; commitments are unpaid supplier bills). Be concise and practical. Use plain text with short bullet points '
    . '(start lines with "• "), no markdown headings or tables. Only use the numbers given; never invent figures. If the data cannot answer, say so.';
$prompt = $mode === 'ask'
    ? "Budget facts:\n$facts\n\nQuestion: $question"
    : "Budget facts:\n$facts\n\nGive 3–6 insights: where spending is running ahead of budget, risks of overspend before period end, categories with unused budget, and one or two concrete actions.";

$reply = cdp_aiComplete($system, $prompt, null, null, null, 800);
if (empty($reply['ok'])) {
    error_log('Cost management AI failed: ' . ($reply['error'] ?? 'unknown'));
    sl_json(['success' => false, 'text' => 'Mr. GEE could not answer right now. Please try again later.'], 503);
}
sl_json(['success' => true, 'text' => trim((string) ($reply['text'] ?? ''))]);
