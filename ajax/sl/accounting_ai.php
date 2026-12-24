<?php
/**
 * Accounting AI: insights for the page being viewed, or an answer to a question about the books.
 * POST (CSRF) view, from, to, report, account, question → {success, text}.
 * Context is built from the posted ledger only (helpers/accounting_reports.php): the dashboard
 * figures, trial balance, receivable / payable ageing and the open report's rows. Read-only.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/finance_switch.php';
require_once __DIR__ . '/../../helpers/accounting.php';
require_once __DIR__ . '/../../helpers/accounting_reports.php';
require_login();
require_protected('finance');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sl_json(['success' => false, 'message' => 'Invalid method'], 405);
if (!cdp_csrf_validate_request()) sl_json(['success' => false, 'message' => 'Your page expired. Reload and try again.'], 419);
if (!acc_allowed($user)) sl_json(['success' => false, 'message' => 'Your role cannot read the accounts.'], 403);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

require_once __DIR__ . '/../../helpers/ai_assistant.php';
require_once __DIR__ . '/../../helpers/ai_assistant_llm.php';
if (!function_exists('cdp_aiConfigured') || !cdp_aiConfigured()) {
    sl_json(['success' => false, 'message' => 'Mr. GEE is not set up yet. A super admin can add a key in Mr. GEE settings.'], 409);
}

$pdo = (new Conexion())->dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (!acc_ready($pdo)) sl_json(['success' => false, 'message' => 'Accounting has not been set up yet.'], 409);
$s = new SwiftAccounting($pdo, (int) $user->uid);

$pages = acc_pages();
$view = (string) ($_POST['view'] ?? 'dashboard');
if (!isset($pages[$view])) $view = 'dashboard';
$date = fn($v, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $d;
$from = $date($_POST['from'] ?? '', date('Y-01-01'));
$to = $date($_POST['to'] ?? '', date('Y-m-d'));
if ($from > $to) [$from, $to] = [$to, $from];
$report = (string) ($_POST['report'] ?? '');
$account = (int) ($_POST['account'] ?? 0);
$question = trim((string) ($_POST['question'] ?? ''));
if (mb_strlen($question) > 1000) $question = mb_substr($question, 0, 1000);

$m = fn(int $minor) => acc_money($minor);
$lines = [];
try {
    $dash = acc_dashboard($s, $from, $to);
    $lines[] = "Period: $from to $to (currency GHS, accrual basis).";
    $lines[] = 'Income ' . $m($dash['income']) . ', expenses ' . $m($dash['expense']) . ', net profit ' . $m($dash['profit']) . ', cash & banks ' . $m($dash['cash']) . '.';
    $lines[] = 'Accounts payable open ' . $m((int) $dash['payable']) . '; unmatched bank lines ' . (int) $dash['unmatched'] . '; draft journals ' . (int) $dash['drafts'] . '.';
    $live = (array) $dash['live'];
    if ($live) $lines[] = 'Shipping billing (live): billed GHS ' . number_format((float) ($live['billed'] ?? 0), 2) . ', received GHS ' . number_format((float) ($live['received'] ?? 0), 2) . ', customers owe GHS ' . number_format((float) ($live['owing'] ?? 0), 2) . '.';
    $lines[] = 'Monthly (income / expense / cash in / cash out):';
    foreach (array_slice($dash['trend'], -12) as $t) {
        $lines[] = '  ' . $t['month'] . ': ' . $m((int) $t['income']) . ' / ' . $m((int) $t['expense']) . ' / ' . $m((int) $t['cash_in']) . ' / ' . $m((int) $t['cash_out']);
    }
    $lines[] = 'Top expense accounts:';
    foreach (array_slice($dash['categories'], 0, 8) as $c) $lines[] = '  ' . $c['name'] . ': ' . $m((int) $c['amount']);
    $lines[] = 'Bank and cash accounts:';
    foreach ($dash['banks'] as $b) $lines[] = '  ' . $b['code'] . ' ' . $b['name'] . ': ' . $m((int) $b['closing']) . (!empty($b['verified_at']) ? ' (verified ' . substr((string) $b['verified_at'], 0, 10) . ')' : '');
} catch (Throwable $e) {
    error_log('Accounting AI dashboard context: ' . $e->getMessage());
}

/** First rows of a report as compact text. */
$rowsText = function (string $key, int $limit) use ($s, $from, $to, $account): string {
    try {
        $rows = acc_report($s, $key, $from, $to, $account);
    } catch (Throwable $e) {
        return '';
    }
    $out = [];
    foreach (array_slice($rows, 0, $limit) as $r) {
        $out[] = '  ' . implode(' | ', array_map(fn($k, $v) => $k . ': ' . (is_scalar($v) ? mb_substr((string) $v, 0, 60) : ''), array_keys($r), $r));
    }
    if (count($rows) > $limit) $out[] = '  … ' . (count($rows) - $limit) . ' more rows';
    return implode("\n", $out);
};
$extra = [
    'dashboard' => ['ar_summary' => 15, 'ap_summary' => 15],
    'banking' => ['bank_feed' => 25],
    'transactions' => ['source_queue' => 20, 'recent' => 20],
    'bills' => ['ap_detail' => 25],
    'checks' => ['cheques' => 25],
    'register' => ['recent' => 25],
    'rules' => ['bank_feed' => 20],
    'journals' => ['draft_journals' => 20, 'journal' => 25],
    'transfers' => ['recent' => 20],
    'accounts' => ['trial_balance' => 40],
    'reconcile' => ['reconciliation_summary' => 20, 'bank_feed' => 20],
    'budgets' => ['budget_actual' => 30],
    'reports' => [],
    'expenses' => ['profit_detail' => 30],
    'settings' => ['account_list' => 40],
][$view] ?? [];
$reports = acc_reports();
if ($view === 'reports' && isset($reports[$report])) $extra = [$report => 60] + $extra;
foreach ($extra as $key => $limit) {
    if (!isset($reports[$key])) continue;
    $t = $rowsText($key, $limit);
    if ($t !== '') $lines[] = $reports[$key][0] . ":\n" . $t;
}
$context = mb_substr(implode("\n", $lines), 0, 24000);

$system = 'You are a careful chartered accountant helping a Ghana courier and freight company (Swift Lane) read its books. '
    . 'Amounts are in Ghana cedis (GH₵). Use only the figures given; never invent numbers. When something cannot be answered from the data, say what report or page would answer it. '
    . 'Write plain, short sentences a business owner understands. Use "- " bullets. No tables, no markdown headings.';
if ($question !== '') {
    $prompt = "Page: {$pages[$view]}\n\nBooks data:\n$context\n\nQuestion: $question\n\nAnswer the question directly first, then add up to 3 bullets of supporting figures.";
} else {
    $prompt = "Page: {$pages[$view]}\n\nBooks data:\n$context\n\nGive 4-6 insights for this page: what stands out, risks (cash, overdue receivables, unpaid bills, unmatched bank lines, drafts not posted, overspending), trends month to month, and 1-2 concrete next actions in this system. Each as one '- ' bullet with the figure that supports it.";
}
$r = cdp_aiComplete($system, $prompt, null, null, null, 900);
if (empty($r['ok'])) sl_json(['success' => false, 'message' => 'Mr. GEE: ' . ($r['error'] ?? 'no answer')], 502);
sl_json(['success' => true, 'text' => trim((string) $r['text'])]);
