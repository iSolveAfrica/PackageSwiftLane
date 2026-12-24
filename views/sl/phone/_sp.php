<?php
/** Small squares in a number tile (.mx-sp): the last seven values, the darker the more, a ring on the latest. */
if (!function_exists('sl_spSquares')) {
    /** @param array $styles sizes as the screen data gives them ("height:40%" or "--v:40"), oldest first */
    function sl_spSquares(array $styles): string
    {
        $v = array_map(fn($s) => preg_match('/(\d+(?:\.\d+)?)/', (string) $s, $m) ? (int) $m[1] : 0, array_slice(array_values($styles), -7));
        $v = array_map(fn($n) => $n <= 8 ? 0 : min(100, $n), $v); // the data gives an empty day 8% or less
        if (count(array_filter($v)) < 3) return '';
        $o = '<div class="mx-sp" aria-hidden="true">';
        foreach ($v as $i => $n) $o .= '<i class="' . trim(($n ? '' : 'z') . ($i === count($v) - 1 ? ' now' : '')) . '" style="--v:' . $n . '"></i>';
        return $o . '</div>';
    }
}
if (!function_exists('sl_spFilter')) {
    /** The filter button beside a search box; it opens the sheet $id. $on: how many filters are on (a gold dot with the number). */
    function sl_spFilter(string $id, int $on = 0): string
    {
        return '<button type="button" class="mx-flt" data-sheet="' . h($id) . '" aria-haspopup="dialog" aria-label="Filter' . ($on ? ', ' . $on . ' on' : '') . '"><i class="ic i-sliders" aria-hidden="true"></i>' . ($on ? '<b aria-hidden="true">' . $on . '</b>' : '') . '</button>';
    }

    /** That sheet: a form that reloads the page with the chosen filters. $hidden: name => value kept as is; $fields: trusted markup; $clear: address without filters. */
    function sl_spFilterSheet(string $id, string $title, string $action, array $hidden, string $fields, string $clear): void
    {
        $o = '<form class="v2-shb" method="get" action="' . h($action) . '">';
        foreach ($hidden as $k => $v) if ((string) $v !== '' && (string) $v !== '0') $o .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
        sl_phoneSheet($id, $title, $o . $fields . '<div class="mx-btns"><button type="submit" class="mx-btn">Show results</button><a class="mx-btn sec" href="' . h($clear) . '">Clear the filters</a></div></form>');
    }

    /** A choice in that sheet. $options: value => words. */
    function sl_spChoice(string $label, string $name, array $options, string $now): string
    {
        $o = '<label class="mx-f"><small>' . h($label) . '</small><span class="e-sel"><select class="mx-in" name="' . h($name) . '">';
        foreach ($options as $v => $l) $o .= '<option value="' . h((string) $v) . '"' . ((string) $v === $now ? ' selected' : '') . '>' . h((string) $l) . '</option>';
        return $o . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>';
    }

    /** The + in the app bar that opens a sheet of this screen. */
    function sl_spPlus(string $label, string $sheet): string
    {
        return '<button type="button" class="mx-ib" data-sheet="' . h($sheet) . '" aria-haspopup="dialog" aria-label="' . h($label) . '"><i class="ic i-plus" aria-hidden="true"></i></button>';
    }
}
