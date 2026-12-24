<?php
/**
 * Developer console (Shield): changes made in dev_console.php. Logic and storage: helpers/dev_shield.php.
 *
 * POST (CSRF via require_login), section in brackets:
 *   control_save   fw id status owner_id notes review_on                  [shield_edit]
 *   evidence_add   fw id title (url | file) note                          [shield_edit]
 *   evidence_delete id                                                    [shield_edit]
 *   issue_save     [id] fw ctl type title detail cause action severity owner_id due_on status   [shield_edit]
 *   meta_save      fw k[] v[]                                             [shield_edit]
 *   rate_save      channel rate                                           [billing]
 *   cost_save      [id] name amount currency freq                         [billing]
 *   cost_delete    id                                                     [billing]
 * GET:
 *   file           id      download an evidence file (anyone who may open the console)
 * Manual data (overrides) is saved through ajax/sl/dev_infra_ajax.php (ovr_save / ovr_clear, section "overrides").
 * Every change is written to cdb_activity_log (module developer).
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_login();
require_permission('view_developer');
require_protected('developer');
$core = new Core();
require_once CDP_ROOT . '/views/sl/data/dev_console.php';
require_once CDP_ROOT . '/helpers/dev_shield.php';

if (function_exists('cdp_reqmSkip')) {
    cdp_reqmSkip();
}
if (function_exists('cdp_devRequireSection')) {
    cdp_devRequireSection('overview', true);
}
if (!sl_dvxAllowed($user, 'overview')) {
    sl_json(['success' => false, 'message' => 'The developer console is not available to you'], 403);
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$in = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim((string) $_POST[$k]) : '';

/* ------------------------------------------------------------- download */
if ($method === 'GET') {
    $GLOBALS['cdp_activity_logged'] = true;
    if (($_GET['op'] ?? '') !== 'file' || !sl_shieldEnsure()) {
        sl_json(['success' => false, 'message' => 'Unknown request'], 400);
    }
    $row = sl_row('SELECT file_path, file_name FROM cdb_shield_evidence WHERE id = :i AND deleted_at IS NULL AND file_path IS NOT NULL', [':i' => (int) ($_GET['id'] ?? 0)]);
    $path = $row ? realpath(CDP_ROOT . '/' . $row->file_path) : false;
    if (!$row || !$path || strpos($path, realpath(CDP_ROOT . '/files/shield')) !== 0 || !is_file($path)) {
        sl_json(['success' => false, 'message' => 'File not found'], 404);
    }
    $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $row->file_name) ?: 'evidence';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}
if ($method !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}

$op = $in('op');
$sections = ['control_save' => 'shield_edit', 'evidence_add' => 'shield_edit', 'evidence_delete' => 'shield_edit', 'issue_save' => 'shield_edit', 'meta_save' => 'shield_edit',
    'rate_save' => 'billing', 'cost_save' => 'billing', 'cost_delete' => 'billing'];
if (!isset($sections[$op])) {
    sl_json(['success' => false, 'message' => 'Unknown action'], 400);
}
if (!sl_dvxAllowed($user, $sections[$op])) {
    $what = $sections[$op] === 'billing' ? 'Billing & pricing' : 'Shield: edit compliance';
    sl_json(['success' => false, 'message' => 'View only: ask the console owner for "' . $what . '" on the Developer access page'], 403);
}
$uid = (int) $_SESSION['userid'];
$uname = trim((string) sl_scalar("SELECT CONCAT(fname,' ',lname) FROM cdb_users WHERE id = :u", [':u' => $uid], '')) ?: 'Administrator';
$log = function (string $action, string $label, string $summary, string $type, $eid, string $elabel, string $verb = 'update') {
    $GLOBALS['cdp_activity_logged'] = true;
    cdp_activityLog(['module' => 'developer', 'action' => 'developer.' . $action, 'action_label' => $label, 'label' => $label, 'verb' => $verb, 'outcome' => 'success',
        'summary' => mb_substr($summary, 0, 250), 'entity_type' => $type, 'entity_id' => $eid, 'entity_label' => mb_substr($elabel, 0, 120)]);
};
$fail = fn(string $m, array $errors = []) => sl_json(['success' => false, 'message' => $m, 'errors' => $errors], 422);
$plain = function (string $v, int $max, string $field) use ($fail): string {
    if (strpbrk($v, '<>') !== false) {
        $fail('Plain text only: leave out < and >', [$field => 'Plain text only']);
    }
    return mb_substr($v, 0, $max);
};
$date = function (string $v, string $field) use ($fail): ?string {
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) {
        $fail('Use a date (YYYY-MM-DD)', [$field => 'Invalid date']);
    }
    return $v;
};
$owner = function () use ($in, $fail): array {
    $id = (int) $in('owner_id');
    if (!$id) {
        return [null, ''];
    }
    $n = sl_shieldAdminName($id);
    if ($n === '') {
        $fail('Choose an owner from the administrators', ['owner_id' => 'Unknown administrator']);
    }
    return [$id, $n];
};
$fw = $in('fw');
if (in_array($op, ['control_save', 'evidence_add', 'issue_save', 'meta_save'], true)) {
    if (!in_array($fw, SL_SHIELD_FW, true)) {
        $fail('Unknown framework');
    }
    if (!sl_shieldEnsure()) {
        sl_json(['success' => false, 'message' => 'The register tables could not be created: run migrations/2026_11_29_shield_console.sql'], 500);
    }
}
$cid = $in('id');
$validCid = fn(string $c) => (bool) preg_match('/^[A-Za-z0-9.\-]{1,20}$/', $c);
$fwLabel = $fw === 'soc2' ? 'SOC 2' : 'ISO 27001';

switch ($op) {
    case 'control_save':
        if (!$validCid($cid)) {
            $fail('Unknown control');
        }
        $status = $in('status');
        $allowed = $fw === 'iso' ? SL_SHIELD_ISO_STATUS : SL_SHIELD_SOC_STATUS;
        if (!isset($allowed[$status])) {
            $fail('Choose a status', ['status' => 'Required']);
        }
        [$oid, $oname] = $owner();
        $notes = $plain($in('notes'), 4000, 'notes');
        $review = $date($in('review_on'), 'review_on');
        cdp_devX('INSERT INTO cdb_shield_controls (framework, control_id, status, owner_id, owner_name, notes, review_on, updated_by, updated_by_name, updated_at)
            VALUES (:f, :c, :s, :o, :on, :n, :r, :u, :un, :t) ON DUPLICATE KEY UPDATE status = VALUES(status), owner_id = VALUES(owner_id), owner_name = VALUES(owner_name),
            notes = VALUES(notes), review_on = VALUES(review_on), updated_by = VALUES(updated_by), updated_by_name = VALUES(updated_by_name), updated_at = VALUES(updated_at)',
            [':f' => $fw, ':c' => $cid, ':s' => $status, ':o' => $oid, ':on' => $oname, ':n' => $notes, ':r' => $review, ':u' => $uid, ':un' => $uname, ':t' => cdp_devNow()]);
        $log('shield_control', 'Updated ' . $fwLabel . ' control', $fwLabel . ' ' . $cid . ' set to ' . $allowed[$status] . ($oname ? ' · owner ' . $oname : ''), 'shield_control', null, $fw . ':' . $cid);
        sl_json(['success' => true, 'message' => $fwLabel . ' ' . $cid . ' saved', 'compliance' => sl_shieldCompliance()]);
        break;

    case 'evidence_add':
        if (!$validCid($cid)) {
            $fail('Unknown control');
        }
        $title = $plain($in('title'), 190, 'title');
        if ($title === '') {
            $fail('Give the evidence a title', ['title' => 'Required']);
        }
        $note = $plain($in('note'), 500, 'note');
        $url = $in('url');
        $file = $_FILES['file'] ?? null;
        $hasFile = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$hasFile && $url === '') {
            $fail('Add an HTTPS link or upload a file', ['url' => 'Link or file required']);
        }
        $path = $fname = null;
        $size = null;
        if ($url !== '') {
            $u = parse_url($url);
            if (!filter_var($url, FILTER_VALIDATE_URL) || strtolower($u['scheme'] ?? '') !== 'https' || isset($u['user']) || isset($u['pass']) || strlen($url) > 1000) {
                $fail('Use an HTTPS link without a password in it', ['url' => 'HTTPS only']);
            }
        }
        if ($hasFile) {
            if (($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
                $fail('The upload failed: try again (largest file 10 MB)', ['file' => 'Upload failed']);
            }
            $size = (int) $file['size'];
            if ($size <= 0 || $size > 10 * 1048576) {
                $fail('Files up to 10 MB', ['file' => 'Too large']);
            }
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, SL_SHIELD_UPLOAD_EXT, true)) {
                $fail('Allowed: ' . implode(', ', SL_SHIELD_UPLOAD_EXT), ['file' => 'Type not allowed']);
            }
            $dir = CDP_ROOT . '/files/shield';
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, true);
                @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
                @file_put_contents($dir . '/index.html', '');
            }
            // random name without the original extension: the file is only ever served through op=file
            $rel = 'files/shield/' . bin2hex(random_bytes(16)) . '.bin';
            if (!move_uploaded_file((string) $file['tmp_name'], CDP_ROOT . '/' . $rel)) {
                sl_json(['success' => false, 'message' => 'Could not store the file (folder files/shield/ not writable)'], 500);
            }
            $path = $rel;
            $fname = mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', basename((string) $file['name'])), 0, 190);
        }
        cdp_devX('INSERT INTO cdb_shield_evidence (framework, control_id, title, url, file_path, file_name, file_size, note, added_by, added_by_name, added_at)
            VALUES (:f, :c, :t, :u, :p, :fn, :s, :n, :by, :bn, :at)', [':f' => $fw, ':c' => $cid, ':t' => $title, ':u' => $url ?: null, ':p' => $path, ':fn' => $fname, ':s' => $size,
            ':n' => $note ?: null, ':by' => $uid, ':bn' => $uname, ':at' => cdp_devNow()]);
        if ($fw === 'iso' && $url !== '') {
            $c = sl_shieldCompliance()['iso']['controls'][$cid] ?? [];
            sl_shieldMirrorLedger($cid, $title, $url, $c, $uid);
        }
        $log('shield_evidence', 'Added ' . $fwLabel . ' evidence', $fwLabel . ' ' . $cid . ': ' . $title . ($fname ? ' (file ' . $fname . ')' : ''), 'shield_evidence', null, $fw . ':' . $cid, 'create');
        sl_json(['success' => true, 'message' => 'Evidence added to ' . $cid, 'compliance' => sl_shieldCompliance()]);
        break;

    case 'evidence_delete':
        $id = (int) $in('id');
        $row = sl_row('SELECT framework, control_id, title FROM cdb_shield_evidence WHERE id = :i AND deleted_at IS NULL', [':i' => $id]);
        if (!$row) {
            sl_json(['success' => false, 'message' => 'Evidence not found'], 404);
        }
        // kept on disk and in the table (soft delete) so the audit trail stays complete
        cdp_devX('UPDATE cdb_shield_evidence SET deleted_at = :t WHERE id = :i', [':t' => cdp_devNow(), ':i' => $id]);
        $log('shield_evidence_remove', 'Removed evidence', $row->control_id . ': ' . $row->title, 'shield_evidence', $id, $row->framework . ':' . $row->control_id, 'delete');
        sl_json(['success' => true, 'message' => 'Evidence removed', 'compliance' => sl_shieldCompliance()]);
        break;

    case 'issue_save':
        $id = (int) $in('issue_id');
        $type = $in('type');
        if (!isset(SL_SHIELD_ISSUE_TYPES[$type])) {
            $fail('Choose the issue type', ['type' => 'Required']);
        }
        $title = $plain($in('title'), 190, 'title');
        if ($title === '') {
            $fail('Give the issue a title', ['title' => 'Required']);
        }
        $ctl = $in('ctl');
        if ($ctl !== '' && !$validCid($ctl)) {
            $fail('Unknown control', ['ctl' => 'Unknown control']);
        }
        $sev = in_array($in('severity'), ['critical', 'high', 'medium', 'low'], true) ? $in('severity') : 'medium';
        $st = in_array($in('status'), ['open', 'in_progress', 'closed'], true) ? $in('status') : 'open';
        [$oid, $oname] = $owner();
        $vals = [':f' => $fw, ':c' => $ctl, ':ty' => $type, ':t' => $title, ':d' => $plain($in('detail'), 4000, 'detail') ?: null, ':rc' => $plain($in('cause'), 2000, 'cause') ?: null,
            ':a' => $plain($in('action'), 2000, 'action') ?: null, ':s' => $sev, ':o' => $oid, ':on' => $oname, ':due' => $date($in('due_on'), 'due_on'), ':st' => $st];
        if ($id) {
            $old = sl_row('SELECT status FROM cdb_shield_issues WHERE id = :i', [':i' => $id]);
            if (!$old) {
                sl_json(['success' => false, 'message' => 'Issue not found'], 404);
            }
            cdp_devX('UPDATE cdb_shield_issues SET framework = :f, control_id = :c, type = :ty, title = :t, detail = :d, root_cause = :rc, action = :a, severity = :s, owner_id = :o, owner_name = :on,
                due_on = :due, status = :st, updated_at = :now, closed_at = ' . ($st === 'closed' ? 'COALESCE(closed_at, :now2)' : 'NULL') . ' WHERE id = :id',
                $vals + [':now' => cdp_devNow(), ':id' => $id] + ($st === 'closed' ? [':now2' => cdp_devNow()] : []));
            $log('shield_issue', 'Updated ' . $fwLabel . ' issue', SL_SHIELD_ISSUE_TYPES[$type] . ' ' . $title . ' · ' . $st, 'shield_issue', $id, $title);
        } else {
            cdp_devX('INSERT INTO cdb_shield_issues (framework, control_id, type, title, detail, root_cause, action, severity, owner_id, owner_name, due_on, status, created_by, created_by_name, created_at, closed_at)
                VALUES (:f, :c, :ty, :t, :d, :rc, :a, :s, :o, :on, :due, :st, :u, :un, :now, ' . ($st === 'closed' ? ':now2' : 'NULL') . ')',
                $vals + [':u' => $uid, ':un' => $uname, ':now' => cdp_devNow()] + ($st === 'closed' ? [':now2' => cdp_devNow()] : []));
            $log('shield_issue', 'Raised ' . $fwLabel . ' issue', SL_SHIELD_ISSUE_TYPES[$type] . ' ' . $title . ($ctl ? ' on ' . $ctl : ''), 'shield_issue', null, $title, 'create');
        }
        sl_json(['success' => true, 'message' => SL_SHIELD_ISSUE_TYPES[$type] . ' saved', 'compliance' => sl_shieldCompliance()]);
        break;

    case 'meta_save':
        $ks = is_array($_POST['k'] ?? null) ? array_values($_POST['k']) : [];
        $vs = is_array($_POST['v'] ?? null) ? array_values($_POST['v']) : [];
        if (count($ks) > 40) {
            $fail('At most 40 lines');
        }
        $rows = [];
        foreach ($ks as $i => $k) {
            $k = $plain(trim((string) $k), 60, 'k');
            $v = $plain(trim((string) ($vs[$i] ?? '')), 500, 'v');
            if ($k !== '') {
                $rows[$k] = $v;
            }
        }
        cdp_devX('DELETE FROM cdb_shield_meta WHERE framework = :f', [':f' => $fw]);
        $n = 0;
        foreach ($rows as $k => $v) {
            cdp_devX('INSERT INTO cdb_shield_meta (framework, k, v, sort, updated_by, updated_at) VALUES (:f, :k, :v, :s, :u, :t)', [':f' => $fw, ':k' => $k, ':v' => $v, ':s' => $n++, ':u' => $uid, ':t' => cdp_devNow()]);
        }
        $log('shield_meta', 'Updated ' . $fwLabel . ' details', $n . ' detail lines saved', 'shield_meta', null, $fw);
        sl_json(['success' => true, 'message' => $fwLabel . ' details saved', 'compliance' => sl_shieldCompliance()]);
        break;

    /* --------------------------------------------------------- billing */
    case 'rate_save':
        require_once CDP_ROOT . '/helpers/message_cost.php';
        $ch = $in('channel');
        $rate = str_replace(',', '', $in('rate'));
        if (!in_array($ch, cdp_mcChannels(), true)) {
            $fail('Unknown channel');
        }
        if (!is_numeric($rate) || (float) $rate < 0 || (float) $rate > 1000) {
            $fail('A price from 0 upwards', ['rate' => 'Invalid price']);
        }
        if (!cdp_mcSaveRate($ch, (float) $rate, date('Y-m-d'), $uid)) {
            sl_json(['success' => false, 'message' => 'Could not save the price'], 500);
        }
        $log('price_message', 'Set message price', strtoupper($ch) . ' = ' . $rate . ' per message from today', 'message_rate', null, $ch);
        sl_json(['success' => true, 'message' => 'Price saved: applies from today (Message costs uses it too)', 'billing' => sl_shieldBilling()]);
        break;

    case 'cost_save':
        if (!sl_tableExists('cdb_operating_costs')) {
            sl_json(['success' => false, 'message' => 'Run the database upgrade first (operating costs)'], 409);
        }
        $id = (int) $in('cost_id');
        $name = $plain($in('name'), 120, 'name');
        $amt = str_replace(',', '', $in('amount'));
        $cur = in_array($in('currency'), ['GHS', 'USD'], true) ? $in('currency') : 'GHS';
        $freq = in_array($in('freq'), ['monthly', 'yearly', 'weekly', 'daily', 'once'], true) ? $in('freq') : 'monthly';
        if ($name === '') {
            $fail('Name the resource', ['name' => 'Required']);
        }
        if (!is_numeric($amt) || (float) $amt < 0 || (float) $amt > 100000000) {
            $fail('Enter the amount', ['amount' => 'Invalid amount']);
        }
        $amt = round((float) $amt, 2);
        if ($id) {
            $old = sl_row("SELECT name, amount FROM cdb_operating_costs WHERE id = :i AND is_active = 1 AND category = 'infra'", [':i' => $id]);
            if (!$old) {
                sl_json(['success' => false, 'message' => 'Resource not found'], 404);
            }
            cdp_devX('UPDATE cdb_operating_costs SET name = :n, amount = :a, currency = :c, frequency = :f, updated_by = :u, updated_at = NOW() WHERE id = :i',
                [':n' => $name, ':a' => $amt, ':c' => $cur, ':f' => $freq, ':u' => $uid, ':i' => $id]);
        } else {
            cdp_devX("INSERT INTO cdb_operating_costs (name, category, amount, currency, frequency, on_billing, applies_from, is_active, created_by, created_at) VALUES (:n, 'infra', :a, :c, :f, 1, CURDATE(), 1, :u, NOW())",
                [':n' => $name, ':a' => $amt, ':c' => $cur, ':f' => $freq, ':u' => $uid]);
            $id = (int) (cdp_devOne("SELECT id FROM cdb_operating_costs WHERE created_by = :u AND name = :n AND category = 'infra' ORDER BY id DESC LIMIT 1", [':u' => $uid, ':n' => $name])->id ?? 0);
            $old = null;
        }
        if (sl_tableExists('cdb_operating_cost_log')) {
            sl_shieldTry(fn() => cdp_devX('INSERT INTO cdb_operating_cost_log (cost_id, cost_name, old_amount, new_amount, changed_by, changed_at) VALUES (:i, :n, :o, :w, :u, NOW())',
                [':i' => $id, ':n' => $name, ':o' => $old ? $old->amount : null, ':w' => $amt, ':u' => $uid]));
        }
        $log('price_resource', $old ? 'Updated resource price' : 'Added billable resource', $name . ' = ' . $cur . ' ' . $amt . ' ' . $freq, 'operating_cost', $id, $name, $old ? 'update' : 'create');
        sl_json(['success' => true, 'message' => $name . ' saved (Operating costs shows it too)', 'billing' => sl_shieldBilling()]);
        break;

    case 'cost_delete':
        $id = (int) $in('cost_id');
        $old = sl_row("SELECT name, amount FROM cdb_operating_costs WHERE id = :i AND is_active = 1 AND category = 'infra'", [':i' => $id]);
        if (!$old) {
            sl_json(['success' => false, 'message' => 'Resource not found'], 404);
        }
        cdp_devX('UPDATE cdb_operating_costs SET is_active = 0, updated_by = :u, updated_at = NOW() WHERE id = :i', [':u' => $uid, ':i' => $id]);
        if (sl_tableExists('cdb_operating_cost_log')) {
            sl_shieldTry(fn() => cdp_devX('INSERT INTO cdb_operating_cost_log (cost_id, cost_name, old_amount, new_amount, changed_by, changed_at) VALUES (:i, :n, :o, NULL, :u, NOW())',
                [':i' => $id, ':n' => $old->name, ':o' => $old->amount, ':u' => $uid]));
        }
        $log('price_resource_remove', 'Removed billable resource', $old->name, 'operating_cost', $id, $old->name, 'delete');
        sl_json(['success' => true, 'message' => $old->name . ' removed', 'billing' => sl_shieldBilling()]);
        break;
}
