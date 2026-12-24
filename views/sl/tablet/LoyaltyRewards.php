<?php
/**
 * T-Loyalty: rewards (levels, members, rules, points day by day) and offers (coupons and vouchers). $d = sl_loyaltyData();
 * GET tab=offers, q finds a customer to give points to. Every change goes to ajax/sl/loyalty_ajax.php.
 */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
echo sl_ftCss() . sl_phoneChartCss();
if (!$d['ready']): ?>
<?= sl_tabletTop('Rewards and offers') ?>
<main class="tc"><section class="pn"><div class="none"><i class="ic i-star" aria-hidden="true"></i><b>Rewards</b><span><?= h(sl_notSetUp()) ?></span></div></section></main>
<?php return; endif;
$EP = 'ajax/sl/loyalty_ajax.php';
$s = $d['settings'];
$off = ($_GET['tab'] ?? '') === 'offers';
$q = trim((string) ($_GET['q'] ?? ''));
$running = (int) sl_scalar('SELECT COUNT(*) FROM cdb_rewards WHERE active = 1 AND (ends_at IS NULL OR ends_at >= CURDATE())');
$members = (int) sl_scalar('SELECT COUNT(*) FROM cdb_loyalty_accounts');
$spark = function (string $where): array { // twelve days, the last one today
    $o = [];
    for ($i = 11; $i >= 0; $i--) $o[date('Y-m-d', strtotime("-$i day"))] = 0;
    foreach (sl_rows("SELECT DATE(created_at) AS d, SUM(ABS(points)) AS n FROM cdb_loyalty_events WHERE $where AND created_at >= CURDATE() - INTERVAL 11 DAY GROUP BY d") as $r) if (isset($o[$r->d])) $o[$r->d] = (float) $r->n;
    return array_values($o);
};
$k = array_column($d['kpis'], null, 'l');
$tiles = [
    ['users', 'Members', $k['Members']['v'], 'note' => $k['Members']['s'], 'spark' => $spark("kind = 'earn'")],
    ['star', 'Points given', $k['Points issued']['v'], 'note' => trim((string) array_slice(explode(' · ', (string) $k['Points issued']['s']), -1)[0]), 'spark' => $spark('points > 0')],
    ['user', 'Friends brought', $k['Referrals this month']['v'], 'note' => 'This month', 'spark' => $spark("kind = 'referral'")],
    ['refresh', 'Still shipping', $k['Active (90 d)']['v'], 'note' => 'Members, last 90 days', 'spark' => $spark('1 = 1')],
];
$level = ['standard' => 'Standard', 'silver' => 'Silver', 'gold' => 'Gold', 'corporate' => 'Corporate'];
$cols = "u.id, u.fname, u.lname, u.locker, a.points_balance, a.tier, (SELECT COUNT(*) FROM cdb_referrals r WHERE r.referrer_id = u.id) AS friends";
$ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : []; // staff of one branch see its own customers
$in = !empty($ctx['is_restricted']) ? ' AND u.agency_id = ' . (int) ($ctx['agency_id'] ?? 0) : '';
$rows = $q === ''
    ? sl_rows("SELECT $cols FROM cdb_loyalty_accounts a JOIN cdb_users u ON u.id = a.user_id WHERE 1 = 1$in ORDER BY a.points_balance DESC, u.fname LIMIT 25")
    : sl_rows("SELECT $cols FROM cdb_users u LEFT JOIN cdb_loyalty_accounts a ON a.user_id = u.id WHERE u.userlevel = 1 AND (CONCAT(u.fname, ' ', u.lname) LIKE :q OR u.locker LIKE :q)$in ORDER BY a.points_balance DESC, u.fname LIMIT 25", [':q' => "%$q%"]);
/* a year of days: points given and used */
$days = sl_phoneDayGridDays(); $by = ['Given' => [], 'Used' => []];
foreach (sl_rows("SELECT DATE(created_at) AS d, SUM(GREATEST(points, 0)) AS g, SUM(GREATEST(-points, 0)) AS u FROM cdb_loyalty_events WHERE created_at >= CURDATE() - INTERVAL $days DAY GROUP BY d") as $r) { $by['Given'][$r->d] = (float) $r->g; $by['Used'][$r->d] = (float) $r->u; }
$series = [];
foreach ($by as $name => $x) {
    $v = []; for ($i = $days - 1; $i >= 0; $i--) $v[] = $x[date('Y-m-d', strtotime("-$i day"))] ?? 0;
    if (array_sum($v) > 0) $series[] = [$name, $name === 'Given' ? 1 : 2, $v];
}
$grid = ['icon' => 'star', 'title' => 'Points day by day', 'type' => 'grid', 'series' => $series, 'all' => false];
$form = fn(string $op, string $in, string $go) => '<form class="ft-form ft-pad" data-sl-form data-sl-reload action="' . $EP . '" method="post" autocomplete="off"><input type="hidden" name="op" value="' . $op . '">' . $in . '<button type="submit" class="tbtn pri wide">' . $go . '</button></form>';
$num = 'min="0" step="any" required inputmode="decimal"';
sl_phoneSheet('rules', 'Points and levels', $form('settings', '<div class="ft-two">'
    . sl_ftField('Points by air, for each ' . sl_money(1), 'loyalty_points_air', (string) $s['loyalty_points_air'], $num, 'number') . sl_ftField('Points by sea, for each ' . sl_money(1), 'loyalty_points_sea', (string) $s['loyalty_points_sea'], $num, 'number')
    . sl_ftField('Points for one discount', 'loyalty_redeem_points', (string) $s['loyalty_redeem_points'], $num, 'number') . sl_ftField('Discount', 'loyalty_redeem_value', (string) $s['loyalty_redeem_value'], $num, 'number')
    . sl_ftField('Silver from', 'loyalty_tier_silver', (string) $s['loyalty_tier_silver'], $num, 'number') . sl_ftField('Gold from', 'loyalty_tier_gold', (string) $s['loyalty_tier_gold'], $num, 'number') . '</div>', 'Save'));
sl_phoneSheet('friend', 'Bring a friend', $form('settings', sl_ftField('The friend gets', 'referral_friend_reward', (string) $s['referral_friend_reward'], 'maxlength="190"') . sl_ftField('Points for the customer', 'referral_referrer_points', (string) $s['referral_referrer_points'], $num, 'number'), 'Save'));
foreach ($off ? [] : $rows as $r) { $n = trim($r->fname . ' ' . $r->lname);
    sl_phoneSheet('give' . (int) $r->id, 'Points for ' . $n, $form('award', '<input type="hidden" name="once" value="' . h(cdp_onceToken()) . '"><input type="hidden" name="user_id" value="' . (int) $r->id . '"><span class="ft-mu">Has ' . sl_num($r->points_balance ?? 0) . ' points</span>' . sl_ftField('Points, minus takes away', 'points', '', 'required min="-100000" max="100000" step="1"', 'number') . sl_ftField('Why', 'note', '', 'required maxlength="190"'), 'Save points')); }
sl_phoneSheet('offer', 'New offer', $form('reward_save', '<div class="ft-two">' . sl_ftField('Code', 'code', '', 'required maxlength="40" autocapitalize="characters"') . sl_ftPick('Kind', 'kind', ['coupon' => 'Coupon', 'voucher' => 'Gift voucher', 'birthday' => 'Birthday']) . '</div>' . sl_ftField('Title', 'title', '', 'required maxlength="160"')
    . '<div class="ft-two">' . sl_ftField('Value', 'value_amount', '', 'required min="0" step="0.01" inputmode="decimal"', 'number') . sl_ftPick('Type', 'value_type', ['amount' => 'Amount', 'percent' => 'Percent']) . sl_ftField('Cost in points', 'points_cost', '0', 'min="0" step="1"', 'number') . sl_ftField('Most uses, 0 for no limit', 'max_uses', '0', 'min="0" step="1"', 'number') . sl_ftField('Ends', 'ends_at', '', '', 'date') . '</div>', 'Create offer'));
if ($off) $d['rewards'] = sl_rows('SELECT * FROM cdb_rewards ORDER BY active DESC, id DESC LIMIT 100');
$camp = sl_deskPage('broadcast');
sl_phoneSheet('more', 'More', ($camp !== '' ? sl_phoneSheetRow(['icon' => 'send', 'label' => 'Send a campaign', 'href' => $camp]) : '')
    . '<button type="button" class="mx-row" data-sl-action="' . $EP . '" data-p-op="backfill" data-p-days="30" data-sl-confirm="Give points for shipments delivered in the last 30 days that have none yet?" data-sl-reload><span class="mx-li"><i class="ic i-star" aria-hidden="true"></i></span><span class="mx-rm"><b>Give points for the last 30 days</b></span></button>');
$who = fn($id, $n) => sl_phoneMayOpen(sl_route('CustomerProfile')) ? '<a class="ft-u" style="color:var(--ink)" href="' . h(sl_route('CustomerProfile', ['id' => (int) $id])) . '">' . h($n) . '</a>' : h($n);
?>
<?= sl_tabletTop('Rewards and offers', sl_num($members) . ($members === 1 ? ' member' : ' members') . ' · ' . ($running ? sl_num($running) . ($running === 1 ? ' offer running' : ' offers running') : 'no offer running'),
    '<div class="ft-seg"><a class="' . ($off ? '' : 'on') . '"' . ($off ? '' : ' aria-current="true"') . ' href="loyalty_rewards.php">Rewards</a><a class="' . ($off ? 'on' : '') . '"' . ($off ? ' aria-current="true"' : '') . ' href="loyalty_rewards.php?tab=offers">Offers</a></div>' . sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<button type="button" class="tbtn pri" data-sheet="offer" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New offer</button>') ?>
<main class="tc">
<?php if (!$off): ?><?= sl_tabletTiles($tiles) ?>
<div class="g"><div class="col s7">
<section class="pn pad"><div class="ph"><h2>Levels</h2><button type="button" class="lk" data-sheet="rules" aria-haspopup="dialog">Edit levels</button></div>
<?php $all = array_sum(array_column($d['tiers'], 'n')); if ($all): ?><div class="ft-lv" aria-hidden="true"><?php foreach ($d['tiers'] as $i => $x) if ($x['n']) echo '<i class="l' . $i . '" style="flex:' . (int) $x['n'] . '"></i>'; ?></div><?php endif; ?>
<div class="ft-lvs"><?php $say = ['From the first parcel', 'From ' . sl_num($s['loyalty_tier_silver']) . ' points', 'From ' . sl_num($s['loyalty_tier_gold']) . ' points', 'Set by hand']; foreach ($d['tiers'] as $i => $x): ?><div><span><i class="l<?= $i ?>" aria-hidden="true"></i><?= h(array_values($level)[$i]) ?></span><b><?= sl_num($x['n']) ?></b><small><?= h($say[$i]) ?></small></div><?php endforeach; ?></div></section>
<section class="pn clip" data-tb-part="members"><div class="ph in"><h2>Members</h2><form method="get" action="loyalty_rewards.php" role="search" data-tb-swap class="ft-find"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Name or locker" placeholder="Name or locker" autocomplete="off" enterkeyhint="search"></label></form></div>
<?php if ($rows): ?><table class="tbl"><thead><tr><th>Member</th><th class="n">Points</th><th class="n">Friends</th><th>Level</th><th aria-label="Give points"></th></tr></thead><tbody><?php foreach ($rows as $r): $n = trim($r->fname . ' ' . $r->lname); $i = array_search((string) $r->tier, array_keys($level), true); ?><tr><td><b><?= $who($r->id, $n) ?></b><small class="ft-mu" style="display:block"><?= h($r->locker ?: 'No locker') ?></small></td><td class="n"><?= sl_num($r->points_balance ?? 0) ?></td><td class="n"><?= sl_num($r->friends) ?></td><td><?= $r->tier === null ? '<span class="ft-mu">Not a member yet</span>' : '<span class="ft-le"><i class="l' . (int) $i . '" aria-hidden="true"></i>' . h($level[$r->tier] ?? ucfirst((string) $r->tier)) . '</span>' ?></td><td class="n"><button type="button" class="tbtn" data-sheet="give<?= (int) $r->id ?>" aria-haspopup="dialog" aria-label="Give points to <?= h($n) ?>">Give</button></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><div class="none"><i class="ic i-users" aria-hidden="true"></i><b><?= $q !== '' ? 'Nobody matches' : 'No members yet' ?></b></div><?php endif; ?></section></div>
<div class="col s5"><section class="pn pad"><div class="ph"><h2>How points work</h2></div><div class="ft-tgs" style="padding:0">
<?= sl_mxToggle('Points and levels', $s['loyalty_points_air'] . ' for each ' . sl_money(1) . ' by air, ' . $s['loyalty_points_sea'] . ' by sea', $s['loyalty_enabled'] === '1', $EP, 'loyalty_enabled', ['op' => 'toggle']) ?>
<?= sl_mxToggle('Bring a friend', sl_num($s['referral_referrer_points']) . ' points after the first parcel. Friend gets ' . $s['referral_friend_reward'], $s['referral_enabled'] === '1', $EP, 'referral_enabled', ['op' => 'toggle']) ?></div>
<div class="kv c1"><div><small>Discount</small><b><?= sl_num($s['loyalty_redeem_points']) ?> points for <?= h(sl_money($s['loyalty_redeem_value'])) ?></b></div></div>
<div class="rowx"><button type="button" class="tbtn wide" data-sheet="rules" aria-haspopup="dialog">Edit points</button><button type="button" class="tbtn wide" data-sheet="friend" aria-haspopup="dialog">Edit friends</button></div></section>
<?php if ($series): ?><section class="pn pad"><?= sl_phoneChartHead($grid) . sl_phoneDayGrid($grid) ?></section><?php endif; ?>
<?php if ($d['refs']): ?><section class="pn pad"><div class="ph"><h2>Brought the most friends</h2></div><?php foreach ($d['refs'] as $r): ?><div class="rowx" style="min-height:52px"><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= $who($r['id'], $r['n']) ?></b><small><?= h($r['s']) ?></small></span><b><?= h($r['v']) ?></b></div><?php endforeach; ?></section><?php endif; ?>
<section class="pn pad"><div class="ph"><h2>Latest points</h2></div><?php foreach ($d['events'] as $e): ?><div class="rowx" style="min-height:52px"><span class="gi"><i class="ic i-<?= $e->points > 0 ? 'plus' : 'receipt' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h(trim($e->fname . ' ' . $e->lname)) ?></b><small><?= h(($e->note ?: ucfirst((string) $e->kind)) . ' · ' . sl_ago($e->created_at)) ?></small></span><span class="sl-pill <?= $e->points > 0 ? 'delivered' : 'pending' ?>"><?= $e->points > 0 ? '+' : '' ?><?= sl_num($e->points) ?></span></div><?php endforeach; ?><?php if (!$d['events']): ?><span class="ft-mu">No points given or used yet</span><?php endif; ?></section></div></div>
<?php else: ?><section class="pn clip"><?php if ($d['rewards']): ?><table class="tbl"><thead><tr><th>Code</th><th>Offer</th><th class="n">Value</th><th class="n">Points</th><th class="n">Used</th><th>Ends</th><th>On</th></tr></thead><tbody><?php foreach ($d['rewards'] as $c): ?><tr><td><b class="mono"><?= h($c->code) ?></b></td><td><?= h($c->title) ?></td><td class="n"><?= h($c->value_type === 'percent' ? (float) $c->value_amount . '%' : sl_money($c->value_amount)) ?></td><td class="n"><?= sl_num($c->points_cost) ?></td><td class="n"><?= (int) $c->used_count . ($c->max_uses ? ' of ' . (int) $c->max_uses : '') ?></td><td><?= h($c->ends_at ? sl_date($c->ends_at) : 'No end') ?></td><td><button type="button" class="mx-sw<?= $c->active ? ' on' : '' ?>" role="switch" aria-checked="<?= $c->active ? 'true' : 'false' ?>" aria-label="<?= h($c->code) ?>" data-sl-save="<?= $EP ?>" data-key="active" data-p-op="reward_toggle" data-p-id="<?= (int) $c->id ?>"></button></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><div class="none"><i class="ic i-tag" aria-hidden="true"></i><b>No offers yet</b><button type="button" class="tbtn" data-sheet="offer" aria-haspopup="dialog">New offer</button></div><?php endif; ?></section><?php endif; ?>
</main>
