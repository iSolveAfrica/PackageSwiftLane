<?php
/**
 * Lists on a phone (catalog.php ?c=...): offices, agencies, shipping companies, package types, modes, times, statuses,
 * services, incoterms, shipping lines, payment terms, countries, states and cities. Same $d and the same endpoint
 * (ajax/sl/catalog_ajax.php, op save and delete, every field of the list is sent). Tap a row to change it. A country or
 * state is found by typing (ajax/sl/catalog_lookup_ajax.php): there are too many for one dropdown.
 */
require __DIR__ . '/_r4.php';
$cat = $d['cat'];
$fields = $cat['fields'];
$cols = array_slice(array_keys($fields), 0, 5);
$first = $cols[0];
$noun = $cat['noun'];
$carriers = $cat['table'] === 'cdb_courier_com' && isset($fields['logo']);
$icon = ['offices' => 'warehouse', 'branchoffices' => 'users', 'courier_company' => 'truck', 'packaging' => 'box', 'shipping_mode' => 'route', 'delivery_time' => 'clock', 'category' => 'layers', 'incoterms' => 'file', 'shipline' => 'ship', 'payment_methods' => 'card'][$d['key']] ?? 'globe';
$an = fn($w) => (preg_match('/^[aeiou]/i', $w) ? 'an ' : 'a ') . $w;
$upload = static function (int $id): string { // an uploaded logo wins over the choice here (Settings, Carrier logos)
    $f = cdp_carrierLogoRows()[$id]['file'] ?? '';
    return $f !== '' && is_file(cdp_carrierUploadDir() . '/' . $f) ? cdp_carrierLogoUrl('upload:' . $f) : '';
};
/** What the edit sheet needs of a row: the fields of the list and nothing else of the table. */
$pack = function ($r) use ($fields, $cat, $first, $carriers, $upload, $d): string {
    $o = ['id' => (int) $r->id, '_title' => (string) ($r->$first ?? ''), '_locked' => in_array((int) $r->id, $cat['locked'] ?? [], true)];
    foreach ($fields as $c => $f) {
        $o[$c] = $r->$c ?? '';
        if ($f[1] === 'lookup') $o['_names'][$c] = (string) ($d['lookups'][$c][$r->$c ?? 0] ?? sl_scalar("SELECT `{$f[3][2]}` FROM `{$f[3][0]}` WHERE `{$f[3][1]}` = :v", [':v' => (int) ($r->$c ?? 0)], ''));
    }
    if ($carriers) $o += ['_auto' => cdp_carrierLogoGuess((string) $r->name_com), '_up' => $upload((int) $r->id)];
    return (string) json_encode($o, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
};
$sub = function ($r) use ($cols, $first, $fields, $d): string {
    $out = [];
    foreach ($cols as $c) {
        $v = trim((string) ($r->$c ?? ''));
        $t = $fields[$c][1];
        if ($c === $first || $c === 'logo' || $t === 'color' || $v === '') continue;
        if ($t === 'lookup') $v = (string) ($d['lookups'][$c][$v] ?? '');
        elseif ($t === 'select') $v = (string) ($fields[$c][3][$v] ?? $v);
        elseif ($t === 'number') $v = $fields[$c][0] . ': ' . $v;
        if ($v !== '' && $v !== (string) $r->$first) $out[] = mb_strimwidth($v, 0, 90, '…');
    }
    return implode(' · ', array_unique($out));
};
$more = $carriers ? [['icon' => 'image', 'label' => 'Carrier logos', 'sub' => 'Upload and fit a logo', 'href' => sl_route('CarrierLogos')]] : [];
?>
<?= sl_phoneTop($cat['title'], sl_num($d['count']) . ' ' . ($d['count'] === 1 ? $noun : (preg_match('/[^aeiou]y$/', $noun) ? substr($noun, 0, -1) . 'ies' : $noun . (preg_match('/s$/', $noun) ? 'es' : 's'))), ['back' => r4_back($user)], sl_phSetMore('Open the full page', '', $more)) ?>
<main class="mx-body ndp">
<?php if (count($d['siblings']) > 1) echo r4_seg($cat['group'] . ' lists', array_map(fn($k, $c) => [$c['title'], 'catalog.php?c=' . $k, $k === $d['key']], array_keys($d['siblings']), $d['siblings'])); ?>
<form class="mx-srch" method="get" role="search"><input type="hidden" name="c" value="<?= h($d['key']) ?>"><?php if ($d['filterVal']): ?><input type="hidden" name="f" value="<?= (int) $d['filterVal'] ?>"><?php endif; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" enterkeyhint="search" aria-label="Search <?= h(strtolower($cat['title'])) ?>" placeholder="Search <?= h(strtolower($cat['title'])) ?>"></label></form>
<?php $fname = '';
if ($d['filterCol']): $fl = $fields[$d['filterCol']];
    if ($d['filterVal']) $fname = (string) sl_scalar("SELECT `{$fl[3][2]}` FROM `{$fl[3][0]}` WHERE `{$fl[3][1]}` = :v", [':v' => $d['filterVal']], ''); ?>
<button type="button" class="mx-in r4-lk" data-r4-look="f" aria-haspopup="dialog"><span><?= h($fl[0] . ': ' . ($fname ?: 'all')) ?></span><i class="ic ic-sm i-down" aria-hidden="true"></i></button>
<?php endif; ?>
<?php if ($d['canCreate']): ?><div class="mx-btns"><button type="button" class="mx-btn" data-r4-new aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add <?= h($an($noun)) ?></button></div><?php endif; ?>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list ph-wrap r4-wrap"><?php foreach ($d['rows'] as $r):
    $lead = '<span class="mx-li"><i class="ic i-' . $icon . '" aria-hidden="true"></i></span>';
    if ($carriers) { $slug = cdp_carrierLogoKey((int) $r->id, (string) $r->name_com); $lead = '<span class="r4-lg" aria-hidden="true">' . ($slug !== '' ? '<img src="' . h(cdp_carrierLogoUrl($slug)) . '" alt="" loading="lazy">' : h(cdp_carrierInitials((string) $r->name_com))) . '</span>'; }
    elseif (isset($fields['color'])) $lead = '<span class="r4-dot" style="--c:' . h(preg_match('/^#[0-9a-f]{3,8}$/i', (string) $r->color) ? $r->color : 'var(--active)') . '" aria-hidden="true"></span>';
    $s = $sub($r);
    $in = $lead . '<span class="mx-rm"><b>' . h(trim((string) $r->$first) ?: 'No name') . '</b>' . ($s !== '' ? '<small>' . h($s) . '</small>' : '') . '</span>'
        . (isset($fields['is_active']) ? '<span class="mx-rr">' . ((int) $r->is_active ? sl_pill('Active', 'delivered') : sl_pill('Inactive')) . '</span>' : '');
    echo $d['canEdit'] ? '<button type="button" class="mx-row" aria-haspopup="dialog" data-r4-row="' . h($pack($r)) . '">' . $in . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>' : '<div class="mx-row">' . $in . '</div>';
endforeach; ?></section>
<?= r4_pager($d['page'], $d['per'], $d['count']) ?>
<?php elseif ($d['q'] !== '' || $d['filterVal']): ?>
<?= sl_mxEmpty('search', 'Nothing found', 'No ' . strtolower($cat['title']) . ' match this search.', 'Show all', 'catalog.php?c=' . $d['key']) ?>
<?php else: ?>
<?= sl_mxEmpty($icon, 'No ' . strtolower($cat['title']) . ' yet', $d['canCreate'] ? 'Add the first one with the button above.' : 'Someone who may add them has not done so yet.') ?>
<?php endif; ?>
</main>
<?php
if ($d['filterCol']) sl_phoneSheet('look', 'Choose ' . (strtolower($fields[$d['filterCol']][0]) === 'country' ? 'a country' : 'a state'), '<div class="v2-shb ndp"><input type="hidden" data-r4-c value="' . h($d['key']) . '"><label class="mx-f"><small>Type part of the name</small><input class="mx-in" type="search" autocomplete="off" enterkeyhint="search"></label><section class="mx-card r4-res" data-r4-res aria-live="polite"></section><div class="mx-btns"><button type="button" class="mx-btn sec" data-r4-back>Back</button></div></div>');
if ($d['canCreate'] || $d['canEdit']) {
    $o = '';
    foreach ($fields as $c => $f) {
        $req = !empty($f[2]);
        $lab = '<small>' . h($f[0]) . ($req ? ' (required)' : '') . '</small>';
        $att = ' name="' . h($c) . '"' . ($req ? ' required' : '');
        if ($f[1] === 'textarea') $o .= '<label class="mx-f">' . $lab . '<textarea class="mx-in" rows="3" maxlength="1000"' . $att . '></textarea></label>';
        elseif ($f[1] === 'lookup') $o .= '<div class="mx-f">' . $lab . '<input type="hidden" name="' . h($c) . '" value=""><button type="button" class="mx-in r4-lk" data-r4-look="' . h($c) . '" data-value="' . ($d['filterCol'] === $c && $d['filterVal'] ? (int) $d['filterVal'] : '') . '" data-label="' . h($d['filterCol'] === $c ? $fname : '') . '" aria-label="' . h($f[0]) . '" aria-haspopup="dialog"><span>Choose</span><i class="ic ic-sm i-down" aria-hidden="true"></i></button></div>';
        elseif ($f[1] === 'select') {
            $o .= '<label class="mx-f">' . $lab . '<select class="mx-in"' . $att . '>';
            foreach ($f[3] as $v => $l) $o .= '<option value="' . h($v) . '">' . h($l) . '</option>';
            $o .= '</select></label>' . ($carriers && $c === 'logo' ? '<div class="r4-logo" data-r4-logo><span class="r4-lg" hidden><img alt=""></span><small class="mx-fh"></small></div>' : '');
        } else $o .= '<label class="mx-f">' . $lab . '<input class="mx-in" type="' . ($f[1] === 'color' ? 'color' : 'text') . '"' . ($f[1] === 'number' ? ' inputmode="numeric" pattern="[0-9]*" title="A whole number"' : '') . (strpos($c, 'phone_') === 0 ? ' inputmode="tel"' : '') . ' maxlength="255" autocomplete="off"' . $att . '></label>';
    }
    $open = '';
    if ($d['openNew'] && $d['canCreate']) $open = 'new';
    elseif ($d['openEdit'] && $d['canEdit'] && ($er = sl_row('SELECT * FROM `' . $cat['table'] . '` WHERE id = :id', [':id' => $d['openEdit']]))) $open = $pack($er);
    $logos = $carriers ? json_encode(array_combine(array_keys(cdp_carrierLogos()), array_map('cdp_carrierLogoUrl', array_keys(cdp_carrierLogos()))), JSON_UNESCAPED_SLASHES) : '{}';
    sl_phoneSheet('cat', 'Add ' . $noun, '<form id="r4-cat" class="v2-shb ndp" data-sl-form data-sl-reload action="ajax/sl/catalog_ajax.php" method="post" autocomplete="off" data-noun="' . h($noun) . '" data-open="' . h($open) . '" data-logos="' . h($logos) . '"><input type="hidden" name="op" value="save"><input type="hidden" name="c" value="' . h($d['key']) . '"><input type="hidden" name="id" value="0">'
        . r4_err() . $o . '<div class="mx-btns"><button type="submit" class="mx-btn">Save</button>'
        . ($d['canEdit'] ? '<button type="button" class="mx-btn bad" data-r4-del data-r4-post="ajax/sl/catalog_ajax.php" data-p-op="delete" data-p-c="' . h($d['key']) . '" data-p-id="0" data-r4-ask="It leaves the list for everyone. One that is already used by a parcel or a record stays." data-r4-yes="Delete" hidden>Delete</button><p class="mx-note" data-r4-lock hidden>The system needs this ' . h($noun) . ', so it cannot be deleted.</p>' : '')
        . '</div></form>');
    r4_askSheet();
}
