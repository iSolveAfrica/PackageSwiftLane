<?php
/**
 * Which of the owner's illustrations (assets/swiftlane/cargo) goes with each shipment status.
 * Screens get the *-web.webp copy, 1200 px wide; the full-size original stays beside it: make a new copy when it changes.
 * Every status in cdb_styles has a picture for air and one for sea: the owner's choice saved on Settings ›
 * Status pictures (cdb_sl_settings.cargo_art_map, JSON {"air":{status_id:key},"sea":{…}}), else a default by
 * status id, else by words in the status name, so a status the team adds later ("Accepted by airline") still
 * gets a sensible picture.
 */
require_once __DIR__ . '/sl_view.php';

/** Which pictures belong to air and which to sea: air shipments only ever show air pictures, sea only sea. */
function sl_cargoArtModes(): array
{
    return ['air' => ['air_loading', 'air_flight', 'air_unloading', 'air_ready'], 'sea' => ['packing', 'loading', 'ship', 'yard', 'opened']];
}

/** The pictures of one mode, key => [file, description, short name]. */
function sl_cargoArtOf(bool $sea): array
{
    return array_intersect_key(sl_cargoArt(), array_flip(sl_cargoArtModes()[$sea ? 'sea' : 'air']));
}

/** The pictures: key => [file, description, short name]. */
function sl_cargoArt(): array
{
    return [
        'air_loading'   => ['air-1-loading-web.webp', 'Cargo aircraft on the ground, being loaded', 'Loading the aircraft'],
        'air_flight'    => ['air-2-in-flight-web.webp', 'Cargo aircraft in flight', 'In flight'],
        'air_unloading' => ['air-3-unloading-web.webp', 'Cargo aircraft unloaded, parcels going to the warehouse', 'Unloading / warehouse'],
        'air_ready'     => ['air-4-courier-ready-web.webp', 'Swift Lane courier holding a parcel ready for the customer', 'Ready for the customer'],
        'packing' => ['sea-1-packing-container-web.webp', 'Container being packed', 'Packing'],
        'loading' => ['sea-2-loading-at-port-web.webp', 'Container lifted onto the ship at port', 'Loading at port'],
        'ship'    => ['sea-3-ship-at-sea-web.webp', 'Container ship at sea', 'Ship at sea'],
        'yard'    => ['sea-4-container-yard-web.webp', 'Containers in the port yard', 'Port yard'],
        'opened'  => ['sea-5-container-opened-web.webp', 'Container opened, cargo ready to hand out', 'Opened container'],
    ];
}

/** Default picture for a status (by id for the built-in statuses, by its words for any other). */
function sl_cargoArtDefault(int $statusId, string $name, bool $sea): string
{
    if (!$sea) {
        $air = [
            // booked, received, packing, consolidated, not shipped yet: the aircraft is being loaded
            1 => 'air_loading', 2 => 'air_loading', 10 => 'air_loading', 11 => 'air_loading', 12 => 'air_loading', 13 => 'air_loading', 14 => 'air_loading',
            17 => 'air_loading', 18 => 'air_loading', 19 => 'air_loading', 21 => 'air_loading', 23 => 'air_loading', 25 => 'air_loading',
            // in the air
            3 => 'air_flight',
            // landed: unloading, in the warehouse, sorting, held
            4 => 'air_unloading', 5 => 'air_unloading', 28 => 'air_unloading', 29 => 'air_unloading',
            // ready for pickup, out for delivery, delivered, collected
            6 => 'air_ready', 7 => 'air_ready', 8 => 'air_ready', 15 => 'air_ready', 16 => 'air_ready', 32 => 'air_ready',
        ];
        if (isset($air[$statusId])) return $air[$statusId];
        $n = strtolower($name);
        if (preg_match('/ready|deliver|collect|picked|hand ?out|handed over|available|courier|rider/', $n)) return 'air_ready';
        if (preg_match('/arriv|landed|custom|clear|warehouse|held|hold|sort|unload|distribut/', $n)) return 'air_unloading';
        if (preg_match('/transit|in the air|depart|flight|airborne|en route|on the way/', $n)) return 'air_flight';
        return 'air_loading';
    }
    $byId = [
        // booked, approved, waiting, being received or packed
        1 => 'packing', 2 => 'packing', 10 => 'packing', 11 => 'packing', 12 => 'packing', 14 => 'packing', 17 => 'packing', 18 => 'packing', 19 => 'packing', 21 => 'packing', 23 => 'packing',
        // consolidated / handed to the carrier
        13 => $sea ? 'loading' : 'plane',
        // moving
        3 => $sea ? 'ship' : 'plane',
        // arrived, in the warehouse, held, sorting
        4 => 'yard', 5 => 'yard', 28 => 'yard', 29 => 'yard',
        // not shipped yet: still being packed, not in the port yard
        25 => 'packing',
        // ready, out for delivery, delivered, collected
        6 => 'opened', 7 => 'opened', 8 => 'opened', 15 => 'opened', 16 => 'opened', 32 => 'opened',
    ];
    if (isset($byId[$statusId])) return $byId[$statusId];
    $n = strtolower($name);
    if (preg_match('/airline|accepted|loaded|load|depart|board|flight|vessel|sail|handed to (the )?carrier|manifest/', $n)) return $sea ? 'loading' : 'plane';
    if (preg_match('/transit|in the air|at sea|en route|on the way|shipped/', $n)) return $sea ? 'ship' : 'plane';
    if (preg_match('/arriv|custom|clear|warehouse|port|yard|landed|held|hold|sort/', $n)) return 'yard';
    if (preg_match('/ready|deliver|collect|picked|hand ?out|handed over|available/', $n)) return 'opened';
    return 'packing';
}

/** Saved choices, as stored. */
function sl_cargoArtMap(): array
{
    static $map = null;
    if ($map === null) {
        $raw = function_exists('sl_slSetting') ? sl_slSetting('cargo_art_map', '') : (sl_tableExists('cdb_sl_settings') ? sl_scalar('SELECT setting_value FROM cdb_sl_settings WHERE setting_key = :k', [':k' => 'cargo_art_map'], '') : '');
        $map = json_decode((string) $raw, true) ?: [];
        $map += ['air' => [], 'sea' => []];
    }
    return $map;
}

/** The picture for a status: ['key', 'file' (asset path), 'alt', 'custom' => bool]. */
function sl_cargoArtFor(int $statusId, string $name, bool $sea): array
{
    $art = sl_cargoArtOf($sea);
    $saved = sl_cargoArtMap()[$sea ? 'sea' : 'air'][(string) $statusId] ?? '';
    // 'plane' was the single air picture before there was one per stage: treat it as no choice
    if ($saved === 'plane') $saved = '';
    $key = isset($art[$saved]) ? $saved : sl_cargoArtDefault($statusId, $name, $sea);
    // Cancelled / rejected / returned: the picture is shown greyed out with a "stopped" label, never as if the cargo were moving.
    $stopped = sl_cargoArtStopped($statusId, $name);
    return ['key' => $key, 'file' => 'assets/swiftlane/cargo/' . $art[$key][0], 'alt' => $art[$key][1] . ($stopped ? ' (stopped: ' . $stopped . ')' : ''),
        'custom' => isset($art[$saved]), 'stopped' => $stopped];
}

/** '' while the shipment moves; 'cancelled', 'rejected' or 'returned' when it has stopped. */
function sl_cargoArtStopped(int $statusId, string $name): string
{
    if ($statusId === 21) return 'cancelled';
    if ($statusId === 12) return 'rejected';
    $n = strtolower($name);
    foreach (['cancel' => 'cancelled', 'reject' => 'rejected', 'return' => 'returned', 'void' => 'cancelled'] as $w => $label) {
        if (strpos($n, $w) !== false) return $label;
    }
    return '';
}

/** Every status with its air and sea picture, for the settings page. */
function sl_cargoArtRows(): array
{
    $out = [];
    foreach (sl_rows('SELECT id, mod_style, detail FROM cdb_styles ORDER BY id') as $s) {
        $name = trim(str_replace('_', ' ', (string) $s->mod_style));
        $out[] = ['id' => (int) $s->id, 'name' => $name, 'detail' => trim((string) $s->detail),
            'air' => sl_cargoArtFor((int) $s->id, $name . ' ' . $s->detail, false), 'sea' => sl_cargoArtFor((int) $s->id, $name . ' ' . $s->detail, true)];
    }
    return $out;
}
