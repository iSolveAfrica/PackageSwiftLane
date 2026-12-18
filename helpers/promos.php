<?php
/**
 * Promotions: a time-limited price cut that customers see everywhere.
 *
 * Staff set one up on promos.php (views/sl/pages/Promos.php, ajax/sl/promos_ajax.php). While it runs:
 *   - every customer page shows a promo ribbon (views/sl/inc/promo_ribbon.php),
 *   - the customer dashboard (web and phone) shows a promo card with a countdown (partials/promo_hero.php),
 *   - the public rate calculator (cotizar.php) quotes the promo price next to the usual price, crossed out,
 *   - a new shipment starts from the promo price per weight unit, with a note for staff.
 *
 * A promo applies to a service (cdb_category, 0 = every service) and a route (origin / destination
 * country, 0 = any). The cut is one of:
 *   percent  value % off the usual price per unit
 *   amount   value off the usual price per unit (never below 0)
 *   price    the price per unit becomes value (only when that is lower than the usual price)
 *
 * Table cdb_promos is created on first use (also migrations/2026_12_18_promos.sql).
 */

require_once __DIR__ . '/ops_db.php';

if (!function_exists('cdp_promoEnsure')) {

    function cdp_promoEnsure(): bool
    {
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        if (cdp_opsTableExists('cdb_promos')) {
            return $ok = true;
        }
        $ok = (bool) cdp_opsDdl(["CREATE TABLE IF NOT EXISTS cdb_promos (
            id INT NOT NULL AUTO_INCREMENT,
            title VARCHAR(120) NOT NULL,
            headline VARCHAR(190) NOT NULL DEFAULT '',
            details TEXT NULL,
            kind VARCHAR(10) NOT NULL DEFAULT 'percent',
            value DECIMAL(12,2) NOT NULL DEFAULT 0,
            category_id INT NOT NULL DEFAULT 0,
            origin_id INT NOT NULL DEFAULT 0,
            destiny_id INT NOT NULL DEFAULT 0,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NOT NULL,
            theme VARCHAR(12) NOT NULL DEFAULT 'sunset',
            code VARCHAR(40) NOT NULL DEFAULT '',
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_live (active, starts_at, ends_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"]);
        return $ok;
    }

    /** Colour themes for the ribbon and card: [label, from, to, ink]. Warm by default so a promo stands out. */
    function cdp_promoThemes(): array
    {
        return [
            'sunset' => ['Sunset (orange)', '#F26B3A', '#E2457B', '#FFFFFF'],
            'gold' => ['Gold', '#F5B323', '#E9822F', '#2A1A00'],
            'ocean' => ['Ocean (blue)', '#2F7FC8', '#5466CF', '#FFFFFF'],
            'forest' => ['Forest (green)', '#16938A', '#2E9466', '#FFFFFF'],
            'berry' => ['Berry (purple)', '#7A4BD6', '#C2418F', '#FFFFFF'],
        ];
    }

    /** Promos running now (newest first). Cached per request. */
    function cdp_promoLive(): array
    {
        static $live = null;
        if ($live !== null) {
            return $live;
        }
        if (!cdp_promoEnsure()) {
            return $live = [];
        }
        $now = cdp_opsNow();
        $live = cdp_opsQ("SELECT * FROM cdb_promos WHERE active = 1 AND starts_at <= :a AND ends_at > :b ORDER BY id DESC", [':a' => $now, ':b' => $now]);
        return $live;
    }

    /** The promo price for a usual price per unit. */
    function cdp_promoPrice($promo, float $perUnit): float
    {
        $v = (float) $promo->value;
        switch ($promo->kind) {
            case 'percent':
                return round(max(0, $perUnit * (1 - min(100, max(0, $v)) / 100)), 2);
            case 'amount':
                return round(max(0, $perUnit - $v), 2);
            case 'price':
                return round(min($perUnit, max(0, $v)), 2);
        }
        return $perUnit;
    }

    /**
     * The best running promo for a route and service: the one giving the lowest price per unit.
     * Returns null or ['promo' => row, 'was' => usual price, 'now' => promo price, 'save' => difference per unit].
     */
    function cdp_promoBest(int $origin, int $destiny, int $category, float $perUnit): ?array
    {
        $best = null;
        foreach (cdp_promoLive() as $p) {
            if ((int) $p->origin_id && (int) $p->origin_id !== $origin) continue;
            if ((int) $p->destiny_id && (int) $p->destiny_id !== $destiny) continue;
            if ((int) $p->category_id && (int) $p->category_id !== $category) continue;
            $now = cdp_promoPrice($p, $perUnit);
            if ($now >= $perUnit) continue;
            if (!$best || $now < $best['now']) {
                $best = ['promo' => $p, 'was' => $perUnit, 'now' => $now, 'save' => round($perUnit - $now, 2)];
            }
        }
        return $best;
    }

    /** "20% off", "$1.50 off per lb", "Now $5.00 per lb". */
    function cdp_promoOffer($promo, string $unit = 'lb', string $symbol = '$'): string
    {
        $v = (float) $promo->value;
        $n = rtrim(rtrim(number_format($v, 2), '0'), '.');
        switch ($promo->kind) {
            case 'percent':
                return $n . '% off';
            case 'amount':
                return $symbol . number_format($v, 2) . ' off per ' . $unit;
            case 'price':
                return 'Now ' . $symbol . number_format($v, 2) . ' per ' . $unit;
        }
        return '';
    }

    /** Where it applies, in words: "Air · United States to Ghana", "Every service and route". */
    function cdp_promoScope($promo): string
    {
        $name = function ($table, $col, $id) {
            if (!$id) return '';
            $r = cdp_opsOne("SELECT $col AS n FROM $table WHERE id = :id", [':id' => (int) $id]);
            return $r ? trim(html_entity_decode((string) $r->n, ENT_QUOTES)) : '';
        };
        $cat = $name('cdb_category', 'name_item', (int) $promo->category_id);
        $from = $name('cdb_countries', 'name', (int) $promo->origin_id);
        $to = $name('cdb_countries', 'name', (int) $promo->destiny_id);
        $route = $from && $to ? $from . ' to ' . $to : ($from ? 'From ' . $from : ($to ? 'To ' . $to : ''));
        $parts = array_filter([$cat, $route]);
        return $parts ? implode(' · ', $parts) : 'Every service and route';
    }

    /**
     * What customer pages need to show a promo: the most recent running promo plus how many others run.
     * Null when none runs. The usual standard price per unit gives an example "was / now".
     */
    function cdp_promoShowcase($core = null): ?array
    {
        $live = cdp_promoLive();
        if (!$live) {
            return null;
        }
        $p = $live[0];
        $themes = cdp_promoThemes();
        $t = $themes[$p->theme] ?? $themes['sunset'];
        $unit = (string) (($core->weight_p ?? '') ?: 'lb');
        $unit = rtrim(strtolower($unit), 's') ?: 'lb';
        $symbol = (string) (($core->for_symbol ?? '') ?: (($core->currency ?? '') === 'USD' || empty($core->currency) ? '$' : $core->currency . ' '));
        $std = (float) ($core->value_weight ?? 0);
        $example = $std > 0 && !(int) $p->origin_id && !(int) $p->destiny_id && !(int) $p->category_id ? ['was' => $std, 'now' => cdp_promoPrice($p, $std)] : null;
        if ($example && $example['now'] >= $example['was']) {
            $example = null;
        }
        return [
            'id' => (int) $p->id,
            'title' => (string) $p->title,
            'headline' => (string) ($p->headline !== '' ? $p->headline : $p->title),
            'details' => (string) ($p->details ?? ''),
            'offer' => cdp_promoOffer($p, $unit, $symbol),
            'scope' => cdp_promoScope($p),
            'code' => (string) $p->code,
            'ends' => (string) $p->ends_at,
            'endsTs' => strtotime((string) $p->ends_at) * 1000,   // for the countdown (server time, so every customer counts to the same moment)
            'endsLabel' => date('j M Y, g:i a', strtotime((string) $p->ends_at)),
            'from' => $t[1], 'to' => $t[2], 'ink' => $t[3],
            'unit' => $unit, 'symbol' => $symbol,
            'example' => $example,
            'more' => count($live) - 1,
        ];
    }

    /** All promos for the admin list, with a state: running, scheduled, ended, off. */
    function cdp_promoAll(): array
    {
        if (!cdp_promoEnsure()) {
            return [];
        }
        $now = cdp_opsNow();
        $rows = cdp_opsQ("SELECT * FROM cdb_promos ORDER BY (ends_at > :n) DESC, starts_at DESC, id DESC LIMIT 200", [':n' => $now]);
        foreach ($rows as $r) {
            $r->state = !(int) $r->active ? 'off' : ($r->starts_at > $now ? 'scheduled' : ($r->ends_at <= $now ? 'ended' : 'running'));
        }
        return $rows;
    }
}
