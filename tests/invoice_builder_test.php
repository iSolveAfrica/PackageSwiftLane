<?php
/**
 * Invoice Builder tests (CLI, no MySQL): settings cleaning, HTML sanitising, invoice rendering
 * (pagination rules, long descriptions, missing optional fields) and the version freeze rule
 * (run against an in-memory SQLite database when pdo_sqlite is available).
 *
 *   php tests/invoice_builder_test.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__));
require_once CDP_ROOT . '/helpers/invoice_builder.php';

$pass = 0;
$fail = 0;
function ok(bool $cond, string $what): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  ok   $what\n"; } else { $fail++; echo "  FAIL $what\n"; }
}
function has(string $html, string $needle): bool { return strpos($html, $needle) !== false; }

echo "Settings\n";
$def = ib_clean([]);
ok($def === ib_clean(ib_defaults()), 'empty stored settings fall back to the defaults');
$form = ib_clean(['page' => ['bg' => 'red;}body{x', 'font' => 'comic', 'orientation' => 'landscape'], 'title' => ['size' => 999, 'text' => 'Bill'], 'columns' => ['subtotal', 'bogus', 'item', 'item']], true);
ok($form['page']['bg'] === '#ffffff', 'an invalid colour is replaced (no CSS injection)');
ok($form['page']['font'] === 'system', 'an unknown font falls back to system');
ok($form['page']['orientation'] === 'landscape', 'orientation landscape kept');
ok($form['title']['size'] === 56, 'title size is clamped');
ok($form['columns'] === ['subtotal', 'item'], 'columns keep their order, unknown and duplicate keys dropped');
ok($form['logo']['show'] === false && $form['qr']['show'] === false, 'an unticked checkbox in the form means off');
ok(count(ib_starters()) === 3 && array_column(ib_starters(), 0) === ['Classic', 'Modern Green', 'Minimal'], 'three starter templates');

echo "Sanitising\n";
$dirty = '<p onclick="x()">Hi <script>alert(1)</script><b style="color:red">there</b> <a href="javascript:alert(1)">bad</a> <a href="https://ok.example">good</a><img src=x onerror=alert(1)><iframe src="//e"></iframe></p>';
$clean = ib_cleanHtml($dirty);
ok(!has($clean, '<script') && !has($clean, 'alert(1)<') && !has($clean, 'onclick') && !has($clean, 'onerror') && !has($clean, '<iframe') && !has($clean, '<img'), 'scripts, handlers, images and frames removed');
ok(!has($clean, 'javascript:') && has($clean, 'href="https://ok.example"') && !has($clean, 'style='), 'only http(s)/mailto links survive; no style attributes');
ok(has($clean, '<b>there</b>'), 'simple formatting kept');
ok(ib_cleanHtml('<p> </p><br>') === '', 'markup with no text is treated as empty');

echo "Rendering the sample invoice\n";
$doc = ib_sampleDoc();
$html = ib_render(ib_defaults(), $doc);
ok(has($html, '@page{size:A4 portrait'), 'A4 page size');
ok(has($html, 'thead{display:table-header-group}'), 'table header repeats on every printed page');
ok(has($html, 'tr{break-inside:avoid;page-break-inside:avoid}'), 'item rows never split across pages');
ok(has($html, '.ib-totals{') && has($html, 'break-inside:avoid'), 'totals block kept together');
ok(substr_count($html, '<tr><td class="c-no">') === count($doc['items']), 'every item line is rendered (' . count($doc['items']) . ' lines, enough for 2 pages)');
$long = $doc['items'][1]['description'];
ok(mb_strlen($long) > 500 && has($html, h($long)), 'the long description is printed in full');
ok(has($html, '.c-description{white-space:pre-line;width:42%;overflow-wrap:anywhere;word-break:break-word}'), 'long descriptions wrap inside their cell');
foreach (['VAT (15%)', 'NHIL (2.5%)', 'GETFund levy (2.5%)', 'COVID-19 levy (1%)'] as $tx) ok(has($html, '<th scope="row">' . h($tx) . '</th>'), "tax line “{$tx}”");
ok(has($html, '−$20.00'), 'discount shown as a negative amount');
ok(has($html, '>Grand total</th><td>' . h(ib_money($doc['total'], $doc['currency']))), 'grand total is the document total');
// missing optional fields: no empty labels
ok(!has($html, 'Due date'), 'no due date → no "Due date" label');
ok(!has($html, 'Ship to'), 'no shipping address → no "Ship to" block');
ok(!has($html, 'VAT No.'), 'no VAT number → no "VAT No." label');
ok(!has($html, 'Payment method'), 'no payment method → no "Payment method" heading');
ok(!has($html, '>SKU<'), 'no SKU on any line → no SKU column');
ok(!has($html, 'Amount paid') && !has($html, 'Balance due'), 'nothing paid → no payment / balance rows');
ok(!has($html, 'Bank information') && !has($html, 'Terms &amp; conditions') && !has($html, 'Delivery note'), 'empty message blocks are left out');
ok(!preg_match('~<th scope="row">[^<]*</th><td></td>~', $html) && !preg_match('~<div><span>[^<]*</span> </div>~', $html), 'no label printed with an empty value');
ok(!has($html, 'Tel</span> </div>'), 'no empty phone line');
ok(has($html, 'Unpaid') && has($html, 'class="ib-st due"'), 'status pill');
ok(has($html, '<svg class="sl-qr"'), 'QR code drawn');

echo "Template options\n";
$s = ib_clean(ib_merge(ib_defaults(), ['page' => ['orientation' => 'landscape'], 'columns' => ['subtotal', 'item', 'sku'], 'qr' => ['show' => false], 'logo' => ['show' => false],
    'info' => ['status' => false], 'title' => ['text' => 'Tax Invoice'], 'bank' => ['show' => true, 'html' => '<p>GCB Bank · 1234</p><script>x</script>'],
    'signature' => ['show' => true, 'name' => 'A. Owusu'], 'messages' => ['terms' => '<p>Pay in 14 days</p>', 'client_note' => '<p>Template note</p>']]));
$doc2 = $doc;
$doc2['items'][0]['sku'] = 'SKU-1';
$doc2['company']['logo'] = 'assets/logo.png';
$doc2['paid'] = 100;
$doc2['ship_to'] = ['name' => 'Kofi', 'lines' => ['Kumasi']];
$doc2['payment_method'] = 'Mobile Money';
$h2 = ib_render($s, $doc2);
ok(has($h2, '@page{size:A4 landscape') && has($h2, 'width:297mm'), 'landscape page');
ok(preg_match('~<th scope="col" class="c-subtotal num">Subtotal</th><th scope="col" class="c-item">Item</th><th scope="col" class="c-sku">SKU</th>~', $h2) === 1, 'columns in the chosen order');
ok(!has($h2, 'class="c-description') && !has($h2, 'class="c-no'), 'unticked columns are hidden');
ok(!has($h2, '<svg') && !has($h2, '<img'), 'QR and logo switched off');
ok(has($h2, '>Tax Invoice</h1>') && !has($h2, 'ib-st '), 'title text; status hidden');
ok(has($h2, 'GCB Bank') && !has($h2, '<script>x'), 'bank information printed and sanitised');
ok(has($h2, 'A. Owusu') && has($h2, 'Authorised signature'), 'signature block');
ok(has($h2, 'Ship to') && has($h2, 'Kumasi') && has($h2, 'Mobile Money'), 'shipping block and payment method when present');
ok(has($h2, 'Amount paid') && has($h2, 'Balance due'), 'payment amount and balance when partly paid');
ok(has($h2, 'Template note'), 'template client note used when the invoice has none');
$doc2['client_note'] = "Thanks <b>Ama</b>\nSee you";
$h3 = ib_render($s, $doc2);
ok(has($h3, 'Thanks &lt;b&gt;Ama&lt;/b&gt;<br />') && !has($h3, 'Template note'), "the invoice's own client note wins and is escaped");
$x = $doc;
$x['bill_to']['name'] = '<script>alert(1)</script>';
$x['items'][0]['name'] = '"><img src=x onerror=alert(2)>';
$hx = ib_render(ib_defaults(), $x);
ok(!has($hx, '<script>alert(1)') && !has($hx, '<img src=x'), 'document values are escaped');

echo "Helpers\n";
ok(ib_money(-1234.5, ['symbol' => '₵', 'decimals' => 2]) === '−₵1,234.50' && ib_money(5, ['symbol' => 'GHS', 'after' => true]) === '5.00 GHS', 'money format');
ok(ib_statusLabel(1) === ['Paid', 'paid'] && ib_statusLabel(19) === ['Paid', 'paid'] && ib_statusLabel(23, '2000-01-01') === ['Overdue', 'overdue'] && ib_statusLabel(23, null) === ['Unpaid', 'due'], 'invoice status labels');
$log = ib_logAppend(ib_logAppend('[]', 'printed', 4, 'Ama', '', '2026-12-02 10:00:00'), 'emailed', 4, 'Ama', 'c@x.io', '2026-12-02 10:05:00');
$l = json_decode($log, true);
ok(count($l) === 2 && $l[1]['event'] === 'emailed' && $l[1]['to'] === 'c@x.io' && !isset($l[0]['to']), 'delivery log entries');
ok(ib_versionAction(null) === 'insert' && ib_versionAction(['status' => 'draft']) === 'update' && ib_versionAction(['status' => 'published']) === 'insert', 'edit a draft in place, a published version never');

echo "Version freeze (in-memory SQLite)\n";
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    echo "  skip pdo_sqlite not installed\n";
} else {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE cdb_ib_template(id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, color TEXT, active INT DEFAULT 1, created_by INT, created_at TEXT, updated_at TEXT);
        CREATE TABLE cdb_ib_template_version(id INTEGER PRIMARY KEY AUTOINCREMENT, template_id INT, version_no INT, settings TEXT, status TEXT DEFAULT 'draft', created_by INT, created_at TEXT, updated_at TEXT, published_by INT, published_at TEXT, UNIQUE(template_id, version_no));
        CREATE TABLE cdb_ib_rendered_invoice(id INTEGER PRIMARY KEY AUTOINCREMENT, order_kind TEXT, order_id INT, invoice_no TEXT, template_id INT, template_version_id INT, customer_id INT, customer_name TEXT, description TEXT, client_note TEXT, doc_json TEXT, delivery_log TEXT, built_by INT, built_at TEXT, deleted INT DEFAULT 0);
        CREATE TABLE cdb_ib_audit(id INTEGER PRIMARY KEY AUTOINCREMENT, entity TEXT, entity_id INT, action TEXT, detail TEXT, user_id INT, created_at TEXT);");
    ib_db($pdo);
    ib_seed(1);
    ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_ib_template_version WHERE status='published'")->fetchColumn() === 3, 'starter templates seeded and published');
    $tid = (int) $pdo->query("SELECT id FROM cdb_ib_template WHERE name='Classic'")->fetchColumn();
    $threw = false;
    try { ib_issue('air', 7, $tid + 99, $doc, '', '', 1); } catch (DomainException $e) { $threw = true; }
    ok($threw, 'cannot build with a missing template');

    $inv1 = ib_issue('air', 7, $tid, $doc, 'Nov shipment', '', 1);
    $v1 = (int) ib_invoice($inv1)['template_version_id'];
    ok($v1 === (int) ib_latestPublished($tid)['id'], 'invoice frozen on the published version (v1)');
    $before = ib_render(ib_settingsOf(ib_version($v1)), ib_invoiceDoc(ib_invoice($inv1), null));
    $v1json = ib_version($v1)['settings'];

    $edit = ib_settingsOf(ib_latestVersion($tid));
    $edit['title']['text'] = 'EDITED TITLE';
    $edit['page']['bg'] = '#ffeecc';
    $d1 = ib_saveDraft($tid, $edit, 2);
    ok($d1 !== $v1 && (int) ib_version($d1)['version_no'] === 2 && ib_version($d1)['status'] === 'draft', 'editing a published template starts draft v2');
    ok(ib_version($v1)['settings'] === $v1json && ib_version($v1)['status'] === 'published', 'published v1 is unchanged');
    $edit['title']['text'] = 'EDITED AGAIN';
    ok(ib_saveDraft($tid, $edit, 2) === $d1 && count(ib_versions($tid)) === 2, 'saving again updates the same draft');
    ok((int) ib_invoice($inv1)['template_version_id'] === $v1, 'the issued invoice still points at v1 while v2 is a draft');
    $p2 = ib_publish($tid, 2);
    ok($p2 === $d1 && ib_version($p2)['status'] === 'published', 'publish v2');
    $after = ib_render(ib_settingsOf(ib_version((int) ib_invoice($inv1)['template_version_id'])), ib_invoiceDoc(ib_invoice($inv1), null));
    ok($after === $before && !has($after, 'EDITED') && has($after, '>INVOICE</h1>'), 'the issued invoice renders exactly as before the edit');
    $inv2 = ib_issue('air', 8, $tid, $doc, '', '', 1);
    ok((int) ib_invoice($inv2)['template_version_id'] === $p2 && has(ib_render(ib_settingsOf(ib_version($p2)), $doc), 'EDITED AGAIN'), 'a new invoice uses v2');
    $pdo->exec("UPDATE cdb_ib_template_version SET status='published' WHERE id=" . (int) ib_saveDraft($tid, $edit, 2));
    $n = ib_q("UPDATE cdb_ib_template_version SET settings='{}' WHERE id=? AND status='draft'", [$v1])->rowCount();
    ok($n === 0 && ib_version($v1)['settings'] === $v1json, 'the draft-only update never touches a published version');

    ib_logDelivery($inv1, 'printed', 1, 'Ama');
    ib_logDelivery($inv1, 'emailed', 1, 'Ama', 'a@b.co');
    $lg = json_decode(ib_invoice($inv1)['delivery_log'], true);
    ok(count($lg) === 2 && $lg[1]['to'] === 'a@b.co', 'print and e-mail recorded in the delivery log');

    $threw = false;
    try { ib_deleteTemplate($tid, 1); } catch (DomainException $e) { $threw = true; }
    ok($threw && ib_template($tid) !== null, 'a used template cannot be deleted');
    $cl = ib_clone($tid, 1);
    ok(ib_latestVersion($cl)['status'] === 'draft' && ib_settingsOf(ib_latestVersion($cl))['title']['text'] === 'EDITED AGAIN', 'clone copies the newest settings as a draft');
    ib_deleteTemplate($cl, 1);
    ok(ib_template($cl) === null && !ib_versions($cl), 'an unused template is deleted with its versions');
}

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
