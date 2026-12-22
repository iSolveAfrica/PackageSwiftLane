<?php
/** Shared pieces of the warehouse phone screens: stylesheet, viewfinder with typed entry, consolidation picker. */
require_once __DIR__ . '/_e.php';
if (!function_exists('sl_wmCss')) {
    function sl_wmCss(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-m-scan.css')) . '">';
    }

    /** Barcode drawn in the frame until the camera runs. */
    function sl_wmBars(): string
    {
        $x = 0; $o = '';
        foreach ([3, 2, 5, 2, 3, 6, 2, 4, 2, 6, 3, 2, 5, 3, 2, 6, 3, 2, 4, 2, 6, 3, 2, 3] as $w) { $o .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="58"></rect>'; $x += $w + 3; }
        return '<svg viewBox="0 0 150 58" aria-hidden="true"><g fill="currentColor">' . $o . '</g></svg>';
    }

    /** Viewfinder: a tap starts and stops the camera (dataJs/sl/phone/wh_scan.js). */
    function sl_wmFinder(string $text): string
    {
        return '<button type="button" class="v2-vf" data-ws-cam data-idle="' . h($text) . '" aria-label="Start the camera"><span class="fr">' . sl_wmBars() . '</span><p aria-live="polite" data-ws-text>' . h($text) . '</p></button>';
    }

    /** Typed entry; a hand scanner types here too. */
    function sl_wmType(string $label, string $button, string $value = ''): string
    {
        return '<form class="mx-card mx-form" data-ws-form novalidate><label class="mx-f"><small>' . h($label) . '</small></label><div class="wp-type"><input class="mx-in" name="code" data-ws-code aria-label="' . h($label) . '" value="' . h($value) . '" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="go" maxlength="120"><button type="submit" class="mx-btn">' . h($button) . '</button></div></form>';
    }

    /** Progress card. */
    function sl_wmBar(string $label, int $n, int $of): string
    {
        $p = $of ? (int) round($n / $of * 100) : 0;
        return '<section class="mx-card mx-mts"><div class="mx-mt" role="status"><div><span>' . h($label) . '</span><b>' . $n . ' of ' . $of . '</b></div><span class="mx-trk"><i class="' . ($of && $n >= $of ? 'ok' : '') . '" style="width:' . $p . '%"></i></span></div></section>';
    }

    /** Choose a consolidation (load_check.php and unload.php without an id). */
    function sl_wmPick(array $open, string $what): string
    {
        if (!$open) return sl_phoneState($what === 'load' ? 'layers' : 'download', $what === 'load' ? 'Nothing is being packed' : 'Nothing is on the way', $what === 'load' ? 'Consolidations that have not left yet show here.' : 'Consolidations that left the origin show here until they are handed over.', [['All consolidations', sl_route('Consolidations'), 1]]);
        $o = '';
        foreach (['air' => 'Air', 'sea' => 'Sea'] as $m => $l) {
            $rows = array_filter($open, fn($c) => $c['t'] === $m);
            if (!$rows) continue;
            $o .= sl_mxSec($l) . '<section class="mx-card mx-list">';
            foreach ($rows as $c) {
                $sub = $c['n'] ? $c['done'] . ' of ' . $c['n'] . ($what === 'load' ? ' loaded' : ' counted in') : 'No parcels in it yet';
                if ($what !== 'load' && $c['eta'] !== '') $sub .= ' · expected ' . sl_date($c['eta'], 'M j');
                $o .= sl_mxRow($m === 'sea' ? 'ship' : 'plane', $c['code'], $sub, '<span class="sl-pill ' . h($c['closed'] ? 'delivered' : ($c['late'] ? 'overdue' : $c['stC'])) . '">' . h($c['closed'] ? 'Checked' : ($c['late'] ? 'Late' : $c['stL'])) . '</span>', $c['href']);
            }
            $o .= '</section>';
        }
        return $o;
    }
}
