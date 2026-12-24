<?php
/**
 * Who may open a stored customer file (private_file.php).
 *
 * Photos, invoices, ID cards, signatures and delivery proofs lie in folders under
 * the web root. The root .htaccess sends every request for them to
 * private_file.php, which asks pf_allowed() before sending the file. The rule is
 * the one of the page that shows the file: the record it is stored on must be in
 * the person's reach (helpers/print_access.php cdp_printRowInScope). A file that
 * belongs to no record opens for a super administrator only.
 */

require_once __DIR__ . '/sl_view.php';
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/print_access.php';

/** The four record tables that carry a sender, a rider and an agency: table => key. */
function pf_tables(): array
{
    return ['cdb_add_order' => 'order_id', 'cdb_customers_packages' => 'order_id', 'cdb_consolidate' => 'consolidate_id', 'cdb_consolidate_packages' => 'consolidate_id'];
}

/** Path below the application root when $f names a file this gate serves, else ''. */
function pf_path(string $f): string
{
    $f = ltrim(str_replace('\\', '/', $f), '/');
    if ($f === '' || strpos($f, "\0") !== false || preg_match('#(^|/)\.#', $f)) {
        return '';
    }
    $folders = 'order_files|pre_alert_files|files|driver_files|doc_signs/[a-z_]+|uploads/claims|uploads/freight|assets/payment_packages|assets/uploads/documents|assets/uploads/users';
    if (!preg_match('#^(' . $folders . ')/([^/]+)$#', $f, $m)) {
        return '';
    }
    // assets/uploads/users also holds the public profile photos; only ID photos are private.
    return $m[1] !== 'assets/uploads/users' || preg_match('/^(docphoto|document)_/', $m[2]) ? $f : '';
}

/** May $user open this file ($f as returned by pf_path)? */
function pf_allowed(string $f, User $user): bool
{
    $uid = (int) $user->uid;
    $level = (int) $user->userlevel;
    $rank = cdp_roleRankById($level);
    if ($rank >= 4) {
        return true;
    }
    if ($uid <= 0) {
        return false;
    }
    $name = basename($f);
    $any = function (array $rows) use ($uid, $level): bool {
        foreach ($rows as $r) {
            if (cdp_printRowInScope($r, $uid, $level)) return true;
        }
        return false;
    };
    $scoped = 'SELECT DISTINCT sender_id, driver_id, agency FROM ';

    if (strpos($f, 'order_files/') === 0) {
        foreach (sl_rows('SELECT order_id, is_consolidate FROM cdb_order_files WHERE url = :u', [':u' => $f]) as $r) {
            $id = [':id' => (int) $r->order_id];
            $rows = [];
            if ((int) $r->is_consolidate === 0) $rows = sl_rows($scoped . 'cdb_add_order WHERE order_id = :id', $id);
            if ((int) $r->is_consolidate === 1) $rows = sl_rows($scoped . 'cdb_consolidate WHERE consolidate_id = :id', $id);
            // Sea loads are marked 2; old rows used 1 for both (views/sl/data/consolidations.php).
            if ((int) $r->is_consolidate === 2 || ((int) $r->is_consolidate === 1 && !$rows)) $rows = sl_rows($scoped . 'cdb_consolidate_packages WHERE consolidate_id = :id', $id);
            if ($any($rows)) return true;
        }
        return $any(sl_rows('SELECT p.sender_id, p.driver_id, p.agency FROM cdb_customer_package_files f JOIN cdb_customers_packages p ON p.order_id = f.order_id WHERE f.url = :u', [':u' => $f]));
    }
    if (strpos($f, 'files/') === 0 || strpos($f, 'assets/payment_packages/') === 0) {
        [$col, $v] = $f[0] === 'f' ? ['photo_delivered', $f] : ['url_payment_attach', substr($f, 7)];
        foreach (pf_tables() as $t => $pk) {
            if ($any(sl_rows($scoped . "$t WHERE $col = :v", [':v' => $v]))) return true;
        }
        return false;
    }
    if (strpos($f, 'doc_signs/') === 0) {
        // Signatures are stored as <record id>.png in one folder per table.
        $t = ['shipments_courier' => 'cdb_add_order', 'customer_packages' => 'cdb_customers_packages', 'consolidate' => 'cdb_consolidate', 'consolidate_packages' => 'cdb_consolidate_packages'][explode('/', $f)[1]] ?? '';
        return $t !== '' && preg_match('/^(\d+)\.png$/', $name, $m) && $any(sl_rows($scoped . "$t WHERE " . pf_tables()[$t] . ' = :id', [':id' => (int) $m[1]]));
    }
    if (strpos($f, 'driver_files/') === 0) {
        if (sl_columnExists('cdb_add_order', 'pod_photo') && $any(sl_rows($scoped . 'cdb_add_order WHERE pod_photo = :v', [':v' => $f]))) return true;
        $owner = 0;
        if (sl_tableExists('cdb_rider_profiles')) {
            $owner = (int) sl_scalar('SELECT user_id FROM cdb_rider_profiles WHERE licence_front = :a OR licence_back = :b LIMIT 1', [':a' => $f, ':b' => $f], 0);
        }
        if (!$owner && sl_tableExists('cdb_driver_files')) {
            $owner = (int) sl_scalar('SELECT driver_id FROM cdb_driver_files WHERE url = :a OR url = :b LIMIT 1', [':a' => $f, ':b' => $name], 0);
        }
        return pf_personAllowed($owner, $user);
    }
    if (strpos($f, 'pre_alert_files/') === 0) {
        foreach (sl_rows('SELECT p.customer_id, u.agency_id FROM cdb_pre_alert p LEFT JOIN cdb_users u ON u.id = p.customer_id WHERE p.url_invoice = :u', [':u' => $f]) as $r) {
            $c = (int) $r->customer_id;
            if ($c === $uid) return true;
            if ($rank < 1 || sl_userIs('driver') || !$user->cdp_hasPermission(['see_attached_invoice_pre-alerts', 'prealert_edit'])) continue;
            $ctx = cdp_getAgencyContext();
            if (empty($ctx['is_restricted'])) return true;
            $ag = (int) ($ctx['agency_id'] ?? 0);
            // Same reach as the pre-alert list (views/sl/data/prealerts.php).
            if ($ag && ((int) $r->agency_id === $ag || sl_row('SELECT 1 AS x FROM cdb_add_order WHERE sender_id = :c AND agency = :a LIMIT 1', [':c' => $c, ':a' => $ag])
                || sl_row('SELECT 1 AS x FROM cdb_customers_packages WHERE sender_id = :c AND agency = :a LIMIT 1', [':c' => $c, ':a' => $ag]))) return true;
        }
        return false;
    }
    if (strpos($f, 'uploads/claims/') === 0) {
        foreach (sl_rows('SELECT customer_id, order_id, documents FROM cdb_insurance_claims WHERE documents LIKE :n', [':n' => '%' . addcslashes($name, '%_\\') . '%']) as $r) {
            if ((int) $r->customer_id === $uid) return true;
            if ($rank >= 2 && $user->cdp_hasPermission(['view_freight', 'manage_insurance'])
                && (empty(cdp_getAgencyContext()['is_restricted']) || $any(sl_rows($scoped . 'cdb_add_order WHERE order_id = :id', [':id' => (int) $r->order_id])))) return true;
        }
        return false;
    }
    if (strpos($f, 'uploads/freight/') === 0) {
        if ($rank < 1 || sl_userIs('driver') || !$user->cdp_hasPermission(['view_freight', 'manage_freight'])) return false;
        require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
        foreach (sl_rows('SELECT * FROM cdb_cargo_exceptions WHERE photos LIKE :n', [':n' => '%' . addcslashes($name, '%_\\') . '%']) as $r) {
            if (sl_wpExScope($r)) return true;
        }
        return false;
    }
    // ID cards: assets/uploads/documents and the ID photos in assets/uploads/users.
    $like = '%/' . addcslashes($name, '%_\\');
    $back = sl_columnExists('cdb_users', 'document_photo_back');
    $owner = (int) sl_scalar('SELECT id FROM cdb_users WHERE document_photo LIKE :a' . ($back ? ' OR document_photo_back LIKE :b' : '') . ' LIMIT 1', [':a' => $like] + ($back ? [':b' => $like] : []), 0);
    if (!$owner && sl_tableExists('cdb_profile_update_history')) {
        $owner = (int) sl_scalar('SELECT user_id FROM cdb_profile_update_history WHERE prev_document LIKE :a LIMIT 1', [':a' => $like], 0);
    }
    return pf_personAllowed($owner, $user);
}

/** A paper of one person (ID card, licence): that person, or staff who manage such accounts in their agency. */
function pf_personAllowed(int $owner, User $user): bool
{
    if ($owner <= 0) return false;
    if ($owner === (int) $user->uid) return true;
    $rank = cdp_roleRankById((int) $user->userlevel);
    if ($rank < 1 || sl_userIs('driver')) return false;
    $o = sl_row('SELECT userlevel, agency_id FROM cdb_users WHERE id = :id', [':id' => $owner]);
    if (!$o) return false;
    $ctx = cdp_getAgencyContext();
    if (!empty($ctx['is_restricted']) && (int) ($ctx['agency_id'] ?? 0) !== (int) $o->agency_id) return false;
    $target = cdp_roleRankById((int) $o->userlevel);
    if ($target >= 2) return $rank > $target && $user->cdp_hasPermission('edit_user');
    if ($target === 0) return $user->cdp_hasPermission(['view_client_list', 'edit_client']);
    return $rank >= 2 && $user->cdp_hasPermission(['view_rider_detail', 'view_user_list', 'drivers_edit']);
}

/** Send the file: only known picture, video and paper types open in the browser, anything else downloads. */
function pf_send(string $abs): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // a big video must not hold up the person's other pages
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($abs);
    $inline = in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf', 'video/mp4', 'video/webm', 'video/quicktime', 'video/3gpp'], true);
    $size = (int) filesize($abs);
    $etag = '"' . dechex((int) filemtime($abs)) . '-' . dechex($size) . '"';
    header_remove('Pragma');
    header_remove('Expires');
    header('Cache-Control: private, no-cache'); // kept on the device, but asked for again so a lost right counts at once
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . ($inline ? $mime : 'application/octet-stream'));
    if ($mime !== 'application/pdf') header("Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox"); // Chrome cannot show a PDF in a sandbox
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($abs)) . '"');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        return;
    }
    // Phones ask for videos in parts.
    $from = 0;
    $to = $size - 1;
    header('Accept-Ranges: bytes');
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string) ($_SERVER['HTTP_RANGE'] ?? ''), $m) && ($m[1] !== '' || $m[2] !== '')) {
        $from = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
        $to = $m[1] === '' || $m[2] === '' ? $size - 1 : min($size - 1, (int) $m[2]);
        if ($from > $to) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            return;
        }
        http_response_code(206);
        header("Content-Range: bytes $from-$to/$size");
    }
    header('Content-Length: ' . ($to - $from + 1));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') return;
    while (ob_get_level() > 0) ob_end_clean();
    $h = fopen($abs, 'rb');
    fseek($h, $from);
    for ($left = $to - $from + 1; $left > 0 && !feof($h) && !connection_aborted(); $left -= strlen($b)) {
        $b = (string) fread($h, min(262144, $left));
        if ($b === '') break;
        echo $b;
        flush();
    }
    fclose($h);
}
