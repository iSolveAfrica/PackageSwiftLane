<?php
/**
 * Dangerous goods: the highlighted switch on the shipment forms and its optional tags (cdb_add_order.dg_tags).
 * A tag only says what kind of thing it is ("Perfume"); it is not an item and never has to be chosen.
 */

/** Suggested tags: label => icon class (assets/swiftlane/swiftlane.css). */
function cdp_dgTagSuggestions(): array
{
    return [
        'Perfume' => 'i-dg-perfume', 'Aerosol spray' => 'i-dg-spray', 'Batteries' => 'i-dg-battery', 'Power bank' => 'i-dg-power',
        'Nail polish' => 'i-dg-polish', 'Alcohol' => 'i-dg-bottle', 'Paint' => 'i-dg-paint', 'Lighter' => 'i-dg-flame',
        'Gas canister' => 'i-dg-gas', 'Chemicals' => 'i-dg-flask', 'Magnets' => 'i-dg-magnet', 'Vape' => 'i-dg-vape',
    ];
}

function cdp_dgTagColumn(): bool
{
    static $has = null;
    if ($has === null) {
        $db = new Conexion;
        $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'dg_tags'");
        $db->cdp_execute();
        $has = (int) ($db->cdp_registro()->n ?? 0) > 0;
    }
    return $has;
}

/** Posted or stored tags as a clean list: known labels keep their spelling, others are short plain text. */
function cdp_dgTagList($raw): array
{
    $known = [];
    foreach (array_keys(cdp_dgTagSuggestions()) as $k) {
        $known[mb_strtolower($k)] = $k;
    }
    $out = [];
    $len = 0;
    foreach (is_array($raw) ? $raw : [(string) $raw] as $part) {
        if (!is_scalar($part)) {
            continue;
        }
        foreach (explode(',', (string) $part) as $t) {
            $t = mb_scrub($t, 'UTF-8'); // emoji are dropped below: an older utf8mb3 table refuses the whole value
            $t = mb_substr(trim((string) preg_replace('/[\s\x00-\x1f<>\x{10000}-\x{10FFFF}]+/u', ' ', $t)), 0, 30);
            $key = mb_strtolower($t);
            if ($t === '' || isset($out[$key]) || $len + mb_strlen($t) + 2 > 255) {
                continue; // the column holds 255 characters: drop whole tags, never cut one in half
            }
            $out[$key] = $known[$key] ?? $t;
            $len += mb_strlen($out[$key]) + 2;
        }
    }
    return array_values($out);
}

/**
 * Saves the posted tags of an air shipment. $withFlag also saves the dangerous goods switch, for the
 * handlers whose own query leaves it out; a shipment inside a consolidation keeps its kind.
 */
function cdp_dgSave(int $orderId, array $post, bool $withFlag = false): void
{
    if ($orderId <= 0) {
        return;
    }
    $db = new Conexion;
    if ($withFlag && isset($post['is_dangerous_good'])) {
        $db->cdp_query('UPDATE cdb_add_order SET is_dangerous_good = :f WHERE order_id = :id AND COALESCE(is_consolidate, 0) = 0');
        $db->bind(':f', (int) $post['is_dangerous_good'] === 1 ? 1 : 0);
        $db->bind(':id', $orderId);
        $db->cdp_execute();
    }
    if (!cdp_dgTagColumn()) {
        return;
    }
    if (isset($post['dg_tags'])) {
        $db->cdp_query("UPDATE cdb_add_order SET dg_tags = IF(is_dangerous_good = 1, :t, '') WHERE order_id = :id");
        $db->bind(':t', implode(', ', cdp_dgTagList($post['dg_tags'])));
    } else {
        $db->cdp_query("UPDATE cdb_add_order SET dg_tags = '' WHERE order_id = :id AND is_dangerous_good = 0");
    }
    $db->bind(':id', $orderId);
    $db->cdp_execute();
}

/** One tag chip of the picker. Also the pattern swiftlane.js copies for a typed tag. */
function cdp_dgChip(string $label, string $icon, bool $on): string
{
    return '<label class="sl-dgt"><input type="checkbox" name="dg_tags[]" value="' . h($label) . '"' . ($on ? ' checked' : '') . '>'
        . '<span><i class="ic ic-sm ' . h($icon) . '" aria-hidden="true"></i>' . h($label) . '</span></label>';
}

/** The dangerous goods block: a highlighted switch that opens the tag suggestions. */
function cdp_dgPicker(bool $on = false, $tags = ''): string
{
    $sel = $on ? cdp_dgTagList($tags) : [];
    $sug = cdp_dgTagSuggestions();
    $o = '<div class="sl-dg' . ($on ? ' on' : '') . '" data-dg><input type="hidden" name="is_dangerous_good" value="0">'
        . '<label class="sl-dg-main"><span class="sl-dg-ic"><i class="ic i-alert" aria-hidden="true"></i></span>'
        . '<span class="sl-dg-tx"><b>Dangerous goods</b><small>Perfume, sprays, loose batteries, anything flammable</small></span>'
        . '<input type="checkbox" role="switch" name="is_dangerous_good" value="1" data-dg-flag aria-label="Contains dangerous goods"' . ($on ? ' checked' : '') . '><span class="sl-dg-sw" aria-hidden="true"></span></label>';
    if (cdp_dgTagColumn()) {
        $o .= '<div class="sl-dg-tags" data-dg-tags role="group" aria-label="What is it? Optional"' . ($on ? '' : ' hidden') . '>'
            . '<input type="hidden" name="dg_tags[]" value=""><small class="sl-dg-q">What is it? <span>Optional, pick any</span></small><div class="sl-dg-list" data-dg-list>';
        foreach ($sug as $label => $icon) {
            $o .= cdp_dgChip($label, $icon, in_array($label, $sel, true));
        }
        foreach (array_diff($sel, array_keys($sug)) as $label) {
            $o .= cdp_dgChip($label, 'i-dg-tag', true);
        }
        $o .= '<span class="sl-dg-new"><i class="ic ic-sm i-plus" aria-hidden="true"></i><input name="dg_tags[]" data-dg-new maxlength="30" placeholder="Something else" aria-label="Add another tag" autocomplete="off" enterkeyhint="done"></span></div></div>';
    }
    return $o . '</div>';
}

/** Read-only tags for the detail pages. */
function cdp_dgBadges($tags): string
{
    $sug = cdp_dgTagSuggestions();
    $o = '';
    foreach (cdp_dgTagList($tags) as $t) {
        $o .= '<span class="sl-dgb"><i class="ic ic-sm ' . h($sug[$t] ?? 'i-dg-tag') . '" aria-hidden="true"></i>' . h($t) . '</span>';
    }
    return $o;
}
