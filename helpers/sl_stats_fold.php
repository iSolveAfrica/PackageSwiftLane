<?php
/**
 * The fold-away statistics bar used on list pages. Kept on its own (needs only h())
 * so isolated template fixtures can render pages that use it.
 */

/**
 * Fold-away statistics bar: one slim bar (title, a few headline figures, Show / Hide) above a page's list, with the
 * page's tiles and charts folded into it. Closed by default so the list comes first; the choice is remembered per
 * page in the sl_sf_{id} cookie. Styles: assets/swiftlane/stats-fold.css; behaviour: assets/swiftlane/stats-fold.js.
 * Mark the tiles container inside with data-sf-tiles so a headline figure opens the bar at its matching tile
 * (data-sf-tiles="click" presses the tile instead, for tiles that open their own detail, as on Customers).
 *
 * @param array $peek up to 4 items: ['label' => string, 'value' => string]; with 'href' the figure is a link that filters the list, 'on' => true when it does so now
 */
function sl_statsFoldOpen(string $id, string $sub, array $peek = [], string $title = 'Statistics', string $icon = 'i-chart'): void
{
    $id = preg_replace('/[^a-z0-9_-]/i', '', $id);
    $open = ($_COOKIE['sl_sf_' . $id] ?? '') === 'open';
    $body = 'sf-' . $id . '-b';
    echo '<section class="sl-sf' . ($open ? ' is-open' : '') . '" id="sf-' . h($id) . '" data-sf="' . h($id) . '" aria-labelledby="sf-' . h($id) . '-t">'
        . '<div class="sl-sf-bar">'
        . '<div class="sl-sf-head" data-sf-toggle><span class="sl-sf-ic"><i class="ic ic-sm ' . h($icon) . '" aria-hidden="true"></i></span>'
        . '<span class="sl-sf-tt"><b id="sf-' . h($id) . '-t">' . h($title) . '</b><small>' . h($sub) . '</small></span></div>'
        . '<div class="sl-sf-peek">';
    foreach (array_slice($peek, 0, 4) as $i => $p) {
        if (($p['href'] ?? '') !== '') {
            echo '<a class="sl-sf-pk" href="' . h($p['href']) . '"' . (!empty($p['on']) ? ' aria-current="true"' : '') . '><small>' . h($p['label']) . '</small><b>' . h($p['value']) . '</b></a>';
            continue;
        }
        echo '<button type="button" class="sl-sf-pk" data-sf-peek="' . (int) $i . '" title="' . h($p['label'] . ': ' . $p['value']) . '"><small>' . h($p['label']) . '</small><b>' . h($p['value']) . '</b></button>';
    }
    echo '</div>'
        . '<button type="button" class="sl-sf-btn" data-sf-toggle aria-controls="' . h($body) . '" aria-expanded="' . ($open ? 'true' : 'false') . '">'
        . '<span class="sl-sf-closed">Show statistics</span><span class="sl-sf-open">Hide statistics</span><i class="ic ic-sm i-down" aria-hidden="true"></i></button>'
        . '</div>'
        . '<div class="sl-sf-body" id="' . h($body) . '"' . ($open ? '' : ' inert') . '><div class="sl-sf-in">';
}

/** Closes the bar opened by sl_statsFoldOpen(). */
function sl_statsFoldClose(): void
{
    echo '</div></div></section>';
}
