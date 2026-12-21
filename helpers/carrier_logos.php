<?php
/**
 * Carrier logos: which carrier brought a package (Amazon, USPS, UPS, FedEx, DHL, Lufthansa Cargo,
 * Allied Air Cargo, a freight carrier or the customer walking in).
 *
 * Carriers are the rows of cdb_courier_com ("Shipping Companies" in Settings). Each one shows a logo
 * from assets/swiftlane/carriers/<slug>.png:
 *   - an uploaded logo (cdb_courier_com.logo_file, uploaded and fitted in Settings → Carrier logos,
 *     carrier_logo_settings.php): that image, stored in assets/uploads/carriers/;
 *   - cdb_courier_com.logo set to a slug: that logo (chosen in Settings → Shipping Companies);
 *   - logo 'none': no logo, the name's initials instead (also hides an uploaded one);
 *   - logo empty or the column missing: matched from the name (cdp_carrierLogoGuess).
 *
 * cdp_carrierPicker() draws the picker every carrier form uses: logo tiles over a visually hidden
 * <select> that stays the real form field, so existing scripts and handlers keep reading and setting
 * it as before (assets/swiftlane/swiftlane.js keeps the tiles in step, also when a script sets .value).
 * cdp_carrierMark() draws one carrier's logo wherever a carrier is shown.
 */

/** Logos in the pack: slug => label. Order is the order of the picker (most common first). */
function cdp_carrierLogos(): array
{
    return [
        'amazon'           => 'Amazon',
        'usps'             => 'USPS',
        'ups'              => 'UPS',
        'fedex-express'    => 'FedEx Express',
        'fedex-ground'     => 'FedEx Ground',
        'dhl'              => 'DHL',
        'lufthansa-cargo'  => 'Lufthansa Cargo',
        'allied-air'       => 'Allied Air Cargo',
        'freight-carriers' => 'Freight carrier',
        'walk-in'          => 'Walk in',
    ];
}

/** Options for the Settings → Shipping Companies "Logo" field. */
function cdp_carrierLogoOptions(): array
{
    return ['' => 'Auto (uploaded logo, else match the name)', 'none' => 'No logo'] + cdp_carrierLogos();
}

/** The logo a carrier name points to, or '' when none matches. */
function cdp_carrierLogoGuess(string $name): string
{
    $n = strtolower(trim($name));
    if ($n === '') {
        return '';
    }
    $rules = [
        'fedex-ground'     => '~fed\s*ex.*(ground|home)~',
        'fedex-express'    => '~fed\s*ex~',
        'amazon'           => '~amazon|\bamzl?\b~',
        'usps'             => '~\busps\b|postal service|\bu\.?s\.? ?mail\b~',
        'ups'              => '~\bups\b|united parcel~',
        'dhl'              => '~\bdhl\b~',
        'lufthansa-cargo'  => '~lufthansa~',
        'allied-air'       => '~allied\s*air~',
        'walk-in'          => '~walk[\s-]*in|drop[\s-]*off|in[\s-]*person|hand[\s-]*deliver~',
        'freight-carriers' => '~freight|trucking|\bltl\b|\btruck\b~',
    ];
    foreach ($rules as $slug => $re) {
        if (preg_match($re, $n)) {
            return $slug;
        }
    }
    return '';
}

/** Whether cdb_courier_com has the logo column (migrations/2026_12_22_carrier_logos.sql). */
function cdp_carrierLogoColumn(): bool
{
    static $has = null;
    if ($has === null) {
        try {
            $db = new Conexion();
            $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_com' AND COLUMN_NAME = 'logo'");
            $db->cdp_execute();
            $r = $db->cdp_registro();
            $has = $r && (int) $r->n > 0;
        } catch (Throwable $e) {
            $has = false;
        }
    }
    return $has;
}

/** Whether cdb_courier_com has the uploaded-logo columns (logo_file, logo_edit). */
function cdp_carrierUploadColumn(): bool
{
    static $has = null;
    if ($has === null) {
        $has = false;
        if (cdp_carrierLogoColumn()) {
            try {
                $db = new Conexion();
                $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_com' AND COLUMN_NAME = 'logo_file'");
                $db->cdp_execute();
                $r = $db->cdp_registro();
                $has = $r && (int) $r->n > 0;
            } catch (Throwable $e) {
                $has = false;
            }
        }
    }
    return $has;
}

/** Folder of uploaded carrier logos (full path) and the web path of one file in it. */
function cdp_carrierUploadDir(): string
{
    return (defined('CDP_ROOT') ? CDP_ROOT : dirname(__DIR__)) . '/assets/uploads/carriers';
}

function cdp_carrierUploadRel(string $file): string
{
    return 'assets/uploads/carriers/' . basename($file);
}

/** Logo settings per carrier, one query per request: id => ['logo' => '' | 'none' | slug, 'file' => uploaded file or '']. */
function cdp_carrierLogoRows(bool $fresh = false): array
{
    static $map = null;
    if ($map === null || $fresh) {
        $map = [];
        if (cdp_carrierLogoColumn()) {
            $up = cdp_carrierUploadColumn();
            $db = new Conexion();
            $db->cdp_query('SELECT id, logo' . ($up ? ', logo_file' : '') . ' FROM cdb_courier_com');
            $db->cdp_execute();
            foreach ((array) $db->cdp_registros() as $r) {
                $map[(int) $r->id] = ['logo' => trim((string) $r->logo), 'file' => $up ? basename(trim((string) $r->logo_file)) : ''];
            }
        }
    }
    return $map;
}

/** Logo set per carrier in Settings: id => logo value ('' auto, 'none', or a slug). */
function cdp_carrierLogoChoices(): array
{
    return array_map(fn($r) => $r['logo'], cdp_carrierLogoRows());
}

/**
 * The logo for a carrier: 'upload:<file>' for an uploaded logo, a pack slug, or '' for none.
 * cdp_carrierLogoUrl() turns either kind into an image URL.
 */
function cdp_carrierLogoKey(int $id, string $name): string
{
    $row = $id > 0 ? (cdp_carrierLogoRows()[$id] ?? null) : null;
    $set = $row['logo'] ?? '';
    if ($set === 'none') {
        return '';
    }
    $file = $row['file'] ?? '';
    if ($file !== '' && is_file(cdp_carrierUploadDir() . '/' . $file)) {
        return 'upload:' . $file;
    }
    if ($set !== '' && isset(cdp_carrierLogos()[$set])) {
        return $set;
    }
    return cdp_carrierLogoGuess($name);
}

function cdp_carrierLogoUrl(string $slug): string
{
    $rel = strpos($slug, 'upload:') === 0 ? cdp_carrierUploadRel(substr($slug, 7)) : 'assets/swiftlane/carriers/' . $slug . '.png';
    return function_exists('cdp_asset') ? cdp_asset($rel) : $rel;
}

/** Up to two initials for a carrier without a logo. */
function cdp_carrierInitials(string $name): string
{
    $words = preg_split('~[^\pL\pN]+~u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $ini = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $ini .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $ini !== '' ? $ini : '?';
}

/**
 * One carrier's logo on a light tile (2:1), or its initials. $size: 'xs' (list rows), 'sm', 'md'.
 * $withName adds the name beside it.
 */
function cdp_carrierMark(int $id, string $name, string $size = 'sm', bool $withName = false): string
{
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $slug = cdp_carrierLogoKey($id, $name);
    $tile = $slug !== ''
        ? '<span class="sl-carlogo ' . $e($size) . '"><img src="' . $e(cdp_carrierLogoUrl($slug)) . '" alt="' . ($withName ? '' : $e($name)) . '" loading="lazy" decoding="async"></span>'
        : '<span class="sl-carlogo ' . $e($size) . ' ini"' . ($withName ? ' aria-hidden="true"' : ' role="img" aria-label="' . $e($name) . '"') . '>' . $e(cdp_carrierInitials($name)) . '</span>';
    return $withName ? '<span class="sl-carmark">' . $tile . '<span class="sl-carmark-nm">' . $e($name) . '</span></span>' : $tile;
}

/** Carrier rows from any source (objects or arrays with id and name_com / label / name) as [id, name]. */
function cdp_carrierRows(iterable $carriers): array
{
    $out = [];
    foreach ($carriers as $c) {
        $c = (array) $c;
        $id = (int) ($c['id'] ?? $c['value'] ?? 0);
        $name = trim((string) ($c['name_com'] ?? $c['label'] ?? $c['name'] ?? ''));
        if ($id > 0 && $name !== '') {
            $out[] = ['id' => $id, 'name' => $name];
        }
    }
    return $out;
}

/**
 * The carrier picker: a grid of logo tiles bound to a visually hidden <select name="$field">.
 *
 * $o: label        group label for screen readers (default 'Carrier')
 *     required     bool, the select is required
 *     empty        text of an empty first option ('' = no empty option)
 *     disabled     bool, read only
 *     size         'md' (forms, default), 'lg' (intake), 'sm' (phone)
 *     id           id for the select
 *     attrs        extra attributes for the select, e.g. 'data-pa-car'
 *     class        extra classes for the wrapper
 *     search       true / false / null (null: a search box from 9 carriers up)
 */
function cdp_carrierPicker(string $field, iterable $carriers, $selected, array $o = []): string
{
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $o += ['label' => 'Carrier', 'required' => false, 'empty' => '', 'disabled' => false, 'size' => 'md', 'id' => '', 'attrs' => '', 'class' => '', 'search' => null];
    $rows = cdp_carrierRows($carriers);
    $sel = (string) (int) $selected;
    // Carriers with a logo first (in the pack's order), then the rest by name: quickest to spot.
    $order = array_flip(array_keys(cdp_carrierLogos()));
    foreach ($rows as $i => $r) {
        $rows[$i]['slug'] = cdp_carrierLogoKey($r['id'], $r['name']);
        $rows[$i]['rank'] = $rows[$i]['slug'] === '' ? 100 : ($order[$rows[$i]['slug']] ?? 50); // uploaded logos after the pack's
    }
    usort($rows, fn($a, $b) => [$a['rank'], mb_strtolower($a['name'])] <=> [$b['rank'], mb_strtolower($b['name'])]);
    $search = $o['search'] ?? count($rows) >= 9;
    // A saved carrier that no longer exists: show "Not set" rather than quietly falling back to the
    // first carrier, which a save would then write over the record.
    if ((int) $selected > 0 && !in_array((int) $selected, array_column($rows, 'id'), true) && $o['empty'] === '') {
        $o['empty'] = 'Not set';
    }

    $opts = $o['empty'] !== '' ? '<option value="">' . $e($o['empty']) . '</option>' : '';
    $tiles = '';
    foreach ($rows as $r) {
        $v = (string) $r['id'];
        $on = $v === $sel;
        $opts .= '<option value="' . $e($v) . '"' . ($on ? ' selected' : '') . '>' . $e($r['name']) . '</option>';
        $logo = $r['slug'] !== ''
            ? '<span class="sl-carlogo"><img src="' . $e(cdp_carrierLogoUrl($r['slug'])) . '" alt="" loading="lazy" decoding="async"></span>'
            : '<span class="sl-carlogo ini" aria-hidden="true">' . $e(cdp_carrierInitials($r['name'])) . '</span>';
        $tiles .= '<button type="button" role="radio" class="sl-carpick-opt' . ($on ? ' on' : '') . '" aria-checked="' . ($on ? 'true' : 'false') . '" tabindex="' . ($on ? '0' : '-1') . '"'
            . ' data-carpick-v="' . $e($v) . '" data-name="' . $e(mb_strtolower($r['name'])) . '"' . ($o['disabled'] ? ' disabled' : '') . '>'
            . $logo . '<span class="sl-carpick-nm">' . $e($r['name']) . '</span><span class="sl-carpick-tick" aria-hidden="true"><i class="ic i-check"></i></span></button>';
    }
    if (!$rows) {
        $tiles = '<p class="sl-carpick-none">No carriers yet. Add them in Settings → Shipping Companies.</p>';
    }
    $selAttrs = ' name="' . $e($field) . '"' . ($o['id'] !== '' ? ' id="' . $e($o['id']) . '"' : '') . ($o['required'] ? ' required' : '') . ($o['disabled'] ? ' disabled' : '') . ($o['attrs'] !== '' ? ' ' . $o['attrs'] : '');
    return '<div class="sl-carpick ' . $e($o['size']) . ($o['class'] !== '' ? ' ' . $e($o['class']) : '') . '" data-carpick>'
        . '<select class="sl-carpick-sel" tabindex="-1" aria-hidden="true"' . $selAttrs . '>' . $opts . '</select>'
        . ($search && $rows ? '<label class="sl-carpick-q"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Find a carrier" aria-label="Find a carrier" data-carpick-q autocomplete="off" enterkeyhint="done"' . ($o['disabled'] ? ' disabled' : '') . '></label>' : '')
        . '<div class="sl-carpick-grid" role="radiogroup" aria-label="' . $e($o['label']) . '"' . ($o['required'] ? ' aria-required="true"' : '') . '>' . $tiles . '</div>'
        . '</div>';
}
