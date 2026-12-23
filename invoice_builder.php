<?php
/**
 * Invoice Builder: versioned invoice templates (list, editor with live preview, HTML preview) and
 * invoices built from shipments with a template's published version (list, view, print / PDF, e-mail).
 *
 *   ?view=templates                 templates list (+ &export=csv)            manage
 *   ?view=template&id=N             editor (id 0 = new)                       manage
 *   ?view=preview&id=N&version=V    sample document with a version            manage or build
 *   ?view=render  (POST)            live preview of unsaved settings          manage
 *   ?view=build                     build an invoice from a shipment          build
 *   ?view=built[&id=N]              built invoices / one invoice              build
 *   ?view=print&id=N[&do=print|pdf] the invoice to print                      build, or a signed link (&t=)
 *
 * manage = admin or manage_finance_switch; build = admin or view_financial_overview.
 * Logic: helpers/invoice_builder.php. View: views/sl/pages/InvoiceBuilder.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/invoice_builder.php';

$view = preg_replace('/[^a-z]/', '', (string) ($_GET['view'] ?? ''));

/** Output a standalone invoice page; logs a print / download when ?do= asks for one. */
function ib_outputPrint(array $inv, array $doc, bool $embed, string $tokenQs, int $uid, string $who): void
{
    $do = in_array($_GET['do'] ?? '', ['print', 'pdf'], true) ? $_GET['do'] : '';
    if ($do !== '' && !$embed) {
        ib_logDelivery((int) $inv['id'], $do === 'pdf' ? 'downloaded' : 'printed', $uid, $who);
    }
    $v = ib_version((int) $inv['template_version_id']);
    $base = 'invoice_builder.php?view=print&id=' . (int) $inv['id'] . $tokenQs;
    $toolbar = $embed ? '' : '<nav class="ib-toolbar" aria-label="Invoice actions"><a href="' . h($base . '&do=print') . '">🖨 Print</a><a href="' . h($base . '&do=pdf') . '">⬇ Download PDF</a>'
        . ($tokenQs === '' ? '<a href="invoice_builder.php?view=built&amp;id=' . (int) $inv['id'] . '">← Back</a>' : '')
        . ($do === 'pdf' ? '<span class="hint">In the print window choose “Save as PDF”.</span>' : '') . '</nav>'
        . ($do !== '' ? '<script>window.addEventListener("load",function(){try{history.replaceState(null,"",' . json_encode($base, JSON_HEX_TAG | JSON_HEX_AMP) . ')}catch(e){}setTimeout(function(){window.print()},250)});</script>' : '');
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    echo ib_render(ib_settingsOf($v), $doc, ['title' => 'Invoice ' . ($doc['number'] ?? ''), 'toolbar' => $toolbar, 'embed' => $embed]);
    exit;
}

// ---- signed link (e-mailed to the customer): no login, read-only snapshot ----------------------
if ($view === 'print' && isset($_GET['t'])) {
    $iid = ib_verifyToken((string) $_GET['t']);
    $inv = $iid > 0 && $iid === (int) ($_GET['id'] ?? 0) ? ib_invoice($iid) : null;
    if (!$inv) { header('Location: error403.php'); exit; }
    ib_outputPrint($inv, ib_invoiceDoc($inv, null), false, '&t=' . rawurlencode((string) $_GET['t']), 0, 'Customer (e-mailed link)');
}

sl_gate();
require_once 'views/sl/data/ops_common.php';
$uid = (int) $_SESSION['userid'];
$me = ib_userName($uid) ?: 'Staff';
$manage = ib_canManage();
$build = ib_canBuild();
if (!$manage && !$build) { header('Location: error403.php'); exit; }
if ($view === '') $view = $manage ? 'templates' : 'built';
$need = ['templates' => $manage, 'template' => $manage, 'render' => $manage, 'preview' => $manage || $build, 'build' => $build, 'built' => $build, 'print' => $build];
if (!isset($need[$view])) $view = $manage ? 'templates' : 'built';
if (!$need[$view]) { header('Location: error403.php'); exit; }

/** The shipment row behind an invoice, or null; 403 when it exists but is outside the user's scope. */
function ib_guardOrder(array $inv): void
{
    $o = sl_row('SELECT * FROM ' . ($inv['order_kind'] === 'sea' ? 'cdb_customers_packages' : 'cdb_add_order') . ' WHERE order_id = :id', [':id' => (int) $inv['order_id']]);
    if ($o && !sl_opsInScope($o)) { header('Location: error403.php'); exit; }
}

/** Live document of an issued invoice (refreshes the stored snapshot), the snapshot when the shipment is gone. */
function ib_liveDoc(array $inv): array
{
    ib_guardOrder($inv);
    $live = ib_orderDoc((string) $inv['order_kind'], (int) $inv['order_id'], ib_userName((int) $inv['built_by']));
    if ($live) ib_q('UPDATE cdb_ib_rendered_invoice SET doc_json=? WHERE id=?', [json_encode($live, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int) $inv['id']]);
    return ib_invoiceDoc($inv, $live);
}

$error = '';
$flash = ['saved' => 'Draft saved.', 'published' => 'Published. New invoices use this version; invoices already issued keep theirs.', 'cloned' => 'Template copied as a new draft.',
    'deleted' => 'Template deleted.', 'built' => 'Invoice built.', 'emailed' => 'E-mail queued. It goes out with the next message run.'][$_GET['done'] ?? ''] ?? '';

// ---- live preview of unsaved settings (editor iframe) ------------------------------------------
if ($view === 'render') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !cdp_csrf_validate_request()) { http_response_code(400); echo 'Reload the editor and try again.'; exit; }
    header('Cache-Control: private, no-store');
    echo ib_render(ib_clean($_POST['s'] ?? [], true), ib_sampleDoc(ib_company($me)), ['title' => 'Preview', 'embed' => true]);
    exit;
}

// ---- writes -------------------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $op = (string) ($_POST['op'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $manageOps = ['toggle', 'clone', 'delete', 'save', 'publish'];
    if (in_array($op, $manageOps, true) ? !$manage : !$build) { header('Location: error403.php'); exit; }
    if (!cdp_csrf_validate_request()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        try {
            if ($op === 'toggle') {
                ib_setActive($id, !empty($_POST['on']), $uid);
                header('Location: invoice_builder.php?view=templates'); exit;
            } elseif ($op === 'clone') {
                $new = ib_clone($id, $uid);
                header('Location: invoice_builder.php?view=template&id=' . $new . '&done=cloned'); exit;
            } elseif ($op === 'delete') {
                ib_deleteTemplate($id, $uid);
                header('Location: invoice_builder.php?view=templates&done=deleted'); exit;
            } elseif ($op === 'save' || $op === 'publish') {
                $settings = ib_clean($_POST['s'] ?? [], true);
                if ($id > 0) {
                    if (!ib_template($id)) throw new DomainException('Template not found.');
                    ib_updateTemplateMeta($id, (string) ($_POST['name'] ?? ''), (string) ($_POST['color'] ?? ''), !empty($_POST['active']), $uid);
                    ib_saveDraft($id, $settings, $uid);
                } else {
                    $id = ib_createTemplate((string) ($_POST['name'] ?? ''), (string) ($_POST['color'] ?? ''), $settings, $uid);
                    if (empty($_POST['active'])) ib_setActive($id, false, $uid);
                }
                if ($op === 'publish') ib_publish($id, $uid);
                header('Location: invoice_builder.php?view=template&id=' . $id . '&done=' . ($op === 'publish' ? 'published' : 'saved')); exit;
            } elseif ($op === 'build') {
                [$kind, $oid] = array_pad(explode(':', (string) ($_POST['order'] ?? '')), 2, 0);
                $kind = $kind === 'sea' ? 'sea' : 'air';
                $oid = (int) $oid;
                if ($oid <= 0) throw new DomainException('Choose a shipment.');
                $doc = ib_orderDoc($kind, $oid, $me);
                if (!$doc) throw new DomainException('That shipment was not found or is outside your branch.');
                $iid = ib_issue($kind, $oid, (int) ($_POST['template_id'] ?? 0), $doc, (string) ($_POST['description'] ?? ''), (string) ($_POST['client_note'] ?? ''), $uid);
                header('Location: invoice_builder.php?view=built&id=' . $iid . '&done=built'); exit;
            } elseif ($op === 'email') {
                $inv = ib_invoice($id);
                if (!$inv) throw new DomainException('Invoice not found.');
                ib_guardOrder($inv);
                $to = trim((string) ($_POST['to'] ?? ''));
                if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid e-mail address.');
                $doc = ib_invoiceDoc($inv, null);
                $link = ib_siteUrl() . 'invoice_builder.php?view=print&id=' . (int) $inv['id'] . '&t=' . rawurlencode(ib_token((int) $inv['id']));
                require_once 'helpers/comms.php';
                $co = (string) ($core->site_name ?? 'us');
                $amount = isset($doc['total']) ? ib_money($doc['total'], (array) ($doc['currency'] ?? [])) : '';
                $name = (string) ($doc['bill_to']['name'] ?? '');
                $res = cdp_commQueueRaw($to, 'email', [], ['event' => 'invoice_builder', 'kind' => 'transactional', 'name' => $name,
                    'subject' => 'Invoice ' . $inv['invoice_no'] . ' from ' . $co,
                    'body' => 'Hello' . ($name !== '' ? ' ' . $name : '') . ",\n\nYour invoice " . $inv['invoice_no'] . ($amount !== '' ? ' for ' . $amount : '') . " is ready.\n\nView, print or save it as PDF here:\n" . $link . "\n\nThe link works for 30 days.\n\nThank you,\n" . $co]);
                if (empty($res['queued'])) throw new DomainException('The e-mail was not queued: ' . (implode('; ', (array) ($res['skipped'] ?? [])) ?: 'messaging is not set up') . '.');
                ib_logDelivery((int) $inv['id'], 'emailed', $uid, $me, $to);
                header('Location: invoice_builder.php?view=built&id=' . (int) $inv['id'] . '&done=emailed'); exit;
            }
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Invoice Builder ' . $op . ' failed: ' . $e->getMessage());
            $error = 'That did not work. Please try again.';
        }
    }
}

$d = ['view' => $view, 'manage' => $manage, 'build' => $build, 'error' => $error, 'flash' => $flash, 'post' => $error !== '' ? $_POST : []];

// ---- standalone pages: preview and print --------------------------------------------------------
if ($view === 'preview') {
    $t = ib_template((int) ($_GET['id'] ?? 0));
    if (!$t) { header('Location: invoice_builder.php'); exit; }
    $vn = (int) ($_GET['version'] ?? 0);
    $v = $vn > 0 ? ib_q('SELECT * FROM cdb_ib_template_version WHERE template_id=? AND version_no=?', [(int) $t['id'], $vn])->fetch(PDO::FETCH_ASSOC) : ib_latestVersion((int) $t['id']);
    if (!$v) { header('Location: invoice_builder.php'); exit; }
    $bar = '<nav class="ib-toolbar"><span class="hint">Preview · ' . h($t['name']) . ' v' . (int) $v['version_no'] . ' (' . h($v['status']) . ') · sample data</span><button type="button" onclick="window.print()">🖨 Print test</button>'
        . '<a href="invoice_builder.php?view=' . ($manage ? 'template&amp;id=' . (int) $t['id'] : 'build') . '">← Back</a></nav>';
    header('Cache-Control: private, no-store');
    echo ib_render(ib_settingsOf($v), ib_sampleDoc(ib_company($me)), ['title' => $t['name'] . ' · preview', 'toolbar' => $bar]);
    exit;
}
if ($view === 'print') {
    $inv = ib_invoice((int) ($_GET['id'] ?? 0));
    if (!$inv) { header('Location: invoice_builder.php?view=built'); exit; }
    if (is_file('helpers/activity_log.php') && !empty($_GET['do'])) {
        require_once 'helpers/activity_log.php';
        if (function_exists('cdp_activityLogDocument')) cdp_activityLogDocument();
    }
    ib_outputPrint($inv, ib_liveDoc($inv), !empty($_GET['embed']), '', $uid, $me);
}

// ---- templates ------------------------------------------------------------------------------------
if ($view === 'templates') {
    $rows = ib_q('SELECT t.*, (SELECT COUNT(*) FROM cdb_ib_rendered_invoice i WHERE i.template_id=t.id) used,
        (SELECT MAX(version_no) FROM cdb_ib_template_version v WHERE v.template_id=t.id) ver,
        (SELECT MAX(version_no) FROM cdb_ib_template_version v WHERE v.template_id=t.id AND v.status=\'published\') pub
        FROM cdb_ib_template t ORDER BY t.id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) $r['author'] = ib_userName((int) $r['created_by']) ?: 'System';
    unset($r);
    if (($_GET['export'] ?? '') === 'csv') {
        require_once 'helpers/protected_area.php';
        if (($area = sl_protectedAreaOf('InvoiceBuilder')) !== '') sl_protectedGuard($area, 'Invoice Builder');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="invoice-templates-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Name', 'Colour', 'Created by', 'Created at', 'Active', 'Latest version', 'Published version', 'Invoices built']);
        foreach ($rows as $r) {
            $cells = [$r['id'], $r['name'], $r['color'], $r['author'], $r['created_at'], $r['active'] ? 'Yes' : 'No', $r['ver'], $r['pub'] ?: '—', $r['used']];
            fputcsv($out, array_map(fn($c) => preg_match('/^[=+\-@\t\r]/', (string) $c) ? "'" . $c : $c, $cells));
        }
        exit;
    }
    $d['rows'] = $rows;
} elseif ($view === 'template') {
    $id = (int) ($_GET['id'] ?? 0);
    $t = $id > 0 ? ib_template($id) : null;
    if ($id > 0 && !$t) { header('Location: invoice_builder.php?view=templates'); exit; }
    $latest = $t ? ib_latestVersion($id) : null;
    $d['t'] = $t ?: ['id' => 0, 'name' => '', 'color' => '#1f2937', 'active' => 1];
    $d['latest'] = $latest;
    $d['versions'] = $t ? ib_versions($id) : [];
    foreach ($d['versions'] as &$v) $v['publisher'] = $v['published_by'] ? ib_userName((int) $v['published_by']) : '';
    unset($v);
    $d['used'] = $t ? ib_usage($id) : 0;
    $d['s'] = $error !== '' ? ib_clean($_POST['s'] ?? [], true) : ib_settingsOf($latest);
    if ($error !== '') $d['t'] = array_merge($d['t'], ['name' => (string) ($_POST['name'] ?? ''), 'color' => (string) ($_POST['color'] ?? ''), 'active' => !empty($_POST['active'])]);
    $d['fonts'] = ib_fonts();
    $d['cols'] = ib_columns();
} elseif ($view === 'build') {
    $d['templates'] = ib_q("SELECT t.id, t.name, t.color, MAX(v.version_no) pub FROM cdb_ib_template t JOIN cdb_ib_template_version v ON v.template_id=t.id AND v.status='published' WHERE t.active=1 GROUP BY t.id, t.name, t.color ORDER BY t.name")->fetchAll(PDO::FETCH_ASSOC);
    $d['q'] = trim((string) ($_GET['q'] ?? ''));
    $d['results'] = $d['q'] !== '' ? ib_searchOrders($d['q']) : [];
    $d['pick'] = ['kind' => ($_GET['kind'] ?? '') === 'sea' ? 'sea' : 'air', 'id' => (int) ($_GET['order'] ?? 0)];
    $d['ai'] = false;
    if (is_file('helpers/ai_assistant.php')) {
        require_once 'helpers/ai_assistant.php';
        $d['ai'] = function_exists('cdp_aiConfigured') && cdp_aiConfigured() && (!function_exists('cdp_aiCanUse') || cdp_aiCanUse($user));
    }
} elseif ($view === 'built') {
    $iid = (int) ($_GET['id'] ?? 0);
    if ($iid > 0) {
        $inv = ib_invoice($iid);
        if (!$inv) { header('Location: invoice_builder.php?view=built'); exit; }
        ib_guardOrder($inv);
        $v = ib_version((int) $inv['template_version_id']);
        $t = ib_template((int) $inv['template_id']);
        $doc = json_decode((string) $inv['doc_json'], true) ?: [];
        $d['inv'] = $inv;
        $d['tplName'] = $t['name'] ?? 'Deleted template';
        $d['verNo'] = (int) ($v['version_no'] ?? 0);
        $d['newer'] = $t ? (int) (ib_latestPublished((int) $t['id'])['version_no'] ?? 0) : 0;
        $d['email'] = (string) ($doc['bill_to']['email'] ?? '');
        $d['log'] = array_reverse(json_decode((string) $inv['delivery_log'], true) ?: []);
        $d['builder'] = ib_userName((int) $inv['built_by']);
    } else {
        $q = trim((string) ($_GET['q'] ?? ''));
        $scope = "AND ((i.order_kind='air'" . sl_opsScope('a') . ") OR (i.order_kind='sea'" . sl_opsScope('p') . '))';
        $args = [];
        $where = 'i.deleted=0';
        if ($q !== '') { $where .= ' AND (i.invoice_no LIKE ? OR i.customer_name LIKE ?)'; $args = ["%$q%", "%$q%"]; }
        $rows = ib_q("SELECT i.id, i.order_kind, i.order_id, i.invoice_no, i.customer_name, i.built_at, i.built_by, i.delivery_log, t.name tpl, v.version_no,
                COALESCE(a.status_invoice, p.status_invoice) st, a.due_date due
            FROM cdb_ib_rendered_invoice i
            LEFT JOIN cdb_ib_template t ON t.id=i.template_id LEFT JOIN cdb_ib_template_version v ON v.id=i.template_version_id
            LEFT JOIN cdb_add_order a ON i.order_kind='air' AND a.order_id=i.order_id
            LEFT JOIN cdb_customers_packages p ON i.order_kind='sea' AND p.order_id=i.order_id
            WHERE $where " . (sl_opsScope('a') !== '' ? $scope : '') . ' ORDER BY i.id DESC LIMIT 500', $args)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['status'] = $r['st'] === null ? ['Shipment removed', 'plain'] : ib_statusLabel($r['st'], $r['due']);
            $r['sent'] = count(json_decode((string) $r['delivery_log'], true) ?: []);
        }
        unset($r);
        $d['rows'] = $rows;
        $d['q'] = $q;
    }
}

$titles = ['templates' => 'Invoice templates', 'template' => 'Edit invoice template', 'build' => 'Build invoice', 'built' => 'Built invoices'];
sl_render('InvoiceBuilder', ['id' => 'invoicebuilder', 'title' => $titles[$view] ?? 'Invoice Builder', 'board' => 'InvoiceBuilder'], $d);
