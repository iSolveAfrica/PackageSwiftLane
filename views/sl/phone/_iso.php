<?php
/** ISO readiness on phones and tablets: rights, owners, the evidence form and its rows. Needs $d. */
$A = 'ajax/sl/dev_shield_ajax.php';
$edit = $d['can']['compliance'] && !$d['demo'];
$bill = $d['can']['billing'] && !$d['demo'];
$k = $d['counts'];
$m = $d['policy']['meta'];
$annex = $d['annex'];
$owners = function (int $sel = 0) use ($d): string {
    $o = '<option value="0">Nobody yet</option>';
    foreach ($d['admins'] as $a) $o .= '<option value="' . (int) $a['id'] . '"' . ($a['id'] === $sel ? ' selected' : '') . '>' . h($a['n']) . '</option>';
    return $o;
};
$evRow = function (array $e, string $id) use ($A, $edit): string {
    $href = $e['url'] !== '' && preg_match('#^https://#i', $e['url']) ? $e['url'] : ($e['file'] !== '' ? $A . '?op=file&id=' . (int) $e['id'] : '');
    $tag = $href !== '' ? 'a' : 'div';
    return '<div class="mx-row"><' . $tag . ' class="v2-ra"' . ($href !== '' ? ' href="' . h($href) . '"' . ($e['url'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : ' download') : '') . '><span class="mx-li"><i class="ic i-' . ($e['url'] !== '' ? 'link' : 'file') . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($e['t']) . '</b><small>' . h('A.' . $id . ', ' . $e['by'] . ', ' . $e['date']) . '</small></span></' . $tag . '>'
        . ($edit ? '<button type="button" class="v2-pin" data-sheet="ev' . (int) $e['id'] . '" aria-haspopup="dialog" aria-label="' . h('Remove ' . $e['t']) . '"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button>' : '') . '</div>';
};
$evDrop = function (array $e) use ($A): void {
    sl_phoneSheet('ev' . (int) $e['id'], 'Remove this evidence?', '<div class="v2-shb ndp"><p class="mx-note">' . h($e['t']) . ' leaves the register. The record of who added and removed it stays in the audit trail.</p><button type="button" class="mx-btn bad" data-sl-action="' . $A . '" data-p-op="evidence_delete" data-p-id="' . (int) $e['id'] . '" data-sl-reload>Remove</button></div>');
};
$evForm = function (string $one = '') use ($A, $annex): string {
    $o = '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="evidence_add"><input type="hidden" name="fw" value="iso">';
    if ($one !== '') $o .= '<input type="hidden" name="id" value="' . h($one) . '">';
    else {
        $o .= '<label class="mx-f"><small>Control</small><select class="mx-in" name="id" required><option value="">Choose a control</option>';
        foreach ($annex as $id => $a) $o .= '<option value="' . h((string) $id) . '">' . h('A.' . $id . ' ' . $a['t']) . '</option>';
        $o .= '</select></label>';
    }
    return $o . '<label class="mx-f"><small>What it is</small><input class="mx-in" name="title" maxlength="190" required></label><label class="mx-f"><small>Secure link (https)</small><input class="mx-in" type="url" name="url" maxlength="1000" inputmode="url" placeholder="https://"></label><label class="mx-f"><small>Or a file, up to 10 MB</small><input class="mx-in" type="file" name="file" accept=".' . h(implode(',.', SL_SHIELD_UPLOAD_EXT)) . '"></label><label class="mx-f"><small>Note (optional)</small><input class="mx-in" name="note" maxlength="500"></label><button type="submit" class="mx-btn">Save evidence</button></form></div>';
};
$ctlRow = function (string $id) use ($annex, $d): string {
    $c = $d['controls'][$id] ?? null;
    [$word, $cls] = sl_phdIsoState($c);
    $n = count($d['evidence'][$id] ?? []);
    $sub = $c && $c['notes'] !== '' ? mb_strimwidth($c['notes'], 0, 80, '…') : ($n ? $n . ($n === 1 ? ' piece of evidence' : ' pieces of evidence') : 'No evidence yet');
    return '<a class="mx-row" href="iso_readiness.php?control=' . h(rawurlencode($id)) . '" data-mx-menu-item><span class="mx-li"><i class="ic i-' . ($cls === 'delivered' ? 'check' : ($cls === 'overdue' ? 'alert' : 'file')) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h('A.' . $id . ' ' . $annex[$id]['t']) . '</b><small>' . h($sub) . '</small></span><span class="mx-rr"><span class="sl-pill ' . $cls . '">' . h($word) . '</span></span></a>';
};
