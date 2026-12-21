<?php
/**
 * Upload, refit or remove a shipping company's own logo (Settings → Carrier logos, carrier_logo_settings.php).
 *
 *   POST op=save   id, logo (the fitted 512 × 256 PNG drawn by dataJs/sl/carrier_logos.js),
 *                  source (the picture it was fitted from; left out when only the fit changed),
 *                  edit (JSON: zoom, x, y, pad, bg, fit) to open the editor again later
 *   POST op=remove id                      back to the pack's logo, matched by name
 *
 * Files go to assets/uploads/carriers/ (scripts are refused there) under our own names. Both images are
 * read with GD and written again as PNG, so nothing but plain pixels is kept.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/uploads.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/carrier_logos.php';
require_login();
require_permission('edit_courier_company');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
if (CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}
if (!cdp_carrierUploadColumn()) {
    sl_json(['success' => false, 'message' => 'Run the carrier logo update first (migrations/2026_12_22_carrier_logos.sql).'], 409);
}

const CL_W = 512;
const CL_H = 256;
const CL_SRC_MAX = 2048;

$op = (string) ($_POST['op'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$db = new Conexion();
$db->cdp_query('SELECT id, name_com, logo, logo_file, logo_edit FROM cdb_courier_com WHERE id = :id');
$db->bind(':id', $id);
$db->cdp_execute();
$row = $db->cdp_registro();
if (!$row) {
    sl_json(['success' => false, 'message' => 'That shipping company no longer exists.'], 404);
}
$dir = cdp_carrierUploadDir();
$oldEdit = json_decode((string) ($row->logo_edit ?? ''), true) ?: [];
$oldFiles = array_filter([basename((string) $row->logo_file), basename((string) ($oldEdit['src'] ?? ''))]);

$log = function (string $verb, string $summary) use ($row) {
    cdp_activityLog(['module' => 'settings', 'action' => 'carrier_logo_' . $verb, 'action_label' => $verb === 'remove' ? 'Remove carrier logo' : 'Upload carrier logo',
        'verb' => $verb === 'remove' ? 'delete' : 'update', 'outcome' => 'ok', 'summary' => $summary,
        'entity_type' => 'courier_company', 'entity_id' => (int) $row->id, 'entity_label' => (string) $row->name_com]);
};
$unlinkUnused = function (array $files, array $keep) use ($dir) {
    foreach (array_diff($files, $keep) as $f) {
        if ($f !== '' && preg_match('~^c\d+-[a-z0-9-]+\.png$~', $f) && is_file($dir . '/' . $f)) {
            @unlink($dir . '/' . $f);
        }
    }
};

/** Store one uploaded picture as a clean PNG (GD re-encode), at most $max px on its longer side; [file] or [null, error]. */
$storePng = function (string $field, string $kind, int $maxBytes, ?array $exact, int $max) use ($dir, $id): array {
    if (empty($_FILES[$field])) {
        return [null, 'No picture was sent.'];
    }
    $up = cdp_uploadStore($_FILES[$field], $dir, 'tmp-', 'images', $maxBytes);
    if (!$up['ok']) {
        return [null, $up['error']];
    }
    $tmp = $up['path'];
    $out = 'c' . $id . '-' . $kind . bin2hex(random_bytes(5)) . '.png';
    if (!function_exists('imagecreatefromstring')) {
        // Without GD keep the checked PNG as it is; anything else cannot be made safe here.
        $info = @getimagesize($tmp);
        if (!$info || $info['mime'] !== 'image/png' || ($exact && ($info[0] !== $exact[0] || $info[1] !== $exact[1]))) {
            @unlink($tmp);
            return [null, 'The picture could not be read.'];
        }
        rename($tmp, $dir . '/' . $out);
        return [$out, ''];
    }
    $im = @imagecreatefromstring((string) file_get_contents($tmp));
    @unlink($tmp);
    if (!$im) {
        return [null, 'The picture could not be read. Use a PNG, JPG or WebP file.'];
    }
    $w = imagesx($im);
    $h = imagesy($im);
    if ($exact && ($w !== $exact[0] || $h !== $exact[1])) {
        imagedestroy($im);
        return [null, 'The fitted logo has the wrong size.'];
    }
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = imagepng($dst, $dir . '/' . $out, 9);
    imagedestroy($im);
    imagedestroy($dst);
    return $ok ? [$out, ''] : [null, 'The picture could not be saved.'];
};

if ($op === 'remove') {
    $db->cdp_query("UPDATE cdb_courier_com SET logo_file = '', logo_edit = NULL WHERE id = :id");
    $db->bind(':id', $id);
    if (!$db->cdp_execute()) {
        sl_json(['success' => false, 'message' => 'Could not remove the logo.'], 500);
    }
    $unlinkUnused($oldFiles, []);
    $log('remove', 'Removed the uploaded logo of ' . $row->name_com);
    sl_json(['success' => true, 'message' => 'Logo removed. ' . $row->name_com . ' shows the standard logo again.', 'reload' => true]);
}

if ($op !== 'save') {
    sl_json(['success' => false, 'message' => 'Unknown operation'], 422);
}

// The editor's settings, kept to reopen it: numbers in range, known words only.
$in = json_decode((string) ($_POST['edit'] ?? ''), true);
$in = is_array($in) ? $in : [];
$num = fn($v, $lo, $hi, $def) => is_numeric($v) ? max($lo, min($hi, (float) $v)) : $def;
$edit = [
    'zoom' => $num($in['zoom'] ?? null, 0.05, 20, 1),
    'x'    => $num($in['x'] ?? null, -3, 3, 0),
    'y'    => $num($in['y'] ?? null, -3, 3, 0),
    'pad'  => (int) $num($in['pad'] ?? null, 0, 30, 8),
    'bg'   => in_array($in['bg'] ?? '', ['transparent', 'white'], true) ? $in['bg'] : 'transparent',
    'fit'  => in_array($in['fit'] ?? '', ['contain', 'cover', 'custom'], true) ? $in['fit'] : 'contain',
];

@mkdir($dir, 0755, true);
if (!is_dir($dir) || !is_writable($dir)) {
    sl_json(['success' => false, 'message' => 'The folder assets/uploads/carriers cannot be written to.'], 500);
}
$newFiles = [];
if (!empty($_FILES['source']['tmp_name'])) {
    [$src, $err] = $storePng('source', 'src-', 8 * 1048576, null, CL_SRC_MAX);
    if (!$src) {
        sl_json(['success' => false, 'message' => $err], 422);
    }
    $newFiles[] = $src;
} else {
    // Only the fit changed: keep the picture it was fitted from.
    $src = basename((string) ($oldEdit['src'] ?? ''));
    if ($src === '' || !is_file($dir . '/' . $src)) {
        sl_json(['success' => false, 'message' => 'Choose a picture first.'], 422);
    }
}
[$logo, $err] = $storePng('logo', '', 2 * 1048576, [CL_W, CL_H], CL_W);
if (!$logo) {
    $unlinkUnused($newFiles, []);
    sl_json(['success' => false, 'message' => $err], 422);
}
$edit['src'] = $src;

// An uploaded logo is meant to show: a "No logo" setting would hide it, so it goes back to Auto.
$db->cdp_query("UPDATE cdb_courier_com SET logo_file = :f, logo_edit = :e, logo = IF(logo = 'none', '', logo) WHERE id = :id");
$db->bind(':f', $logo);
$db->bind(':e', json_encode($edit));
$db->bind(':id', $id);
if (!$db->cdp_execute()) {
    $unlinkUnused(array_merge($newFiles, [$logo]), []);
    sl_json(['success' => false, 'message' => 'Could not save the logo.'], 500);
}
$unlinkUnused($oldFiles, [$logo, $src]);
$log('upload', 'Uploaded a logo for ' . $row->name_com);
sl_json(['success' => true, 'message' => 'Logo saved for ' . $row->name_com . '.', 'url' => cdp_asset(cdp_carrierUploadRel($logo)), 'reload' => true]);
