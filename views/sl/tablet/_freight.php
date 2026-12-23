<?php
/**
 * Shared by the freight screens of the tablet: fields of a panel, the add and change form of a departure, and how far a trip is.
 * The forms post the fields of the web pages to ajax/sl/freight_schedule_ajax.php and ajax/sl/insurance_claim_ajax.php.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/freight.php';
if (!function_exists('sl_ftField')) {
    function sl_ftCss(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/freight.css')) . '">';
    }

    /** One labelled input. $attrs: trusted attributes. */
    function sl_ftField(string $label, string $name, string $value = '', string $attrs = '', string $type = 'text'): string
    {
        return '<label class="fld"><span>' . h($label) . '</span><input type="' . $type . '" name="' . h($name) . '" value="' . h($value) . '" ' . $attrs . '></label>';
    }

    /** One labelled choice: [value => label]. */
    function sl_ftPick(string $label, string $name, array $opts, string $now = '', string $attrs = ''): string
    {
        $o = '';
        foreach ($opts as $k => $l) $o .= '<option value="' . h((string) $k) . '"' . ((string) $k === $now ? ' selected' : '') . '>' . h($l) . '</option>';
        return '<label class="fld"><span>' . h($label) . '</span><select name="' . h($name) . '" ' . $attrs . '>' . $o . '</select></label>';
    }

    /** The weight unit of the settings, one of it: "lb" or "kg". */
    function sl_ftUnit(): string
    {
        return stripos((string) (($GLOBALS['core']->weight_p ?? '') ?: 'lbs'), 'kg') === 0 ? 'kg' : 'lb';
    }

    /** Space of a departure in words. The table keeps kilos; they are shown in the unit of the settings. */
    function sl_ftSpace($n, $unit): string
    {
        return $unit === 'kg' && sl_ftUnit() === 'lb' ? sl_num((float) $n * 2.20462262) . ' lbs' : sl_num($n) . ' ' . (sl_frUnit((string) $unit) === 'pkgs' ? 'parcels' : sl_frUnit((string) $unit));
    }

    /** Marks a form whose field $name is typed in pounds and saved in kilos (freight.js). */
    function sl_ftInKg(string $name): string
    {
        return sl_ftUnit() === 'lb' ? ' data-ft-kg="' . $name . '"' : '';
    }

    /** Add ($v = []) or change a departure. $partners: sl_frPartnerOptions(). */
    function sl_ftFlightForm(array $v, array $partners): string
    {
        $g = fn(string $k) => (string) ($v[$k] ?? '');
        $space = $g('capacity_unit') === 'kg' && $g('capacity_total') !== '' && sl_ftUnit() === 'lb' ? (string) round((float) $g('capacity_total') * 2.20462262, 2) : $g('capacity_total');
        $p = ['' => 'Not chosen'];
        foreach ($partners as $x) $p[$x['id']] = $x['label'];
        $modes = ['air' => 'Air'] + (sl_moduleEnabled('sea') || $g('mode') === 'sea' ? ['sea' => 'Sea'] : []);
        return '<form class="v2-shb ft-form" data-sl-form' . sl_ftInKg('capacity_total') . ' action="ajax/sl/freight_schedule_ajax.php" method="post"><input type="hidden" name="op" value="' . ($v ? 'update' : 'create') . '"><input type="hidden" name="id" value="' . (int) ($v['id'] ?? 0) . '"><div class="ft-two">'
            . sl_ftPick('By', 'mode', $modes, $g('mode') ?: 'air') . sl_ftField('Flight or vessel number', 'voyage_no', $g('voyage_no'), 'required autocomplete="off"')
            . sl_ftPick('Partner', 'partner_id', $p, (int) ($v['partner_id'] ?? 0) ? $g('partner_id') : '') . sl_ftField('Or carrier name', 'carrier_name', $g('carrier_name'))
            . sl_ftField('From', 'origin', $g('origin'), 'required placeholder="JFK"') . sl_ftField('To', 'destination', $g('destination'), 'required placeholder="ACC"')
            . sl_ftField('Leaves', 'departs_at', $g('departs_at'), 'required', 'datetime-local') . sl_ftField('Lands', 'arrives_at', $g('arrives_at'), '', 'datetime-local')
            . sl_ftField('Cut-off', 'cutoff_at', $g('cutoff_at'), '', 'datetime-local') . '<span></span>'
            . sl_ftField('Space', 'capacity_total', $space, 'min="0" step="0.01" inputmode="decimal"', 'number') . sl_ftPick('Counted in', 'capacity_unit', ['pkgs' => 'Parcels', 'kg' => sl_ftUnit() === 'lb' ? 'Pounds' : 'Kilos', 'ft3' => 'ft³'], $g('capacity_unit') ?: 'pkgs') . '</div>'
            . sl_ftField('Loads on board', 'consolidation_ids', $g('consolidation_ids'), 'placeholder="Numbers, separated by commas" autocomplete="off"')
            . '<label class="fld"><span>Notes</span><textarea name="notes" rows="3">' . h($g('notes')) . '</textarea></label>'
            . '<div class="rowx"><button type="button" class="tbtn wide" data-sheet-close>Cancel</button><button type="submit" class="tbtn pri wide">' . ($v ? 'Save' : 'Add') . '</button></div></form>';
    }

    /** How far a trip is in %, the word for it and its pill. $s: row of cdb_freight_schedules. */
    function sl_ftTrip($s): array
    {
        $a = strtotime((string) $s->departs_at); $b = strtotime((string) $s->arrives_at); $now = time();
        $pct = $s->status === 'arrived' ? 100 : ($a && $b > $a && $a < $now && !in_array($s->status, ['scheduled', 'boarding', 'cancelled'], true) ? max(4, min(97, (int) round(($now - $a) / ($b - $a) * 100))) : 0);
        if (in_array($s->status, ['arrived', 'cancelled', 'delayed', 'boarding'], true)) return [$pct, ['arrived' => 'Landed', 'cancelled' => 'Cancelled', 'delayed' => 'Late', 'boarding' => 'Loading'][$s->status], ['arrived' => 'plain', 'cancelled' => 'overdue', 'delayed' => 'overdue', 'boarding' => 'pending'][$s->status]];
        if ($s->status === 'in_transit') return $b && $b < $now ? [$pct, 'Past its time', 'overdue'] : [$pct, $s->mode === 'sea' ? 'On water' : 'In the air', 'delivered'];
        return $a && $a < $now ? [0, 'Should have left', 'pending'] : [0, 'Booked', 'transit'];
    }

    /** A day and time in few words: "Today 18:40", "Fri 10:15", "5 Jan". */
    function sl_ftWhen($dt): string
    {
        $t = $dt ? strtotime((string) $dt) : 0;
        if (!$t) return 'No time yet';
        $n = (int) round((strtotime(date('Y-m-d', $t)) - strtotime(date('Y-m-d'))) / 86400);
        if (abs($n) < 2) return [-1 => 'Yesterday', 0 => 'Today', 1 => 'Tomorrow'][$n] . date(' H:i', $t);
        return $n > 1 && $n < 7 ? date('D H:i', $t) : date('j M, H:i', $t);
    }
}
