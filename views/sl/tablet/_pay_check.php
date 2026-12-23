<?php
/**
 * Proofs of payment waiting for a second person: the rows of a list and the chosen one beside it (Transactions.php, PayVerify.php).
 * $pv = views/sl/data/pay_verify.php sl_payVerifyData(). Saves to ajax/sl/pay_verify_ajax.php, the same as on the phone.
 */
if (!function_exists('sl_tmCheckItems')) {
    /** Everything that waits, by key: a proof ("shipment-12") or an online payment without an answer ("i-7"). */
    function sl_tmCheckItems(array $pv): array
    {
        $o = [];
        foreach ($pv['rows'] as $r) $o[$r['kind'] . '-' . $r['id']] = $r;
        foreach ($pv['wait'] as $w) $o['i-' . (int) $w->id] = $w;
        return $o;
    }

    function sl_tmCheckRows(array $items, string $sel): string
    {
        $o = '';
        foreach ($items as $k => $r) {
            $on = $k === $sel;
            if (is_array($r)) {
                [$name, $sub, $amt] = [$r['name'], implode(' · ', array_filter([$r['track'], $r['at'] ? sl_date($r['at'], 'j M, H:i') : ''])), sl_moneyExact($r['amount'])];
                $st = $r['mine'] ? ['Not you', ''] : ($r['bank'] ? ['On the statement', 'up'] : ($r['nobank'] ? ['Not on the statement', 'dn'] : ['To check', 'wn']));
            } else {
                [$name, $sub, $amt, $st] = [$r->name ?: 'Customer', 'Paid online · ' . sl_date($r->created_at, 'j M, H:i'), 'GH₵' . number_format((float) $r->amount_ghs, 2), ['No answer yet', 'wn']];
            }
            $o .= '<a class="lr' . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="true"' : '') . ' href="' . h(sl_url(['sel' => $k])) . '" data-tb-swap><span class="gi"><i class="ic i-' . (is_array($r) ? 'image' : 'clock') . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($name) . '</b><small>' . h($sub) . '</small></span><span class="rt"><b>' . h($amt) . '</b><span class="' . $st[1] . '">' . h($st[0]) . '</span></span></a>';
        }
        return $o;
    }

    function sl_tmCheckDetail(array $pv, $r): string
    {
        $up = '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
        $kv = fn($l, $v) => $v === '' ? '' : '<div><small>' . h($l) . '</small><b>' . $v . '</b></div>';
        if (!$r) return '<div class="none" style="flex:1"><i class="ic i-check" aria-hidden="true"></i><b>Every payment is checked</b></div>';
        if (!is_array($r)) {
            return '<div class="ph in">' . $up . '<h2>' . h($r->name ?: 'Customer') . '</h2><span class="sl-pill pending">No answer yet</span></div><div class="tm-d"><div class="tm-fig">GH₵' . number_format((float) $r->amount_ghs, 2) . '</div>'
                . '<div class="kv">' . $kv('Started', h(sl_date($r->created_at, 'j M Y, H:i'))) . $kv('Reference', '<span class="mono">' . h($r->reference) . '</span>') . '</div></div>'
                . '<div class="foot"><button type="button" class="tbtn pri wide" data-n-post="ajax/reports/financial_sheet_ajax.php" data-p-action="check_intent" data-p-reference="' . h($r->reference) . '"><i class="ic i-refresh" aria-hidden="true"></i>Ask again</button></div>';
        }
        $p = 'data-p-kind="' . h($r['kind']) . '" data-p-id="' . (int) $r['id'] . '"';
        $img = $r['proof'] !== '' && preg_match('/\.(jpe?g|png|webp|gif)$/i', $r['proof']) && is_file(CDP_ROOT . '/' . $r['proof']);
        $o = '<div class="ph in">' . $up . '<h2>' . h($r['name']) . '</h2><span class="sl-pill ' . ($r['mine'] ? 'plain' : 'pending') . '">' . ($r['mine'] ? 'Not you' : 'To check') . '</span></div><div class="tm-d"><div><div class="tm-fig">' . h(sl_moneyExact($r['amount'])) . '</div><small class="tm-m">' . h($r['label']) . ' <span class="mono">' . h($r['track']) . '</span></small></div>';
        if ($pv['bank']) $o .= $r['bank'] ? '<div class="note ok"><i class="ic i-check" aria-hidden="true"></i><span>On the bank statement: ' . h(sl_date($r['bank']->value_date, 'j M') . ', ' . $r['bank']->reference . ', GH₵' . number_format((float) $r['bank']->amount / 100, 2)) . '</span></div>'
            : '<div class="note"><i class="ic i-alert" aria-hidden="true"></i><span>' . ($pv['bankTo'] !== '' ? h('Not on the bank statement up to ' . sl_date($pv['bankTo'], 'j M')) : 'No bank statement loaded yet') . '</span></div>';
        $o .= '<div class="kv">' . $kv('Paid with', h($r['method'])) . $kv('Sent', h($r['at'] ? sl_date($r['at'], 'j M Y, H:i') : '')) . $kv('Recorded by', h(ucfirst($r['mine'] ? 'you' : $r['by']))) . $kv('Note', h($r['note'])) . '</div>';
        if ($r['proof'] !== '') $o .= '<a class="tm-proof" href="' . h($r['proof']) . '" target="_blank" rel="noopener">' . ($img ? '<img src="' . h($r['proof']) . '" alt="Proof of payment">' : '<span class="gi"><i class="ic i-file" aria-hidden="true"></i></span><b>Open the proof</b>') . '</a>';
        if ($r['href'] !== '' && sl_phoneMayOpen($r['href'])) $o .= '<a class="tbtn" href="' . h($r['href']) . '" data-tb-pane><i class="ic i-box" aria-hidden="true"></i>Open ' . h($r['track']) . '</a>';
        $o .= '</div>';
        if ($r['mine']) return $o . '<div class="tm-d"><div class="note info"><i class="ic i-shield" aria-hidden="true"></i><span>You recorded this payment, so somebody else has to check it.</span></div></div>';
        sl_phoneSheet('dlg-wrong', 'What is wrong?', '<form class="v2-shb" data-n-form action="ajax/sl/pay_verify_ajax.php" method="post"><input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '"><input type="hidden" name="op" value="wrong"><input type="hidden" name="kind" value="' . h($r['kind']) . '"><input type="hidden" name="id" value="' . (int) $r['id'] . '">'
            . '<label class="fld">The customer sees this<textarea name="reason" rows="3" maxlength="200" required></textarea></label><p class="tm-m">The bill opens again and the proof is taken off.</p><button type="submit" class="tbtn bad wide">Send it back</button></form>');
        return $o . '<div class="foot"><button type="button" class="tbtn bad wide" data-sheet="dlg-wrong" aria-haspopup="dialog">Something is wrong</button><button type="button" class="tbtn pri wide" data-n-post="ajax/sl/pay_verify_ajax.php" data-p-op="confirm" ' . $p . '><i class="ic i-check" aria-hidden="true"></i>Confirm payment</button></div>';
    }
}
