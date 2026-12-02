<?php
/**
 * Invoice Builder: versioned invoice templates and invoices built from them.
 *
 * A template (cdb_ib_template) has numbered versions (cdb_ib_template_version) holding its
 * settings as JSON. A version is a draft until published; a published version never changes
 * again: editing a template whose newest version is published starts a new draft version.
 * An invoice built from a shipment (cdb_ib_rendered_invoice) keeps the id of the published
 * version it was built with, so later template edits never change an issued invoice's look.
 * The money on the invoice is the shipment's own (cdb_add_order / cdb_customers_packages),
 * read through the receipt data (views/sl/data/labels.php sl_receiptData), never recalculated.
 *
 * The rendering part (ib_defaults … ib_render) is pure PHP with no database, unit tested in
 * tests/invoice_builder_test.php. Controller: invoice_builder.php. View: views/sl/pages/InvoiceBuilder.php.
 */

if (!function_exists('h')) {
    function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// ===========================================================================
// Settings (pure)
// ===========================================================================

/** Item table columns: key => [label, numeric]. */
function ib_columns(): array
{
    return [
        'no' => ['#', false], 'sku' => ['SKU', false], 'item' => ['Item', false], 'description' => ['Description', false],
        'qty' => ['Qty', true], 'unit' => ['Unit', false], 'unit_price' => ['Unit price', true], 'tax_rate' => ['Tax rate', true],
        'tax_amount' => ['Tax', true], 'subtotal' => ['Subtotal', true],
    ];
}

/** Font choices: key => [label, CSS stack]. System fonts only (nothing is loaded from outside). */
function ib_fonts(): array
{
    return [
        'system' => ['Sans (system)', "system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif"],
        'helvetica' => ['Helvetica / Arial', "'Helvetica Neue',Helvetica,Arial,sans-serif"],
        'serif' => ['Serif (Georgia)', "Georgia,'Times New Roman',Times,serif"],
        'mono' => ['Monospace', "ui-monospace,'SF Mono',Menlo,Consolas,monospace"],
        'rounded' => ['Humanist (Trebuchet)', "'Trebuchet MS','Segoe UI',Verdana,sans-serif"],
    ];
}

function ib_defaults(): array
{
    return [
        'page' => ['bg' => '#ffffff', 'text' => '#111827', 'accent' => '#1f2937', 'orientation' => 'portrait', 'font' => 'system'],
        'rows' => ['thead_bg' => '#1f2937', 'thead_fg' => '#ffffff', 'striped' => true, 'odd' => '#ffffff', 'even' => '#f3f4f6'],
        'logo' => ['show' => true, 'width' => 140, 'align' => 'left'],
        'qr' => ['show' => true],
        'title' => ['text' => 'INVOICE', 'color' => '#111827', 'size' => 28, 'font' => 'system'],
        'info' => ['number' => true, 'date' => true, 'due_date' => true, 'amount' => true, 'status' => true],
        'sender' => ['phone' => true, 'email' => true, 'website' => true, 'address' => true, 'vat' => true, 'sales_person' => false],
        'receiver' => ['billing' => true, 'shipping' => true, 'billing_label' => 'Bill to', 'shipping_label' => 'Ship to'],
        'columns' => ['no', 'item', 'description', 'qty', 'unit', 'unit_price', 'tax_rate', 'tax_amount', 'subtotal'],
        'totals' => ['subtotal' => 'Subtotal', 'taxes' => 'Tax', 'discount' => 'Discount', 'grand_total' => 'Grand total', 'payment_amount' => 'Amount paid', 'balance' => 'Balance due'],
        'payment' => ['method' => true],
        'bank' => ['show' => false, 'html' => ''],
        'signature' => ['show' => false, 'label' => 'Authorised signature', 'name' => ''],
        'messages' => ['delivery_note' => '', 'client_note' => '', 'terms' => ''],
    ];
}

/** The three starter templates seeded on install: [name, swatch colour, settings overrides]. */
function ib_starters(): array
{
    return [
        ['Classic', '#1f2937', [
            'messages' => ['terms' => '<p>Payment is due within 14 days of the invoice date. Goods remain at the warehouse until the invoice is settled.</p>',
                'client_note' => '<p>Thank you for shipping with us.</p>'],
            'signature' => ['show' => true],
        ]],
        ['Modern Green', '#15803d', [
            'page' => ['accent' => '#15803d', 'font' => 'helvetica'],
            'rows' => ['thead_bg' => '#15803d', 'thead_fg' => '#ffffff', 'even' => '#ecfdf5'],
            'title' => ['text' => 'Tax Invoice', 'color' => '#15803d', 'size' => 32, 'font' => 'helvetica'],
            'logo' => ['align' => 'right', 'width' => 160],
            'messages' => ['client_note' => '<p>Thank you for your business! Questions about this invoice? Reply to the e-mail it came with.</p>'],
        ]],
        ['Minimal', '#6b7280', [
            'page' => ['accent' => '#111827', 'font' => 'serif'],
            'rows' => ['thead_bg' => '#ffffff', 'thead_fg' => '#111827', 'striped' => false],
            'title' => ['text' => 'Invoice', 'color' => '#111827', 'size' => 24, 'font' => 'serif'],
            'qr' => ['show' => false],
            'logo' => ['width' => 100],
            'columns' => ['item', 'description', 'qty', 'unit_price', 'subtotal'],
        ]],
    ];
}

function ib_merge(array $base, array $over): array
{
    foreach ($over as $k => $v) {
        $base[$k] = is_array($v) && isset($base[$k]) && is_array($base[$k]) && array_keys($v) !== range(0, count($v) - 1) ? ib_merge($base[$k], $v) : $v;
    }
    return $base;
}

function ib_color($v, string $default): string
{
    $v = trim((string) $v);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $default;
}

function ib_text($v, int $max, string $default = ''): string
{
    if (!is_scalar($v)) return $default;
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v) ?? '');
    return mb_substr($v, 0, $max);
}

/**
 * Validated settings. $in is stored JSON (missing keys take the defaults) or the editor form
 * ($form = true: an unticked checkbox is absent from the post and means "off").
 */
function ib_clean($in, bool $form = false): array
{
    $in = is_array($in) ? $in : [];
    $d = ib_defaults();
    $g = function (string $sec, string $key) use ($in) {
        return is_array($in[$sec] ?? null) && array_key_exists($key, $in[$sec]) ? $in[$sec][$key] : null;
    };
    $bool = function (string $sec, string $key) use ($g, $d, $form) {
        $v = $g($sec, $key);
        if ($v === null) return $form ? false : (bool) $d[$sec][$key];
        return in_array($v, [true, 1, '1', 'on', 'true', 'yes'], true);
    };
    $fonts = ib_fonts();
    $s = $d;
    $s['page']['bg'] = ib_color($g('page', 'bg'), $d['page']['bg']);
    $s['page']['text'] = ib_color($g('page', 'text'), $d['page']['text']);
    $s['page']['accent'] = ib_color($g('page', 'accent'), $d['page']['accent']);
    $s['page']['orientation'] = $g('page', 'orientation') === 'landscape' ? 'landscape' : 'portrait';
    $s['page']['font'] = isset($fonts[(string) $g('page', 'font')]) ? (string) $g('page', 'font') : $d['page']['font'];
    foreach (['thead_bg', 'thead_fg', 'odd', 'even'] as $k) $s['rows'][$k] = ib_color($g('rows', $k), $d['rows'][$k]);
    $s['rows']['striped'] = $bool('rows', 'striped');
    $s['logo']['show'] = $bool('logo', 'show');
    $s['logo']['width'] = max(40, min(320, (int) ($g('logo', 'width') ?? $d['logo']['width'])));
    $s['logo']['align'] = in_array($g('logo', 'align'), ['left', 'center', 'right'], true) ? $g('logo', 'align') : $d['logo']['align'];
    $s['qr']['show'] = $bool('qr', 'show');
    $s['title']['text'] = ib_text($g('title', 'text') ?? $d['title']['text'], 60);
    $s['title']['color'] = ib_color($g('title', 'color'), $d['title']['color']);
    $s['title']['size'] = max(12, min(56, (int) ($g('title', 'size') ?? $d['title']['size'])));
    $s['title']['font'] = isset($fonts[(string) $g('title', 'font')]) ? (string) $g('title', 'font') : $s['page']['font'];
    foreach (array_keys($d['info']) as $k) $s['info'][$k] = $bool('info', $k);
    foreach (array_keys($d['sender']) as $k) $s['sender'][$k] = $bool('sender', $k);
    $s['receiver']['billing'] = $bool('receiver', 'billing');
    $s['receiver']['shipping'] = $bool('receiver', 'shipping');
    foreach (['billing_label', 'shipping_label'] as $k) $s['receiver'][$k] = ib_text($g('receiver', $k) ?? '', 40) ?: $d['receiver'][$k];
    $cols = [];
    $all = ib_columns();
    $inCols = $in['columns'] ?? ($form ? [] : $d['columns']);
    foreach ((array) $inCols as $c) {
        if (is_string($c) && isset($all[$c]) && !in_array($c, $cols, true)) $cols[] = $c;
    }
    $s['columns'] = $cols ?: ['item', 'subtotal'];
    foreach (array_keys($d['totals']) as $k) $s['totals'][$k] = ib_text($g('totals', $k) ?? '', 40) ?: $d['totals'][$k];
    $s['payment']['method'] = $bool('payment', 'method');
    $s['bank']['show'] = $bool('bank', 'show');
    $s['bank']['html'] = ib_cleanHtml((string) ($g('bank', 'html') ?? ''));
    $s['signature']['show'] = $bool('signature', 'show');
    $s['signature']['label'] = ib_text($g('signature', 'label') ?? '', 60) ?: $d['signature']['label'];
    $s['signature']['name'] = ib_text($g('signature', 'name') ?? '', 80);
    foreach (array_keys($d['messages']) as $k) $s['messages'][$k] = ib_cleanHtml((string) ($g('messages', $k) ?? ''));
    return $s;
}

/** Keep simple formatting only (same allowlist approach as helpers/notice_board.php nb_clean). */
function ib_cleanHtml(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    if (mb_strlen($html) > 20000) $html = mb_substr($html, 0, 20000);
    $allowed = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'ol', 'ul', 'li', 'a', 'h4', 'h5', 'div', 'span', 'blockquote', 'small'];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="ibroot">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $walk = function (DOMNode $n) use (&$walk, $allowed) {
        for ($c = $n->firstChild; $c; $c = $next) {
            $next = $c->nextSibling;
            if ($c instanceof DOMElement) {
                $tag = strtolower($c->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'form', 'input', 'textarea', 'select', 'button', 'img', 'link', 'meta'], true)) { $n->removeChild($c); continue; }
                $walk($c);
                if (!in_array($tag, $allowed, true)) {
                    while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
                    $n->removeChild($c);
                    continue;
                }
                $href = $tag === 'a' ? trim($c->getAttribute('href')) : '';
                foreach (iterator_to_array($c->attributes) as $at) $c->removeAttribute($at->name);
                if ($tag === 'a' && preg_match('~^(https?://|mailto:)~i', $href)) {
                    $c->setAttribute('href', $href);
                    $c->setAttribute('rel', 'noopener');
                }
            } elseif ($c instanceof DOMComment || $c instanceof DOMProcessingInstruction) {
                $n->removeChild($c);
            }
        }
    };
    $root = $doc->getElementById('ibroot');
    if (!$root) return h(strip_tags($html));
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    $out = trim($out);
    return trim(strip_tags($out)) === '' ? '' : $out;
}

/** HTML → plain text (for the AI prompt and CSV). */
function ib_plain(string $html): string
{
    $t = preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h4|h5)>~i'], ["\n", "\n"], $html);
    return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags((string) $t), ENT_QUOTES, 'UTF-8')));
}

// ===========================================================================
// Rendering (pure)
// ===========================================================================

/** Money with the document's currency format: ['symbol','decimals','dec','thou','after']. */
function ib_money($n, array $cur): string
{
    $n = (float) $n;
    $txt = number_format(abs($n), (int) ($cur['decimals'] ?? 2), (string) ($cur['dec'] ?? '.'), (string) ($cur['thou'] ?? ','));
    $sym = (string) ($cur['symbol'] ?? '$');
    $txt = !empty($cur['after']) ? $txt . ' ' . $sym : $sym . $txt;
    return ($n < 0 ? '−' : '') . $txt;
}

function ib_qty($n): string
{
    $s = rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    return $s === '' ? '0' : $s;
}

function ib_blank($v): bool
{
    return $v === null || (is_string($v) && trim($v) === '') || (is_array($v) && !array_filter($v, fn($x) => !ib_blank($x)));
}

/** Cell text for one column of an item; '' when the item has no value there. */
function ib_cell(string $col, array $it, int $i, array $cur): string
{
    switch ($col) {
        case 'no': return (string) ($i + 1);
        case 'qty': return ib_blank($it['qty'] ?? null) ? '' : ib_qty($it['qty']);
        case 'unit_price': case 'tax_amount': case 'subtotal':
            return ib_blank($it[$col] ?? null) ? '' : ib_money($it[$col], $cur);
        case 'tax_rate': return ib_blank($it['tax_rate'] ?? null) ? '' : ib_qty($it['tax_rate']) . '%';
        default: return trim((string) ($it[$col === 'item' ? 'name' : $col] ?? ''));
    }
}

/** Columns that are switched on AND have a value in at least one row (no empty columns on paper). */
function ib_visibleColumns(array $s, array $items, array $cur): array
{
    $out = [];
    foreach ($s['columns'] as $c) {
        if ($c === 'no') { $out[] = $c; continue; }
        foreach ($items as $i => $it) {
            if (ib_cell($c, $it, $i, $cur) !== '') { $out[] = $c; break; }
        }
    }
    return $out;
}

function ib_css(array $s): string
{
    $f = ib_fonts();
    $p = $s['page'];
    $r = $s['rows'];
    $land = $p['orientation'] === 'landscape';
    $w = $land ? '297mm' : '210mm';
    $hgt = $land ? '210mm' : '297mm';
    $even = $r['striped'] ? $r['even'] : $r['odd'];
    return '@page{size:A4 ' . $p['orientation'] . ';margin:12mm}'
        . '*{box-sizing:border-box}html,body{margin:0;padding:0}body{background:#e5e7eb;color:' . $p['text'] . ';font:13px/1.45 ' . $f[$p['font']][1] . ';-webkit-print-color-adjust:exact;print-color-adjust:exact}'
        . '.ib-sheet{width:' . $w . ';min-height:' . $hgt . ';margin:16px auto;padding:14mm 12mm;background:' . $p['bg'] . ';box-shadow:0 2px 14px rgba(0,0,0,.12)}'
        . '.ib-embed body,.ib-embed{background:' . $p['bg'] . '}.ib-embed .ib-sheet{margin:0 auto;box-shadow:none}'
        . '.ib-head{display:flex;gap:20px;justify-content:space-between;align-items:flex-start;margin-bottom:18px}'
        . '.ib-head.logo-right{flex-direction:row-reverse}.ib-head.logo-center{flex-direction:column;align-items:center;text-align:center}.ib-head.logo-center .ib-info{text-align:center}.ib-head.logo-center .ib-info table{margin:0 auto}'
        . '.ib-logo img{display:block;height:auto;max-width:100%}.ib-co{margin-top:8px;font-size:12px;line-height:1.5}.ib-co b{font-size:14px}.ib-co div{overflow-wrap:anywhere}'
        . '.ib-info{text-align:right}.ib-head.logo-right .ib-info{text-align:left}.ib-title{margin:0 0 8px;font-weight:700;letter-spacing:.02em;line-height:1.1;color:' . $s['title']['color'] . ';font-size:' . (int) $s['title']['size'] . 'px;font-family:' . $f[$s['title']['font']][1] . '}'
        . '.ib-info table{border-collapse:collapse;margin-left:auto}.ib-head.logo-right .ib-info table{margin-left:0}.ib-info th{font-weight:500;opacity:.7;text-align:left;padding:2px 12px 2px 0;white-space:nowrap}.ib-info td{text-align:right;padding:2px 0;font-weight:600}'
        . '.ib-st{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;background:#e5e7eb;color:#374151}.ib-st.paid{background:#dcfce7;color:#166534}.ib-st.due{background:#fef3c7;color:#92400e}.ib-st.overdue{background:#fee2e2;color:#991b1b}'
        . '.ib-parties{display:flex;gap:16px;margin:0 0 16px}.ib-party{flex:1 1 0;border-top:2px solid ' . $p['accent'] . ';padding-top:8px;min-width:0;overflow-wrap:anywhere}.ib-party h3,.ib-block h3{margin:0 0 4px;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:' . $p['accent'] . '}'
        . '.ib-desc{margin:0 0 12px;white-space:pre-line;overflow-wrap:anywhere}'
        . '.ib-items{width:100%;border-collapse:collapse;table-layout:auto;margin:0 0 14px}.ib-items thead{display:table-header-group}.ib-items tfoot{display:table-footer-group}'
        . '.ib-items th{background:' . $r['thead_bg'] . ';color:' . $r['thead_fg'] . ';text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:7px 8px;border-bottom:2px solid ' . $p['accent'] . '}'
        . '.ib-items td{padding:7px 8px;vertical-align:top;border-bottom:1px solid rgba(0,0,0,.08);overflow-wrap:break-word}'
        . '.ib-items tbody tr:nth-child(odd) td{background:' . $r['odd'] . '}.ib-items tbody tr:nth-child(even) td{background:' . $even . '}'
        . '.ib-items tr{break-inside:avoid;page-break-inside:avoid}.ib-items .num{text-align:right;white-space:nowrap}.ib-items .c-description{white-space:pre-line;width:42%;overflow-wrap:anywhere;word-break:break-word}.ib-items td.c-item{min-width:120px;hyphens:auto}.ib-items .c-no{width:28px;white-space:nowrap;opacity:.7}'
        . '.ib-foot{display:flex;gap:24px;justify-content:space-between;align-items:flex-start;break-inside:avoid;page-break-inside:avoid}.ib-foot .ib-left{flex:1 1 auto;min-width:0}'
        . '.ib-totals{border-collapse:collapse;min-width:260px;break-inside:avoid;page-break-inside:avoid}.ib-totals th{text-align:left;font-weight:500;padding:4px 16px 4px 0}.ib-totals td{text-align:right;padding:4px 0;white-space:nowrap}'
        . '.ib-totals .grand th,.ib-totals .grand td{font-size:16px;font-weight:700;border-top:2px solid ' . $p['accent'] . ';padding-top:8px;color:' . $p['accent'] . '}'
        . '.ib-block{margin:0 0 12px;overflow-wrap:anywhere;break-inside:avoid;page-break-inside:avoid}.ib-block p{margin:0 0 6px}.ib-block.terms{break-inside:auto;page-break-inside:auto}.ib-block h3{break-after:avoid;page-break-after:avoid}'
        . '.ib-end{display:flex;justify-content:space-between;align-items:flex-end;gap:24px;margin-top:22px;break-inside:avoid;page-break-inside:avoid}'
        . '.ib-sign{min-width:220px}.ib-sign .line{border-bottom:1px solid currentColor;height:44px;margin-bottom:6px}.ib-sign small{display:block;opacity:.75}'
        . '.ib-qr svg{display:block}.ib-qr small{display:block;font-size:10px;opacity:.7;text-align:center;margin-top:2px}'
        . '.ib-toolbar{position:sticky;top:0;z-index:5;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;padding:10px;background:#111827}.ib-toolbar a,.ib-toolbar button{font:600 13px system-ui,sans-serif;padding:8px 14px;border-radius:8px;border:0;background:#fff;color:#111827;text-decoration:none;cursor:pointer}.ib-toolbar .hint{color:#d1d5db;font:12px system-ui,sans-serif;align-self:center}'
        . '@media print{body{background:' . $p['bg'] . '}.ib-sheet{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}.ib-toolbar{display:none!important}a{color:inherit;text-decoration:none}}'
        . '@media screen and (max-width:820px){.ib-sheet{width:auto;min-height:0;margin:0;padding:16px}.ib-head,.ib-parties,.ib-foot,.ib-end{flex-direction:column}.ib-info,.ib-info td{text-align:left}.ib-info table{margin-left:0}}';
}

/**
 * The invoice as a full HTML document.
 * $doc: number, date, due_date, status [label, tone], amount, currency, company {name, logo, phone, email, website,
 *       address, vat, sales_person}, bill_to {name, lines[], phone, email}, ship_to (same or null), description,
 *       items [{sku, name, description, qty, unit, unit_price, tax_rate, tax_amount, subtotal}], subtotal,
 *       taxes [{label, amount}], discount, total, paid, payment_method, client_note (plain text), qr_text.
 * $opt: title (document <title>), toolbar (trusted HTML above the sheet), embed (bool), head (trusted extra HTML for <head>).
 */
function ib_render(array $s, array $doc, array $opt = []): string
{
    $s = ib_clean($s);
    $cur = (array) ($doc['currency'] ?? []);
    $row = fn(string $label, string $val) => $val === '' ? '' : '<tr><th scope="row">' . h($label) . '</th><td>' . $val . '</td></tr>';
    $line = fn($v, string $prefix = '') => ib_blank($v) ? '' : '<div>' . ($prefix !== '' ? '<span>' . h($prefix) . '</span> ' : '') . h($v) . '</div>';

    // header: logo + company, title + invoice info
    $co = (array) ($doc['company'] ?? []);
    $logo = $s['logo']['show'] && !ib_blank($co['logo'] ?? '') ? '<div class="ib-logo"><img src="' . h($co['logo']) . '" alt="' . h($co['name'] ?? 'Logo') . '" style="width:' . (int) $s['logo']['width'] . 'px"></div>' : '';
    $coHtml = ib_blank($co['name'] ?? '') ? '' : '<div><b>' . h($co['name']) . '</b></div>';
    if ($s['sender']['address']) $coHtml .= $line($co['address'] ?? '');
    if ($s['sender']['phone']) $coHtml .= $line($co['phone'] ?? '', 'Tel');
    if ($s['sender']['email']) $coHtml .= $line($co['email'] ?? '');
    if ($s['sender']['website']) $coHtml .= $line($co['website'] ?? '');
    if ($s['sender']['vat']) $coHtml .= $line($co['vat'] ?? '', 'VAT No.');
    if ($s['sender']['sales_person']) $coHtml .= $line($co['sales_person'] ?? '', 'Sales person');
    $st = (array) ($doc['status'] ?? []);
    $tone = in_array($st[1] ?? '', ['paid', 'due', 'overdue'], true) ? $st[1] : 'plain';
    $info = '';
    if ($s['info']['number']) $info .= $row('Invoice #', ib_blank($doc['number'] ?? '') ? '' : h($doc['number']));
    if ($s['info']['date']) $info .= $row('Date', ib_blank($doc['date'] ?? '') ? '' : h($doc['date']));
    if ($s['info']['due_date']) $info .= $row('Due date', ib_blank($doc['due_date'] ?? '') ? '' : h($doc['due_date']));
    if ($s['info']['amount']) $info .= $row('Amount', ib_blank($doc['amount'] ?? null) ? '' : h(ib_money($doc['amount'], $cur)));
    if ($s['info']['status']) $info .= $row('Status', ib_blank($st[0] ?? '') ? '' : '<span class="ib-st ' . $tone . '">' . h($st[0]) . '</span>');
    $head = '<header class="ib-head logo-' . h($s['logo']['align']) . '"><div class="ib-from">' . $logo . ($coHtml !== '' ? '<div class="ib-co">' . $coHtml . '</div>' : '') . '</div>'
        . '<div class="ib-info">' . ($s['title']['text'] !== '' ? '<h1 class="ib-title">' . h($s['title']['text']) . '</h1>' : '') . ($info !== '' ? '<table>' . $info . '</table>' : '') . '</div></header>';

    // parties
    $party = function (string $label, $p) use ($line) {
        $p = (array) $p;
        $body = (ib_blank($p['name'] ?? '') ? '' : '<div><b>' . h($p['name']) . '</b></div>');
        foreach ((array) ($p['lines'] ?? []) as $l) $body .= $line($l);
        $body .= $line($p['phone'] ?? '', 'Tel') . $line($p['email'] ?? '');
        return $body === '' ? '' : '<div class="ib-party"><h3>' . h($label) . '</h3>' . $body . '</div>';
    };
    $parties = ($s['receiver']['billing'] ? $party($s['receiver']['billing_label'], $doc['bill_to'] ?? []) : '')
        . ($s['receiver']['shipping'] ? $party($s['receiver']['shipping_label'], $doc['ship_to'] ?? []) : '');
    $parties = $parties !== '' ? '<section class="ib-parties">' . $parties . '</section>' : '';
    $desc = ib_blank($doc['description'] ?? '') ? '' : '<p class="ib-desc">' . h($doc['description']) . '</p>';

    // items
    $items = array_values((array) ($doc['items'] ?? []));
    $cols = ib_visibleColumns($s, $items, $cur);
    $defs = ib_columns();
    $th = '';
    foreach ($cols as $c) $th .= '<th scope="col" class="c-' . $c . ($defs[$c][1] ? ' num' : '') . '">' . h($defs[$c][0]) . '</th>';
    $tb = '';
    foreach ($items as $i => $it) {
        $tb .= '<tr>';
        foreach ($cols as $c) {
            $v = ib_cell($c, (array) $it, $i, $cur);
            $tb .= '<td class="c-' . $c . ($defs[$c][1] ? ' num' : '') . '">' . ($c === 'item' ? '<b>' . h($v) . '</b>' : h($v)) . '</td>';
        }
        $tb .= '</tr>';
    }
    $table = $items ? '<table class="ib-items"><thead><tr>' . $th . '</tr></thead><tbody>' . $tb . '</tbody></table>' : '';

    // totals
    $t = $s['totals'];
    $tot = '';
    if (!ib_blank($doc['subtotal'] ?? null)) $tot .= $row($t['subtotal'], h(ib_money($doc['subtotal'], $cur)));
    foreach ((array) ($doc['taxes'] ?? []) as $tx) {
        if (!ib_blank($tx['amount'] ?? null) && (float) $tx['amount'] != 0) $tot .= $row(ib_blank($tx['label'] ?? '') ? $t['taxes'] : (string) $tx['label'], h(ib_money($tx['amount'], $cur)));
    }
    if ((float) ($doc['discount'] ?? 0) > 0) $tot .= $row($t['discount'], h(ib_money(-abs((float) $doc['discount']), $cur)));
    if (!ib_blank($doc['total'] ?? null)) $tot .= '<tr class="grand"><th scope="row">' . h($t['grand_total']) . '</th><td>' . h(ib_money($doc['total'], $cur)) . '</td></tr>';
    $paid = (float) ($doc['paid'] ?? 0);
    if ($paid > 0) {
        $tot .= $row($t['payment_amount'], h(ib_money($paid, $cur)));
        $bal = round((float) ($doc['total'] ?? 0) - $paid, 2);
        if ($bal > 0) $tot .= $row($t['balance'], h(ib_money($bal, $cur)));
    }
    $left = '';
    if ($s['payment']['method'] && !ib_blank($doc['payment_method'] ?? '')) $left .= '<div class="ib-block"><h3>Payment method</h3><div>' . h($doc['payment_method']) . '</div></div>';
    $bank = $s['bank']['show'] ? ib_cleanHtml($s['bank']['html']) : '';
    if ($bank !== '') $left .= '<div class="ib-block"><h3>Bank information</h3>' . $bank . '</div>';
    $dn = ib_cleanHtml($s['messages']['delivery_note']);
    if ($dn !== '') $left .= '<div class="ib-block"><h3>Delivery note</h3>' . $dn . '</div>';
    $foot = ($left !== '' || $tot !== '') ? '<section class="ib-foot"><div class="ib-left">' . $left . '</div>' . ($tot !== '' ? '<table class="ib-totals">' . $tot . '</table>' : '') . '</section>' : '';

    // notes
    $notes = '';
    $cn = trim((string) ($doc['client_note'] ?? ''));
    $cnHtml = $cn !== '' ? '<p>' . nl2br(h($cn)) . '</p>' : ib_cleanHtml($s['messages']['client_note']);
    if ($cnHtml !== '') $notes .= '<div class="ib-block"><h3>Note</h3>' . $cnHtml . '</div>';
    $terms = ib_cleanHtml($s['messages']['terms']);
    if ($terms !== '') $notes .= '<div class="ib-block terms"><h3>Terms &amp; conditions</h3>' . $terms . '</div>';

    // signature + QR
    $sign = $s['signature']['show'] ? '<div class="ib-sign"><div class="line"></div><b>' . h($s['signature']['label']) . '</b>' . ($s['signature']['name'] !== '' ? '<small>' . h($s['signature']['name']) . '</small>' : '') . '</div>' : '';
    $qr = '';
    if ($s['qr']['show'] && !ib_blank($doc['qr_text'] ?? '')) {
        if (!function_exists('sl_qrSvg') && defined('CDP_ROOT') && is_file(CDP_ROOT . '/helpers/sl_qr.php')) require_once CDP_ROOT . '/helpers/sl_qr.php';
        if (!function_exists('sl_qrSvg') && is_file(__DIR__ . '/sl_qr.php')) require_once __DIR__ . '/sl_qr.php';
        $svg = function_exists('sl_qrSvg') ? sl_qrSvg((string) $doc['qr_text'], 96, 'Track this shipment') : '';
        if ($svg !== '') $qr = '<div class="ib-qr">' . $svg . '<small>Scan to track</small></div>';
    }
    $end = ($sign !== '' || $qr !== '') ? '<section class="ib-end">' . ($sign ?: '<span></span>') . $qr . '</section>' : '';

    $title = (string) ($opt['title'] ?? ('Invoice ' . ($doc['number'] ?? '')));
    return '<!doctype html><html lang="en"' . (!empty($opt['embed']) ? ' class="ib-embed"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . h($title) . '</title><style>' . ib_css($s) . '</style>' . ($opt['head'] ?? '') . '</head><body>'
        . ($opt['toolbar'] ?? '') . '<main class="ib-sheet">' . $head . $parties . $desc . $table . $foot . $notes . $end . '</main></body></html>';
}

/** Sample document for previews: a long description, several tax lines and missing optional fields. */
function ib_sampleDoc(array $company = []): array
{
    $items = [
        ['name' => 'Air freight', 'description' => 'Shoes ×2, phone case ×4', 'qty' => 12.5, 'unit' => 'kg', 'unit_price' => 9.5, 'tax_rate' => 15, 'tax_amount' => 17.81, 'subtotal' => 118.75],
        ['name' => 'Consolidated sea cargo — mixed household goods', 'description' => str_repeat('Kitchen appliances, bedding, framed pictures and a disassembled wardrobe packed in reinforced cartons with foam corners; fragile items are wrapped twice and labelled THIS SIDE UP. ', 4) . 'Customs paperwork is attached to carton 3.', 'qty' => 3, 'unit' => 'cbm', 'unit_price' => 145, 'tax_rate' => 15, 'tax_amount' => 65.25, 'subtotal' => 435],
        ['name' => 'Insurance', 'description' => '2% of declared value', 'qty' => 1, 'unit' => '', 'unit_price' => 24, 'subtotal' => 24],
        ['name' => 'Customs clearance', 'description' => '', 'qty' => 1, 'unit_price' => 60, 'tax_rate' => 2.5, 'tax_amount' => 1.5, 'subtotal' => 60],
    ];
    for ($i = 1; $i <= 22; $i++) {
        $items[] = ['name' => 'Parcel handling #' . $i, 'description' => 'Warehouse receiving, weighing and labelling of parcel ' . $i, 'qty' => 1, 'unit' => 'pc', 'unit_price' => 3.5, 'subtotal' => 3.5];
    }
    $sub = array_sum(array_column($items, 'subtotal'));
    $taxes = [['label' => 'VAT (15%)', 'amount' => 83.06], ['label' => 'NHIL (2.5%)', 'amount' => 15.24], ['label' => 'GETFund levy (2.5%)', 'amount' => 15.24], ['label' => 'COVID-19 levy (1%)', 'amount' => 6.10]];
    $total = round($sub + array_sum(array_column($taxes, 'amount')) - 20, 2);
    return [
        'number' => 'SAS-000123', 'date' => date('M j, Y'), 'due_date' => '', 'status' => ['Unpaid', 'due'], 'amount' => $total,
        'currency' => ['symbol' => '$', 'decimals' => 2, 'dec' => '.', 'thou' => ',', 'after' => false],
        'company' => $company + ['name' => 'Swift Lane Logistics', 'logo' => '', 'phone' => '+233 30 000 0000', 'email' => 'billing@example.com', 'website' => '', 'address' => '12 Harbour Road, Accra, Ghana', 'vat' => '', 'sales_person' => ''],
        'bill_to' => ['name' => 'Ama Mensah', 'lines' => ['Locker SL-0042', 'East Legon, Accra'], 'phone' => '+233 24 000 0000', 'email' => ''],
        'ship_to' => null,
        'description' => '',
        'items' => $items, 'subtotal' => $sub, 'taxes' => $taxes, 'discount' => 20, 'total' => $total, 'paid' => 0,
        'payment_method' => '', 'client_note' => '', 'qr_text' => 'https://example.com/track.php?order_track=SAS-000123',
    ];
}

/** Versioning rule: edit the newest version when it is a draft, otherwise start a new draft. */
function ib_versionAction(?array $latest): string
{
    return $latest && ($latest['status'] ?? '') === 'draft' ? 'update' : 'insert';
}

/** Append one event to a delivery log (JSON list). */
function ib_logAppend(?string $json, string $event, int $uid, string $name, string $extra = '', ?string $at = null): string
{
    $log = json_decode((string) $json, true);
    $log = is_array($log) ? $log : [];
    $log[] = array_filter(['event' => $event, 'at' => $at ?? date('Y-m-d H:i:s'), 'by' => $uid, 'by_name' => $name, 'to' => $extra], fn($v) => $v !== '' && $v !== null);
    return json_encode(array_slice($log, -500), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Payment state of a shipment: [label, tone]. 1/19 = paid, 23/2 = unpaid, 3 = payment being verified. */
function ib_statusLabel($statusInvoice, $dueDate = null, ?int $now = null): array
{
    $s = (int) $statusInvoice;
    if (in_array($s, [1, 19], true)) return ['Paid', 'paid'];
    $overdue = $dueDate && $dueDate !== '0000-00-00' && strtotime((string) $dueDate) && strtotime((string) $dueDate) < strtotime(date('Y-m-d', $now ?? time()));
    if (in_array($s, [2, 23], true)) return $overdue ? ['Overdue', 'overdue'] : ['Unpaid', 'due'];
    if ($s === 3) return ['Verifying payment', 'due'];
    if ($s === 21) return ['Cancelled', 'plain'];
    return ['Not billed', 'plain'];
}

// ===========================================================================
// Storage
// ===========================================================================

/** The database (installs the tables and starter templates on first use). Tests pass their own PDO. */
function ib_db(?PDO $use = null): PDO
{
    static $db = null;
    if ($use) return $db = $use;
    if ($db) return $db;
    $db = (new Conexion())->dbh;
    try {
        $db->query('SELECT 1 FROM cdb_ib_audit LIMIT 1');
    } catch (Throwable $e) {
        $db->exec(file_get_contents(CDP_ROOT . '/migrations/2026_12_02_invoice_builder.sql'));
        try { ib_seed((int) ($_SESSION['userid'] ?? 0)); } catch (Throwable $e2) { error_log('Invoice Builder seed failed: ' . $e2->getMessage()); }
    }
    return $db;
}

function ib_q(string $sql, array $a = []): PDOStatement
{
    $q = ib_db()->prepare($sql);
    $q->execute($a);
    return $q;
}

function ib_now(): string
{
    return date('Y-m-d H:i:s');
}

function ib_audit(string $entity, int $id, string $action, array $detail, int $uid): void
{
    ib_q('INSERT INTO cdb_ib_audit(entity,entity_id,action,detail,user_id,created_at) VALUES(?,?,?,?,?,?)',
        [$entity, $id, $action, $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null, $uid, ib_now()]);
}

/** Starter templates, only when there are none yet. */
function ib_seed(int $uid): void
{
    if ((int) ib_q('SELECT COUNT(*) FROM cdb_ib_template')->fetchColumn() > 0) return;
    foreach (ib_starters() as [$name, $color, $over]) {
        $tid = ib_createTemplate($name, $color, ib_clean(ib_merge(ib_defaults(), $over)), $uid);
        ib_publish($tid, $uid);
    }
}

function ib_template(int $id): ?array
{
    $t = ib_q('SELECT * FROM cdb_ib_template WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    return $t ?: null;
}

function ib_version(int $id): ?array
{
    $v = ib_q('SELECT * FROM cdb_ib_template_version WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    return $v ?: null;
}

function ib_versions(int $tid): array
{
    return ib_q('SELECT * FROM cdb_ib_template_version WHERE template_id=? ORDER BY version_no DESC', [$tid])->fetchAll(PDO::FETCH_ASSOC);
}

function ib_latestVersion(int $tid): ?array
{
    $v = ib_q('SELECT * FROM cdb_ib_template_version WHERE template_id=? ORDER BY version_no DESC LIMIT 1', [$tid])->fetch(PDO::FETCH_ASSOC);
    return $v ?: null;
}

function ib_latestPublished(int $tid): ?array
{
    $v = ib_q("SELECT * FROM cdb_ib_template_version WHERE template_id=? AND status='published' ORDER BY version_no DESC LIMIT 1", [$tid])->fetch(PDO::FETCH_ASSOC);
    return $v ?: null;
}

function ib_settingsOf(?array $v): array
{
    return ib_clean($v ? json_decode((string) $v['settings'], true) : []);
}

/** New template with a first draft version; returns its id. */
function ib_createTemplate(string $name, string $color, array $settings, int $uid): int
{
    $name = ib_text($name, 120);
    if ($name === '') throw new DomainException('Give the template a name.');
    $now = ib_now();
    ib_q('INSERT INTO cdb_ib_template(name,color,active,created_by,created_at,updated_at) VALUES(?,?,1,?,?,?)', [$name, ib_color($color, '#1f2937'), $uid, $now, $now]);
    $tid = (int) ib_db()->lastInsertId();
    ib_q("INSERT INTO cdb_ib_template_version(template_id,version_no,settings,status,created_by,created_at,updated_at) VALUES(?,1,?,'draft',?,?,?)",
        [$tid, json_encode(ib_clean($settings), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $uid, $now, $now]);
    ib_audit('template', $tid, 'created', ['name' => $name], $uid);
    return $tid;
}

/** Save settings as the template's draft (a new version when the newest is published); returns the version id. */
function ib_saveDraft(int $tid, array $settings, int $uid): int
{
    $json = json_encode(ib_clean($settings), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $latest = ib_latestVersion($tid);
    $now = ib_now();
    if (ib_versionAction($latest) === 'update') {
        // status='draft' in the WHERE: a version published meanwhile is never overwritten
        $n = ib_q("UPDATE cdb_ib_template_version SET settings=?, updated_at=? WHERE id=? AND status='draft'", [$json, $now, (int) $latest['id']])->rowCount();
        if ($n > 0 || ib_version((int) $latest['id'])['settings'] === $json) {
            ib_audit('version', (int) $latest['id'], 'draft_saved', ['template_id' => $tid], $uid);
            return (int) $latest['id'];
        }
        $latest = ib_latestVersion($tid);
    }
    $no = $latest ? (int) $latest['version_no'] + 1 : 1;
    ib_q("INSERT INTO cdb_ib_template_version(template_id,version_no,settings,status,created_by,created_at,updated_at) VALUES(?,?,?,'draft',?,?,?)", [$tid, $no, $json, $uid, $now, $now]);
    $vid = (int) ib_db()->lastInsertId();
    ib_q('UPDATE cdb_ib_template SET updated_at=? WHERE id=?', [$now, $tid]);
    ib_audit('version', $vid, 'draft_created', ['template_id' => $tid, 'version_no' => $no], $uid);
    return $vid;
}

/** Publish the newest draft; returns the published version id (the current one when nothing is in draft). */
function ib_publish(int $tid, int $uid): int
{
    $latest = ib_latestVersion($tid);
    if (!$latest) throw new DomainException('This template has no version to publish.');
    if ($latest['status'] === 'published') return (int) $latest['id'];
    $now = ib_now();
    ib_q("UPDATE cdb_ib_template_version SET status='published', published_by=?, published_at=?, updated_at=? WHERE id=? AND status='draft'", [$uid, $now, $now, (int) $latest['id']]);
    ib_q('UPDATE cdb_ib_template SET updated_at=? WHERE id=?', [$now, $tid]);
    ib_audit('version', (int) $latest['id'], 'published', ['template_id' => $tid, 'version_no' => (int) $latest['version_no']], $uid);
    return (int) $latest['id'];
}

function ib_updateTemplateMeta(int $tid, string $name, string $color, bool $active, int $uid): void
{
    $name = ib_text($name, 120);
    if ($name === '') throw new DomainException('Give the template a name.');
    ib_q('UPDATE cdb_ib_template SET name=?, color=?, active=?, updated_at=? WHERE id=?', [$name, ib_color($color, '#1f2937'), $active ? 1 : 0, ib_now(), $tid]);
}

function ib_setActive(int $tid, bool $on, int $uid): void
{
    ib_q('UPDATE cdb_ib_template SET active=?, updated_at=? WHERE id=?', [$on ? 1 : 0, ib_now(), $tid]);
    ib_audit('template', $tid, $on ? 'activated' : 'deactivated', [], $uid);
}

/** Copy of a template's newest settings as a new template (draft); returns the new id. */
function ib_clone(int $tid, int $uid): int
{
    $t = ib_template($tid);
    if (!$t) throw new DomainException('Template not found.');
    $new = ib_createTemplate(mb_substr($t['name'] . ' (copy)', 0, 120), (string) $t['color'], ib_settingsOf(ib_latestVersion($tid)), $uid);
    ib_audit('template', $new, 'cloned', ['from' => $tid], $uid);
    return $new;
}

/** Number of invoices built with any version of this template. */
function ib_usage(int $tid): int
{
    return (int) ib_q('SELECT COUNT(*) FROM cdb_ib_rendered_invoice WHERE template_id=?', [$tid])->fetchColumn();
}

function ib_deleteTemplate(int $tid, int $uid): void
{
    if (ib_usage($tid) > 0) throw new DomainException('This template was used for invoices, so it cannot be deleted. Switch it off instead.');
    $t = ib_template($tid);
    ib_q('DELETE FROM cdb_ib_template_version WHERE template_id=?', [$tid]);
    ib_q('DELETE FROM cdb_ib_template WHERE id=?', [$tid]);
    ib_audit('template', $tid, 'deleted', ['name' => $t['name'] ?? ''], $uid);
}

/** Record an invoice built from a shipment with the template's newest published version (frozen). */
function ib_issue(string $kind, int $orderId, int $tid, array $doc, string $description, string $note, int $uid): int
{
    $t = ib_template($tid);
    if (!$t || !(int) $t['active']) throw new DomainException('Choose an active template.');
    $v = ib_latestPublished($tid);
    if (!$v) throw new DomainException('This template has no published version yet. Publish it first.');
    $now = ib_now();
    ib_q('INSERT INTO cdb_ib_rendered_invoice(order_kind,order_id,invoice_no,template_id,template_version_id,customer_id,customer_name,description,client_note,doc_json,delivery_log,built_by,built_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)', [$kind === 'sea' ? 'sea' : 'air', $orderId, ib_text($doc['number'] ?? '', 120), $tid, (int) $v['id'], (int) ($doc['customer_id'] ?? 0),
        ib_text($doc['bill_to']['name'] ?? '', 190), ib_text($description, 500), ib_text($note, 4000), json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '[]', $uid, $now]);
    $id = (int) ib_db()->lastInsertId();
    ib_audit('invoice', $id, 'built', ['order' => $kind . ':' . $orderId, 'version_id' => (int) $v['id']], $uid);
    return $id;
}

function ib_invoice(int $id): ?array
{
    $r = ib_q('SELECT * FROM cdb_ib_rendered_invoice WHERE id=? AND deleted=0', [$id])->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

/** Record a print / download / e-mail in the invoice's delivery log. */
function ib_logDelivery(int $id, string $event, int $uid, string $name, string $extra = ''): void
{
    $db = ib_db();
    $db->beginTransaction();
    try {
        $cur = ib_q('SELECT delivery_log FROM cdb_ib_rendered_invoice WHERE id=?', [$id])->fetchColumn();
        ib_q('UPDATE cdb_ib_rendered_invoice SET delivery_log=? WHERE id=?', [ib_logAppend($cur === false ? null : (string) $cur, $event, $uid, $name, $extra), $id]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    ib_audit('invoice', $id, $event, $extra !== '' ? ['to' => $extra] : [], $uid);
}

/** Final document for an issued invoice: the live shipment ($live) or, when it cannot be read, the snapshot taken at build time. */
function ib_invoiceDoc(array $inv, ?array $live): array
{
    $doc = $live ?: (json_decode((string) $inv['doc_json'], true) ?: []);
    $doc['description'] = (string) $inv['description'];
    $doc['client_note'] = (string) $inv['client_note'];
    return $doc;
}

// ===========================================================================
// App glue (needs the application: $user, $core, sl_* data helpers)
// ===========================================================================

function ib_canManage(): bool
{
    global $user;
    return sl_userIs('admin') || (is_object($user) && $user->cdp_hasPermission('manage_finance_switch'));
}

function ib_canBuild(): bool
{
    global $user;
    return sl_userIs('admin') || (is_object($user) && $user->cdp_hasPermission('view_financial_overview'));
}

function ib_userName(int $id): string
{
    static $c = [];
    if (!isset($c[$id])) {
        $u = $id > 0 ? sl_row('SELECT fname, lname FROM cdb_users WHERE id = :id', [':id' => $id]) : null;
        $c[$id] = $u ? trim($u->fname . ' ' . $u->lname) : '';
    }
    return $c[$id];
}

/** Currency format of the installation (as sl_money, without the display-currency switch). */
function ib_currency(): array
{
    global $core;
    return ['symbol' => (string) ($core->for_symbol ?? ($core->currency ?? '$')), 'decimals' => isset($core->for_decimal) ? (int) $core->for_decimal : 2,
        'dec' => (string) ($core->dec_point ?? '.') ?: '.', 'thou' => (string) ($core->thousands_sep ?? ','), 'after' => ($core->cformat ?? '1') == '2'];
}

function ib_company(string $salesPerson = ''): array
{
    global $core;
    $logo = !empty($core->logo) ? 'assets/' . ltrim((string) $core->logo, '/') : 'assets/swiftlane/brand/swift-logo.png';
    return [
        'name' => (string) ($core->site_name ?? ''), 'logo' => $logo, 'phone' => (string) ($core->c_phone ?? ''), 'email' => (string) ($core->site_email ?? ''),
        'website' => preg_replace('#^https?://#', '', rtrim((string) ($core->site_url ?? ''), '/')),
        'address' => trim(implode(', ', array_filter([(string) ($core->c_address ?? ''), (string) ($core->c_city ?? ''), (string) ($core->c_country ?? '')])), ', '),
        'vat' => (string) ($core->c_nit ?? ''), 'sales_person' => $salesPerson,
    ];
}

/**
 * Invoice document for a shipment (air = cdb_add_order, sea = cdb_customers_packages), from the receipt data
 * (sl_receiptData: customer, contents, payment, scope check) and the shipment's stored money columns.
 * Nothing is recalculated: the grand total is the shipment's total_order.
 */
function ib_orderDoc(string $kind, int $id, string $salesPerson = ''): ?array
{
    global $core;
    require_once CDP_ROOT . '/views/sl/data/labels.php';
    $kind = $kind === 'sea' ? 'sea' : 'air';
    $r = sl_receiptData($id, $kind);
    if (!$r) return null;
    $o = sl_row('SELECT * FROM ' . ($kind === 'sea' ? 'cdb_customers_packages' : 'cdb_add_order') . ' WHERE order_id = :id', [':id' => $id]);
    if (!$o) return null;
    $sender = sl_row('SELECT id, fname, lname, email, phone, locker FROM cdb_users WHERE id = :id', [':id' => (int) $o->sender_id]);
    $wUnit = trim((string) ($core->weight_p ?? 'kg')) ?: 'kg';
    $contents = implode("\n", array_map(fn($i) => '• ' . $i['d'] . ' ×' . ib_qty($i['q']), $r['items']));
    $items = [];
    $w = (float) $o->total_weight;
    $rate = (float) $o->value_weight;
    $items[] = ['sku' => $r['track'], 'name' => 'Freight · ' . $r['mode'] . ($r['svc'] !== '' ? ' · ' . $r['svc'] : ''),
        'description' => $contents !== '' ? "Contents:\n" . $contents : '', 'qty' => $w > 0 ? $w : null, 'unit' => $w > 0 ? $wUnit : '',
        'unit_price' => $w > 0 && $rate > 0 ? $rate : null, 'tax_rate' => (float) $o->total_tax > 0 && (float) $o->tax_value > 0 ? (float) $o->tax_value : null,
        'tax_amount' => (float) $o->total_tax > 0 ? (float) $o->total_tax : null, 'subtotal' => (float) $o->sub_total];
    foreach ([['total_tax_insurance', 'Insurance', 'tax_insurance_value'], ['total_tax_custom_tariffis', 'Customs tariff', 'tax_custom_tariffis_value'], ['total_declared_value', 'Declared value fee', ''], ['total_fixed_value', 'Handling', ''], ['total_reexp', 'Re-expedition', '']] as [$col, $label, $pct]) {
        if (isset($o->$col) && (float) $o->$col != 0) {
            $items[] = ['name' => $label, 'description' => $pct !== '' && (float) ($o->$pct ?? 0) > 0 ? ib_qty($o->$pct) . '%' : '', 'qty' => 1, 'unit_price' => (float) $o->$col, 'subtotal' => (float) $o->$col];
        }
    }
    $taxes = (float) $o->total_tax > 0 ? [['label' => 'Tax' . ((float) $o->tax_value > 0 ? ' (' . ib_qty($o->tax_value) . '%)' : ''), 'amount' => (float) $o->total_tax]] : [];
    $total = (float) $o->total_order;
    $paid = sl_shipPaid($o->status_invoice) ? $total : 0.0;
    if (!$paid && $kind === 'air') {
        $paid = min($total, (float) sl_scalar('SELECT COALESCE(SUM(total),0) FROM cdb_charges_order WHERE order_id = :id', [':id' => $id], 0));
    }
    $method = $r['pay']['method'] ?? '';
    if ($method === '' || $method === '—') {
        $m = sl_row('SELECT label FROM cdb_payment_methods WHERE id = :id', [':id' => (int) $o->order_payment_method]);
        $method = $m ? (string) $m->label : '';
    }
    $bill = ['name' => trim(($sender->fname ?? '') . ' ' . ($sender->lname ?? '')), 'lines' => array_values(array_filter([!empty($sender->locker) ? 'Locker ' . $sender->locker : '', $kind === 'sea' ? trim($r['addr'] . ($r['to'] !== '—' ? ', ' . $r['to'] : ''), ', ') : ''])),
        'phone' => (string) ($sender->phone ?? ''), 'email' => (string) ($sender->email ?? '')];
    $ship = null;
    if ($kind === 'air') {
        $ship = ['name' => ucwords(mb_strtolower($r['name'])), 'lines' => array_values(array_filter([$r['addr'], $r['to'] !== '—' ? $r['to'] : ''])), 'phone' => '', 'email' => ''];
        $addr = sl_row('SELECT sender_address, sender_city, sender_country FROM cdb_address_shipments WHERE order_track = :t', [':t' => $r['track']]);
        if ($addr) $bill['lines'][] = trim($addr->sender_address . ', ' . $addr->sender_city . ', ' . $addr->sender_country, ', ');
    }
    $due = !empty($o->due_date) && $o->due_date !== '0000-00-00' ? $o->due_date : null;
    return [
        'kind' => $kind, 'order_id' => $id, 'customer_id' => (int) ($sender->id ?? 0),
        'number' => $r['track'], 'date' => sl_date($o->order_date ?: $o->order_datetime, 'M j, Y'), 'due_date' => $due ? sl_date($due, 'M j, Y') : '',
        'status' => ib_statusLabel($o->status_invoice, $due), 'amount' => $total, 'currency' => ib_currency(), 'company' => ib_company($salesPerson),
        'bill_to' => $bill, 'ship_to' => $ship, 'description' => '', 'items' => $items, 'subtotal' => array_sum(array_column($items, 'subtotal')),
        'taxes' => $taxes, 'discount' => (float) ($o->total_tax_discount ?? 0), 'total' => $total, 'paid' => $paid, 'payment_method' => $method,
        'client_note' => '', 'qr_text' => $r['url'],
    ];
}

/** Shipments matching a tracking number or customer name / locker / e-mail (both kinds, in the user's scope). */
function ib_searchOrders(string $q): array
{
    require_once CDP_ROOT . '/views/sl/data/ops_common.php';
    $q = trim($q);
    if (mb_strlen($q) < 2) return [];
    $like = '%' . $q . '%';
    $out = [];
    foreach (['air' => 'cdb_add_order', 'sea' => 'cdb_customers_packages'] as $kind => $tbl) {
        $del = $kind === 'air' ? ' AND a.is_deleted = 0' : '';
        $rows = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.order_date, a.total_order, a.status_invoice, a.due_date, u.fname, u.lname, u.locker
            FROM $tbl a LEFT JOIN cdb_users u ON u.id = a.sender_id
            WHERE (CONCAT(a.order_prefix, a.order_no) LIKE :q1 OR CONCAT(u.fname, ' ', u.lname) LIKE :q2 OR u.locker LIKE :q3 OR u.email LIKE :q4)$del " . sl_opsScope('a') . '
            ORDER BY a.order_id DESC LIMIT 25', [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like]);
        foreach ($rows as $r) {
            $out[] = ['kind' => $kind, 'id' => (int) $r->order_id, 'track' => $r->order_prefix . $r->order_no, 'date' => sl_date($r->order_date, 'M j, Y'),
                'customer' => trim($r->fname . ' ' . $r->lname) . ($r->locker ? ' · ' . $r->locker : ''), 'total' => sl_money($r->total_order),
                'status' => ib_statusLabel($r->status_invoice, $r->due_date ?? null)];
        }
    }
    return $out;
}

/** Signed link to an invoice's print view for someone without a login (e-mailed to the customer). */
function ib_token(int $invoiceId, int $days = 30): string
{
    require_once CDP_ROOT . '/helpers/ops_db.php';
    return cdp_opsSign('invoice_builder', $invoiceId, $days);
}

function ib_verifyToken(string $t): int
{
    require_once CDP_ROOT . '/helpers/ops_db.php';
    return (int) cdp_opsVerify('invoice_builder', $t);
}

function ib_siteUrl(): string
{
    global $core;
    $u = rtrim((string) ($core->site_url ?? ''), '/');
    if ($u === '' && defined('SITE_URL')) $u = rtrim(SITE_URL, '/');
    return $u === '' ? '' : $u . '/';
}
