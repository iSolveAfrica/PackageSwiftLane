<?php
/** The left list of the Problems pages: a new report, holds, parcels to take back and what is not sent. */
if (!function_exists('rx_probs')) {
    function rx_probs(string $on, array $d): string
    {
        global $user, $core;
        $held = 0;
        foreach ($d['open'] ?? [] as $s) $held += count(rk_heldParcels($s));
        $back = 0;
        foreach (rk_returnData($user, $core)['back'] ?? [] as $b) $back += max(count($b['s']['parcels']), $b['s']['n']);
        $wait = count(array_filter($d['active'] ?? [], fn($s) => !$s['pickup']));
        $p = fn($c, $t) => '<span class="sl-pill ' . $c . '">' . $t . '</span>';
        return '<section class="pn tl rx-lt rx-pr" aria-label="Problems"><div class="rows">' . rx_li('alert', 'New report', 'Something went wrong at a stop', '', 'rider_issue.php', '', 'red', $on === 'issue')
            . rx_li('lock', 'Parcels on hold', $held ? 'Accounts has not cleared them' : 'Accounts has cleared them all', $p($held ? 'overdue' : 'delivered', $held ? $held . ' on hold' : 'None'), 'rider_hold.php', '', 'red', $on === 'hold')
            . rx_li('reply', 'Back to the hub', $back ? 'Parcels still with you' : 'Nothing to take back', $p($back ? 'pending' : 'delivered', $back ? $back . ' with you' : 'None'), 'rider_return.php', '', 'gold', $on === 'return')
            . rx_li('upload', 'Waiting to send', 'What the server has not confirmed', $p($wait ? 'onway' : 'delivered', $wait ? $wait . ' open' : 'None'), 'rider_sync.php', '', 'blue', $on === 'sync')
            . '</div><div class="rx-ds">' . (($c = $d['contacts'][0] ?? null) ? '<div class="rowx"><span class="rx-i gold">' . rx_ic('truck') . '</span><span class="tx"><b>' . h($c['label']) . '</b><small>' . h($c['phone']) . '</small></span><a class="mx-ib rx-o" href="' . h($c['tel']) . '" aria-label="Call ' . h($c['label']) . '">' . rx_ic('phone') . '</a></div>' : '<a class="tbtn wide" href="' . h(sl_route('RiderChat')) . '?f=dispatch">' . rx_ic('message') . 'Message dispatch</a>') . '</div></section>';
    }

    function rx_probTop(string $sub): string
    {
        return sl_tabletTop('Problems', $sub, rx_sos() . '<a class="tbtn pri" href="rider_issue.php">' . rx_ic('plus') . 'Report a problem</a>', sl_route('RiderQueue'));
    }
}
