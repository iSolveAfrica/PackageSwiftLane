<?php
/**
 * Invoice Builder ✨: drafts a polite client note for the invoice being built (POST + CSRF).
 * In: order ("air:ID" | "sea:ID"), description. Out: {note} or {message} with an error status.
 * Same access as building invoices (helpers/invoice_builder.php ib_canBuild) plus the AI assistant's own rules.
 */
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/invoice_builder.php';
require_once CDP_ROOT . '/helpers/ai_assistant.php';
require_once CDP_ROOT . '/helpers/ai_assistant_llm.php';
$user = new User();
require_login();
require_protected('finance');
$user->cdp_getUserPermissions();
$core = new Core();
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !cdp_csrf_validate_request()) sl_json(['message' => 'Reload the page and try again.'], 403);
if (!ib_canBuild()) sl_json(['message' => 'You cannot build invoices.'], 403);
if (!cdp_aiConfigured() || (function_exists('cdp_aiCanUse') && !cdp_aiCanUse($user)) || (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO)) sl_json(['message' => 'Mr. GEE is not available for this account.'], 403);

$hits = array_filter((array) ($_SESSION['ib_ai_hits'] ?? []), fn($t) => $t > time() - 300);
if (count($hits) >= 10) sl_json(['message' => 'Please wait a few minutes before asking again.'], 429);
$hits[] = time();
$_SESSION['ib_ai_hits'] = array_values($hits);
session_write_close(); // the answer can take a minute; this person's other pages must not wait for it

[$kind, $oid] = array_pad(explode(':', (string) ($_POST['order'] ?? '')), 2, 0);
$doc = (int) $oid > 0 ? ib_orderDoc($kind === 'sea' ? 'sea' : 'air', (int) $oid) : null;
if (!$doc) sl_json(['message' => 'Choose a shipment first.'], 404);

$cur = (array) $doc['currency'];
$facts = [
    'company' => $doc['company']['name'] ?? '', 'customer_first_name' => preg_split('/\s+/', trim((string) ($doc['bill_to']['name'] ?? '')))[0] ?? '',
    'invoice_number' => $doc['number'], 'invoice_date' => $doc['date'], 'due_date' => $doc['due_date'] ?: null, 'status' => $doc['status'][0] ?? '',
    'total' => ib_money($doc['total'], $cur), 'amount_paid' => $doc['paid'] > 0 ? ib_money($doc['paid'], $cur) : null,
    'balance' => $doc['paid'] < $doc['total'] ? ib_money($doc['total'] - $doc['paid'], $cur) : ib_money(0, $cur),
    'charges' => array_map(fn($i) => $i['name'] . ': ' . ib_money($i['subtotal'], $cur), $doc['items']),
    'payment_method' => $doc['payment_method'] ?: null, 'invoice_description' => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 500) ?: null,
];
$system = 'You write the short client note printed on a courier company invoice. Write 2 to 4 warm, polite, professional sentences '
    . 'addressed to the customer by first name. Thank them, mention the invoice number and the amount due or that it is paid, '
    . 'and the due date only if one is given. Use only the facts supplied; never invent amounts, dates, discounts, bank details or links. '
    . 'Plain text only: no markdown, no subject line, no signature, no placeholders.';
$reply = cdp_aiComplete($system, json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), null, null, null, 400);
$note = trim(preg_replace(['/^\s*(note|client note)\s*:\s*/i', '/[*#`]+/'], '', (string) ($reply['text'] ?? '')));
if (empty($reply['ok']) || $note === '') sl_json(['message' => 'The assistant could not write a note just now. Try again or write it yourself.'], 503);
sl_json(['note' => mb_substr($note, 0, 1500)]);
