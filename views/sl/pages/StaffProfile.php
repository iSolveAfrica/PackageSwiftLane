<?php
/**
 * StaffProfile: one employee, everything about them. Data: views/sl/data/staff_profile.php.
 * Styles: assets/swiftlane/pages/StaffProfile.css. Tabs use data-sl-tabs; switches post to
 * ajax/sl/staff_access_ajax.php; account actions to ajax/sl/staff_status_ajax.php.
 */
if (!isset($d)) { $d = []; }
$editUrl = ($d['isDriver'] ? 'drivers_edit.php' : 'users_edit.php') . '?user=' . (int) $d['id'];
$num = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
$tab = (string) ($_GET['tab'] ?? 'overview');
$tabs = ['overview' => ['Overview', 'i-grid'], 'performance' => ['Performance', 'i-chart'], 'attendance' => ['Attendance & leave', 'i-calendar']];
if ($d['paySee']) $tabs['pay'] = ['Pay', 'i-dollar'];
if ($d['hrSee']) $tabs['records'] = ['Records', 'i-folder'];
$tabs['access'] = ['Access & security', 'i-shield'];
$tabs['activity'] = ['Activity', 'i-activity'];
global $user;
$spPlatform = isset($user) && $user->cdp_hasPermission('view_system_logs'); // their visits, clicks and heatmaps (activity monitor)
if ($spPlatform) $tabs['platform'] = ['Platform use', 'i-eye'];
if (!isset($tabs[$tab])) $tab = 'overview';
$btnReset = 'border:0;background:none;width:100%;text-align:left;font:inherit;cursor:pointer';
?>
<nav class="sp-crumb" aria-label="Breadcrumb"><a href="<?= sl_route('StaffRoles') ?>">Staff &amp; Roles</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span><?= h($d['name']) ?></span></nav>

<section class="sl-card sp-hero">
  <div class="sp-who">
    <div class="sp-pic"><?php if ($d['avatar'] && strpos($d['avatar'], 'blank') === false): ?><img src="<?= h($d['avatar']) ?>" alt=""><?php else: ?><span><?= h($d['ini']) ?></span><?php endif; ?><i class="sp-dot <?= $d['online'] ? 'on' : '' ?>" title="<?= h($d['seen']) ?>"></i></div>
    <div class="sp-id">
      <div class="sp-nm"><h1><?= h($d['name']) ?></h1><span class="sl-pill <?= h($d['status'][1]) ?>"><?= h($d['status'][0]) ?></span><?php if ($d['self']): ?><span class="sl-pill">You</span><?php endif; ?></div>
      <div class="sp-sub"><?= h($d['title'] ?: $d['role']) ?><?php if ($d['depts']): ?> · <?= h(implode(', ', array_column($d['depts'], 'name'))) ?><?php endif; ?> · <i class="ic ic-sm i-pin" aria-hidden="true"></i><?= h($d['branch']) ?></div>
      <div class="sp-seen"><span class="sp-live <?= $d['online'] ? 'on' : '' ?>"></span><?= h($d['seen']) ?><?php if ($d['where'] !== '' && $d['online']): ?> · on <?= h($d['where']) ?><?php endif; ?></div>
      <div class="sp-contact">
        <?php if ($d['email']): ?><a class="sp-chip" href="mailto:<?= h($d['email']) ?>"><i class="ic ic-sm i-mail" aria-hidden="true"></i><?= h($d['email']) ?></a><?php endif; ?>
        <?php if ($d['phone']): ?><a class="sp-chip" href="tel:<?= h(preg_replace('/[^\d+]/', '', $d['phone'])) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i><?= h($d['phone']) ?></a><a class="sp-chip wa" href="https://wa.me/<?= h(preg_replace('/\D/', '', $d['phone'])) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i>WhatsApp</a><?php endif; ?>
        <span class="sp-chip mut"><i class="ic ic-sm i-at" aria-hidden="true"></i><?= h($d['username']) ?></span>
      </div>
    </div>
  </div>
  <div class="sp-badge">
    <?php if ($d['canAccess']): ?>
    <details data-sl-pop class="sp-bpick"><summary title="Change badge"><?= sl_badgeHtml($d['badge'], $d['role'], 92) ?><span class="sp-bedit"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Change</span></summary>
      <div class="pop sp-bgrid" role="menu"><div class="sp-bh">Badge for <?= h($d['first']) ?><span>Now from: <?= h($d['badge']['source'] ?: 'role pill') ?></span></div>
      <?php foreach ($d['badgeCat'] as $bk => $bl): ?><button type="button" role="menuitem" class="<?= $d['badgeMine'] === $bk ? 'on' : '' ?>" data-sl-action="ajax/sl/staff_access_ajax.php" data-p-op="badge" data-p-scope="user" data-p-id="<?= (int) $d['id'] ?>" data-p-badge="<?= h($bk) ?>" data-sl-reload><img src="assets/swiftlane/badges/<?= h($bk) ?>.webp" alt="" width="44" height="37" loading="lazy"><span><?= h($bl) ?></span></button><?php endforeach; ?>
      <button type="button" role="menuitem" class="sp-auto" data-sl-action="ajax/sl/staff_access_ajax.php" data-p-op="badge" data-p-scope="user" data-p-id="<?= (int) $d['id'] ?>" data-p-badge="" data-sl-reload><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Automatic (department → role → access)</button></div>
    </details>
    <?php else: ?><?= sl_badgeHtml($d['badge'], $d['role'], 92) ?><?php endif; ?>
    <small class="mut"><?= h($d['badge']['label'] ?: $d['role']) ?><?= $d['badge']['source'] ? ' · ' . h($d['badge']['source']) : '' ?></small>
  </div>
  <div class="sp-acts">
    <?php if ($d['canEdit'] || $d['self']): ?><a class="sl-btn" href="<?= h($editUrl) ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit account</a><?php endif; ?>
    <?php if ($d['canPerms']): ?><a class="sl-btn ghost" href="<?= sl_route('StaffPermissions', ['user' => $d['id']]) ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Permissions</a><?php endif; ?>
    <?php if ($d['hasLog']): ?><a class="sl-btn ghost" href="<?= sl_route('StaffActivity', ['id' => $d['id']]) ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i>Day timeline</a><?php endif; ?>
    <?php if ($d['canHr']): ?><a class="sl-btn ghost" href="hrm.php?view=employees&amp;q=<?= urlencode($d['name']) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>HR record</a><?php endif; ?>
    <?php if ($d['canEdit'] && !$d['self'] && $d['managed']): ?>
    <details data-sl-pop class="sp-more"><summary class="sl-btn ghost" aria-label="More actions"><i class="ic ic-sm i-more" aria-hidden="true"></i>More</summary>
      <div class="pop col" role="menu">
        <button class="up-l" role="menuitem" data-sl-action="ajax/sl/staff_status_ajax.php" data-p-op="<?= $d['active'] ? 'suspend' : 'activate' ?>" data-p-id="<?= (int) $d['id'] ?>" data-sl-confirm="<?= $d['active'] ? 'Suspend' : 'Reactivate' ?> <?= h($d['name']) ?>?" data-sl-reload style="<?= $btnReset ?>"><i class="ic ic-sm <?= $d['active'] ? 'i-ban' : 'i-check' ?>" aria-hidden="true"></i><?= $d['active'] ? 'Suspend account' : 'Reactivate account' ?></button>
        <?php if ($d['invited']): ?><button class="up-l" role="menuitem" data-sl-action="ajax/sl/staff_status_ajax.php" data-p-op="reinvite" data-p-id="<?= (int) $d['id'] ?>" style="<?= $btnReset ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Resend invite</button><?php endif; ?>
        <?php if ($d['canViewAs']): ?><a class="up-l" role="menuitem" href="view_as.php?id=<?= (int) $d['id'] ?>" data-sl-confirm="View the app as <?= h($d['name']) ?>? This is recorded."><i class="ic ic-sm i-eye" aria-hidden="true"></i>View the app as <?= h($d['first']) ?></a><?php endif; ?>
        <?php if ($d['canDelete']): ?><button class="up-l out" role="menuitem" data-sl-action="ajax/sl/staff_status_ajax.php" data-p-op="delete" data-p-id="<?= (int) $d['id'] ?>" data-sl-confirm="Delete <?= h($d['name']) ?>'s account permanently?" data-sl-reload style="<?= $btnReset ?>"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete account</button><?php endif; ?>
      </div></details>
    <?php endif; ?>
  </div>
  <dl class="sp-facts">
    <div><dt>Role</dt><dd><?= h($d['role']) ?></dd></div>
    <div><dt>Employee no.</dt><dd class="mono"><?= h($d['empNo'] ?: '—') ?></dd></div>
    <div><dt>With us</dt><dd><?= h($d['tenure'] ?: '—') ?></dd></div>
    <div><dt>Account created</dt><dd><?= h($d['joined']) ?></dd></div>
    <div><dt>Last sign-in</dt><dd><?= h($d['lastLogin']) ?></dd></div>
    <div><dt>Two-step devices</dt><dd><?= (int) $d['devices'] ?: '—' ?></dd></div>
    <div><dt>Sees money</dt><dd><span class="sp-money"><span class="sl-toggle <?= $d['money'] ? 'on' : '' ?>" role="switch" tabindex="0" aria-checked="<?= $d['money'] ? 'true' : 'false' ?>" aria-label="<?= h($d['name']) ?> sees money"<?= $d['canAccess'] && !$d['wild'] ? ' data-sl-save="ajax/sl/staff_access_ajax.php" data-p-op="money" data-p-id="' . (int) $d['id'] . '"' : ' data-static aria-disabled="true"' ?>></span><small><span class="y">Sees amounts</span><span class="n">Hidden</span></small></span></dd></div>
    <div><dt>Access</dt><dd title="actions this person may do"><?= $d['wild'] ? 'Everything' : (int) $d['permCount'] . ' / ' . (int) $d['permTotal'] ?></dd></div>
  </dl>
</section>

<div class="sp-kpis">
  <?php foreach ($d['kpis'] as $k): ?><div class="sp-kpi"><span class="sp-ki"><i class="ic i-<?= h(substr($k['i'], 2)) ?>" aria-hidden="true"></i></span><div class="col"><span class="sp-kl"><?= h($k['l']) ?></span><b class="sp-kv"><?= h((string) $k['v']) ?></b><small><?= h($k['s']) ?></small></div><?php if (isset($k['ring'])): ?><span class="sp-ring" style="--p:<?= min(100, (float) $k['ring']) ?>"></span><?php endif; ?></div><?php endforeach; ?>
</div>

<section class="sp-tabs" data-sl-tabs>
  <div class="sl-tabs sp-tabbar" role="tablist"><?php foreach ($tabs as $k => $t): ?><button type="button" role="tab" class="<?= $k === $tab ? 'on' : '' ?>" aria-selected="<?= $k === $tab ? 'true' : 'false' ?>" data-sl-tab="<?= h($k) ?>" data-sl-tab-url="?user=<?= (int) $d['id'] ?>&amp;tab=<?= h($k) ?>"><i class="ic ic-sm <?= h($t[1]) ?>" aria-hidden="true"></i><?= h($t[0]) ?></button><?php endforeach; ?></div>

  <!-- ================= OVERVIEW ================= -->
  <div data-sl-tabpanel="overview" <?= $tab === 'overview' ? '' : 'hidden' ?>>
    <div class="sp-grid">
      <div class="col g16">
        <section class="sl-card"><div class="sl-ch"><div class="col g4"><h2 class="sl-ct">Last 30 days</h2><span class="mut sm">Bars: actions per day · line: hours active</span></div><span class="sp-legend"><i class="b"></i>Actions <i class="l"></i>Active hours</span></div>
          <svg class="sp-chart" viewBox="0 0 600 160" preserveAspectRatio="none" role="img" aria-label="Actions and active hours per day for 30 days">
            <line x1="0" y1="140" x2="600" y2="140" class="ax"/><line x1="0" y1="75" x2="600" y2="75" class="gd"/><line x1="0" y1="10" x2="600" y2="10" class="gd"/>
            <?php foreach ($d['bars'] as $b): ?><rect x="<?= $b['x'] ?>" y="<?= $b['y'] ?>" width="<?= $b['w'] ?>" height="<?= $b['h'] ?>" rx="2" class="bar<?= $b['wk'] ? ' wk' : '' ?>"><title><?= h($b['t']) ?></title></rect><?php endforeach; ?>
            <?php if ($d['line']): ?><polyline points="<?= h($d['line']) ?>" class="ln"/><?php endif; ?>
          </svg>
          <div class="sp-axis"><span><?= h($d['x0']) ?></span><span>max <?= (int) $d['dmax'] ?> actions · <?= $num($d['amax']) ?> h</span><span><?= h($d['x1']) ?></span></div>
          <h3 class="sp-h3">When <?= h($d['first']) ?> works <small>actions by hour of day</small></h3>
          <div class="sp-hours"><?php foreach ($d['hours'] as $hr): ?><span class="<?= h($hr['c']) ?>" title="<?= h($hr['h']) ?>:00 · <?= (int) $hr['n'] ?> actions"><i style="height:<?= max(4, (int) $hr['p']) ?>%"></i><em><?= (int) $hr['h'] % 3 === 0 ? h($hr['h']) : '' ?></em></span><?php endforeach; ?></div>
        </section>
        <?php if ($d['empInfo']): ?><section class="sl-card"><div class="sl-ch"><h2 class="sl-ct">Employment</h2><?php if ($d['canHr']): ?><a class="sm fw5" href="hrm.php?view=employees&amp;q=<?= urlencode($d['name']) ?>">Open in HR →</a><?php endif; ?></div><dl class="sp-kv"><?php foreach ($d['empInfo'] as $e): ?><div><dt><?= h($e['l']) ?></dt><dd><?= h($e['v']) ?></dd></div><?php endforeach; ?></dl></section>
        <?php elseif ($d['hrReady'] && !$d['hasEmp']): ?><section class="sl-card sp-empty"><i class="ic i-user" aria-hidden="true"></i><div><b>No HR record yet</b><p class="mut sm">Add job title, hire date, salary, bank / MoMo and next of kin in HR &amp; Payroll.</p></div><?php if ($d['canHr']): ?><a class="sl-btn sm" href="hrm.php?view=employees">Open HR</a><?php endif; ?></section><?php endif; ?>
      </div>
      <div class="col g16">
        <section class="sl-card"><h2 class="sl-ct">Insights</h2><ul class="sp-ins"><?php foreach ($d['ins'] as $i): ?><li><span class="sp-ii"><i class="ic ic-sm <?= h($i['i']) ?>" aria-hidden="true"></i></span><div><b><?= h($i['t']) ?></b><small><?= h($i['d']) ?></small></div></li><?php endforeach; ?></ul></section>
        <section class="sl-card"><h2 class="sl-ct">Where the work goes</h2>
          <div class="sp-mix"><div class="sp-donut" style="background:<?= h($d['donut']) ?>"><span><b><?= sl_num($d['actTotal']) ?></b><small>actions</small></span></div>
            <ul class="sp-vl"><li><i style="background:#16a34a"></i>Created<b><?= (int) $d['verbs']['create'] ?></b></li><li><i style="background:#2563eb"></i>Updated<b><?= (int) $d['verbs']['update'] ?></b></li><li><i style="background:#dc2626"></i>Deleted<b><?= (int) $d['verbs']['delete'] ?></b></li><li><i style="background:#a3a3a3"></i>Other<b><?= (int) $d['verbs']['other'] ?></b></li></ul></div>
          <?php foreach ($d['mods'] as $m): ?><div class="sp-bar"><span><?= h($m['n']) ?></span><i><s style="width:<?= (int) $m['w'] ?>%"></s></i><b><?= (int) $m['c'] ?></b></div><?php endforeach; ?>
          <?php if (!$d['mods']): ?><p class="mut sm">No recorded work in the last 30 days.</p><?php endif; ?>
        </section>
        <section class="sl-card"><div class="sl-ch"><h2 class="sl-ct">Latest actions</h2><button type="button" class="sm fw5 sp-link" data-sl-tab-go="activity">See all →</button></div><ul class="sp-feed"><?php foreach (array_slice($d['recent'], 0, 7) as $a): ?><li class="v-<?= h($a['verb']) ?>"><i></i><div><span><?= h($a['text']) ?></span><small><?= h($a['mod']) ?> · <?= h($a['ago']) ?></small></div></li><?php endforeach; ?><?php if (!$d['recent']): ?><li class="mut sm">Nothing recorded yet.</li><?php endif; ?></ul></section>
      </div>
    </div>
  </div>

  <!-- ================= PERFORMANCE ================= -->
  <div data-sl-tabpanel="performance" <?= $tab === 'performance' ? '' : 'hidden' ?>>
    <div class="sp-grid">
      <section class="sl-card"><div class="sl-ch"><div class="col g4"><h2 class="sl-ct"><?= h($d['first']) ?> vs the team</h2><span class="mut sm">Last 30 days · team = <?= (int) $d['teamN'] ?> staff with activity</span></div><a class="sm fw5" href="<?= sl_route('StaffProductivity') ?>?period=30d">Team productivity →</a></div>
        <?php foreach ($d['compare'] as $c): $mx = max(0.01, $c['me'], $c['avg']); ?><div class="sp-cmp"><span class="l"><?= h($c['l']) ?></span><div class="bars"><i class="me" style="width:<?= round($c['me'] / $mx * 100) ?>%"><b><?= $num($c['me']) . h($c['u']) ?></b></i><i class="av" style="width:<?= round($c['avg'] / $mx * 100) ?>%"><b><?= $num($c['avg']) . h($c['u']) ?></b></i></div><?php $cmp = $c['me'] == $c['avg'] ? ['eq', 'Level'] : ($c['me'] > $c['avg'] ? ['up', 'Above'] : ['dn', 'Below']); ?><span class="sp-tag sp-<?= $cmp[0] ?>"><?= $cmp[1] ?></span></div><?php endforeach; ?>
        <?php if (!$d['compare']): ?><p class="mut sm">No activity to compare in the last 30 days.</p><?php else: ?><div class="sp-legend"><i class="b"></i><?= h($d['first']) ?> <i class="g"></i>Team average</div><?php endif; ?>
      </section>
      <div class="col g16">
        <section class="sl-card"><div class="sl-ch"><h2 class="sl-ct">Appraisals</h2><?php if ($d['canHr']): ?><a class="sm fw5" href="hrm.php?view=performance">Performance →</a><?php endif; ?></div>
          <?php foreach ($d['appraisals'] as $a): ?><div class="sp-apr"><div><b><?= h($a['cycle']) ?></b><small><?= h($a['status']) ?><?= $a['rating'] ? ' · ' . h($a['rating']) : '' ?><?= $a['inc'] ? ' · increment ' . h($a['inc']) : '' ?></small></div><?php if ($a['score'] !== null): ?><span class="sp-score" style="--p:<?= min(100, (float) $a['score']) ?>"><b><?= $num($a['score']) ?></b></span><?php endif; ?></div><?php endforeach; ?>
          <?php if (!$d['appraisals']): ?><p class="mut sm">No appraisals yet.</p><?php endif; ?></section>
        <?php if ($d['drv']): ?><section class="sl-card"><h2 class="sl-ct">Deliveries</h2><dl class="sp-kv three"><div><dt>Assigned (all time)</dt><dd><?= sl_num($d['drv']['assigned']) ?></dd></div><div><dt>This month</dt><dd><?= sl_num($d['drv']['month']) ?></dd></div><div><dt>On route now</dt><dd><?= sl_num($d['drv']['onroute']) ?></dd></div></dl></section><?php endif; ?>
        <?php if ($d['me']): ?><section class="sl-card"><h2 class="sl-ct">Work detail</h2><dl class="sp-kv"><div><dt>Check-ins</dt><dd><?= (int) $d['me']['checkins'] ?></dd></div><div><dt>Logins</dt><dd><?= (int) $d['me']['logins'] ?></dd></div><div><dt>Pickups</dt><dd><?= (int) $d['me']['pickups'] ?></dd></div><div><dt>Consolidations</dt><dd><?= (int) $d['me']['consolidations'] ?></dd></div><div><dt>Deletions</dt><dd><?= (int) $d['me']['deletions'] ?></dd></div><div><dt>Idle (reliable days)</dt><dd><?= $d['me']['idle_reliable'] ? sl_spDur((int) $d['me']['idle_seconds']) : '—' ?></dd></div><div><dt>First action</dt><dd><?= h($d['me']['first_at'] ?: '—') ?></dd></div><div><dt>Last action</dt><dd><?= h($d['me']['last_at'] ?: '—') ?></dd></div></dl></section><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ================= ATTENDANCE & LEAVE ================= -->
  <div data-sl-tabpanel="attendance" <?= $tab === 'attendance' ? '' : 'hidden' ?>>
    <div class="sp-grid">
      <section class="sl-card flush"><div class="sl-ch pad"><div class="col g4"><h2 class="sl-ct">Office sign-ins</h2><span class="mut sm">Last 30 days: <?= (int) $d['attSum']['days'] ?> days · <?= sl_spDur((int) $d['attSum']['mins'] * 60) ?> at work · <?= (int) ($d['attSum']['onTime'] ?? 0) ?>% on time<?= $d['attSum']['avgDist'] ? ' · average ' . (int) $d['attSum']['avgDist'] . ' m from the office' : '' ?></span></div><?php if ($d['canHr']): ?><a class="sm fw5" href="hrm.php?view=attendance">Attendance →</a><?php endif; ?></div>
        <div class="sl-tw"><table class="sl-table"><thead><tr><th>Day</th><th>In</th><th>Out</th><th>Time</th><th>Office</th><th>Distance</th></tr></thead><tbody><?php foreach ($d['att'] as $a): ?><tr><td><?= h($a['date']) ?></td><td><?= h($a['in']) ?><?php if ($a['late']): ?> <span class="sl-pill pending">Late</span><?php endif; ?></td><td><?= h($a['out']) ?><?php if ($a['why']): ?><small class="mut"> · <?= h($a['why']) ?></small><?php endif; ?></td><td class="mono"><?= h($a['mins']) ?></td><td><?= h($a['branch']) ?></td><td class="mono"><?= h($a['dist']) ?></td></tr><?php endforeach; ?><?php if (!$d['att']): ?><tr><td colspan="6"><div class="sl-empty">No office sign-ins recorded.</div></td></tr><?php endif; ?></tbody></table></div></section>
      <div class="col g16">
        <section class="sl-card"><div class="sl-ch"><h2 class="sl-ct">Leave balances <?= date('Y') ?></h2><?php if ($d['canHr']): ?><a class="sm fw5" href="hrm.php?view=leave">Leave →</a><?php endif; ?></div>
          <?php foreach ($d['leave'] as $l): ?><div class="sp-lv"><div class="row between"><b><?= h($l['name']) ?></b><span><b><?= $num($l['balance']) ?></b> <small class="mut">of <?= $num($l['entitlement'] + $l['adjustments']) ?> days left</small></span></div><i><s style="width:<?= (int) $l['pct'] ?>%"></s></i><small class="mut"><?= $num($l['taken']) ?> taken · <?= $num($l['pending']) ?> pending<?= $l['paid'] ? '' : ' · unpaid' ?></small></div><?php endforeach; ?>
          <?php if (!$d['leave']): ?><p class="mut sm"><?= $d['hrSee'] ? 'No leave types apply yet.' : 'Leave is visible to HR and to ' . h($d['first']) . '.' ?></p><?php endif; ?></section>
        <section class="sl-card"><h2 class="sl-ct">Leave requests</h2><ul class="sp-list"><?php foreach ($d['leaveReq'] as $r): ?><li><div><b><?= h($r['type']) ?></b><small><?= h($r['when']) ?> · <?= h($r['days']) ?> days<?= $r['reason'] ? ' · ' . h($r['reason']) : '' ?></small></div><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['status']) ?></span></li><?php endforeach; ?><?php if (!$d['leaveReq']): ?><li class="mut sm">No leave requests.</li><?php endif; ?></ul></section>
      </div>
    </div>
  </div>

  <?php if ($d['paySee']): ?>
  <!-- ================= PAY ================= -->
  <div data-sl-tabpanel="pay" <?= $tab === 'pay' ? '' : 'hidden' ?>>
    <div class="sp-grid">
      <section class="sl-card flush"><div class="sl-ch pad"><div class="col g4"><h2 class="sl-ct">Payslips</h2><span class="mut sm">Latest 12 runs</span></div><a class="sm fw5" href="hrm.php?view=payroll">Payroll →</a></div>
        <div class="sl-tw"><table class="sl-table"><thead><tr><th>Period</th><th class="num">Gross</th><th class="num">PAYE</th><th class="num">SSNIT</th><th class="num">Other</th><th class="num">Net</th><th>Run</th><th>Paid</th></tr></thead><tbody><?php foreach ($d['slips'] as $s): ?><tr><td><?= h($s['period']) ?><?php if ($s['hours']): ?><small class="mut"> · <?= h($s['hours']) ?></small><?php endif; ?></td><td class="num mono"><?= h($s['gross']) ?></td><td class="num mono"><?= h($s['paye']) ?></td><td class="num mono"><?= h($s['ssnit']) ?></td><td class="num mono"><?= h($s['ded']) ?></td><td class="num mono fw5"><?= h($s['net']) ?></td><td><?= h($s['run']) ?></td><td><?= h($s['paid']) ?></td></tr><?php endforeach; ?><?php if (!$d['slips']): ?><tr><td colspan="8"><div class="sl-empty">No payslips yet.</div></td></tr><?php endif; ?></tbody></table></div></section>
      <div class="col g16">
        <section class="sl-card"><h2 class="sl-ct">Current pay</h2><?php if ($d['salary']): ?><dl class="sp-kv"><div><dt>Pay type</dt><dd><?= h($d['salary']['type']) ?></dd></div><div><dt>Basic (monthly)</dt><dd class="mono"><?= h($d['salary']['basic']) ?></dd></div><div><dt>Hourly rate</dt><dd class="mono"><?= h($d['salary']['hourly']) ?></dd></div><div><dt>Daily rate</dt><dd class="mono"><?= h($d['salary']['daily']) ?></dd></div></dl><?php else: ?><p class="mut sm">Salary details are hidden for you.</p><?php endif; ?>
          <?php if ($d['netLine']): ?><h3 class="sp-h3">Net pay trend</h3><svg class="sp-spark" viewBox="0 0 300 76" preserveAspectRatio="none"><polyline points="<?= h($d['netLine']) ?>"/></svg><?php endif; ?></section>
        <section class="sl-card"><h2 class="sl-ct">Loans &amp; advances</h2><ul class="sp-list"><?php foreach ($d['loans'] as $l): ?><li><div><b><?= h(ucfirst((string) ($l->kind ?? 'Loan'))) ?></b><small><?= h(hr_money((int) ($l->principal ?? 0))) ?> · <?= h(ucfirst((string) ($l->status ?? ''))) ?></small></div><span class="mono"><?= h(hr_money((int) ($l->balance ?? 0))) ?></span></li><?php endforeach; ?><?php if (!$d['loans']): ?><li class="mut sm">No loans or advances.</li><?php endif; ?></ul></section>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($d['hrSee']): ?>
  <!-- ================= RECORDS ================= -->
  <div data-sl-tabpanel="records" <?= $tab === 'records' ? '' : 'hidden' ?>>
    <div class="sp-grid even">
      <section class="sl-card"><h2 class="sl-ct">Documents</h2><ul class="sp-list"><?php foreach ($d['docs'] as $x): ?><li><div><b><?= h($x['title']) ?></b><small><?= h($x['type']) ?> · expires <?= h($x['exp']) ?></small></div><span class="sl-pill <?= h($x['cls']) ?>"><?= h($x['state']) ?></span></li><?php endforeach; ?><?php if (!$d['docs']): ?><li class="mut sm">No documents uploaded.</li><?php endif; ?></ul></section>
      <section class="sl-card"><h2 class="sl-ct">Training</h2><ul class="sp-list"><?php foreach ($d['training'] as $x): ?><li><div><b><?= h($x['title']) ?></b><small><?= h($x['when']) ?><?= $x['cert'] ? ' · certificate to ' . h($x['cert']) : '' ?></small></div><span class="sl-pill"><?= h($x['status']) ?></span></li><?php endforeach; ?><?php if (!$d['training']): ?><li class="mut sm">No training recorded.</li><?php endif; ?></ul></section>
      <?php if ($d['cases']): ?><section class="sl-card"><h2 class="sl-ct">Cases</h2><ul class="sp-list"><?php foreach ($d['cases'] as $x): ?><li><div><b><?= h($x['title']) ?></b><small><?= h($x['kind']) ?> · <?= h($x['sev']) ?> · <?= h($x['when']) ?></small></div><span class="sl-pill"><?= h($x['status']) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
      <section class="sl-card"><h2 class="sl-ct">Employment history</h2><ul class="sp-tl"><?php foreach ($d['history'] as $x): ?><li><i></i><div><b><?= h($x['kind']) ?></b><small><?= h($x['when']) ?> · <?= h($x['change']) ?></small><?php if ($x['note']): ?><small class="mut"><?= h($x['note']) ?></small><?php endif; ?></div></li><?php endforeach; ?><?php if (!$d['history']): ?><li class="mut sm">No changes recorded.</li><?php endif; ?></ul></section>
    </div>
  </div>
  <?php endif; ?>

  <!-- ================= ACCESS ================= -->
  <div data-sl-tabpanel="access" <?= $tab === 'access' ? '' : 'hidden' ?>>
    <div class="sp-grid">
      <section class="sl-card"><div class="sl-ch"><div class="col g4"><h2 class="sl-ct">What <?= h($d['first']) ?> may do</h2><span class="mut sm"><?= $d['wild'] ? 'Super admin: every action in every module' : (int) $d['permCount'] . ' of ' . (int) $d['permTotal'] . ' actions · role, departments and personal changes combined' ?></span></div><?php if ($d['canPerms']): ?><a class="sl-btn sm ghost" href="<?= sl_route('StaffPermissions', ['user' => $d['id']]) ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Change</a><?php endif; ?></div>
        <div class="sp-mods"><?php foreach ($d['byModule'] as $m): $p = $m['all'] ? round($m['on'] / $m['all'] * 100) : 0; ?><div class="sp-bar"><span title="<?= h(sl_permModuleInfo($m['n'])[1]) ?>"><?= h(sl_permModuleInfo($m['n'])[0]) ?></span><i><s style="width:<?= $p ?>%" class="<?= $p === 100 ? 'full' : ($p === 0 ? '' : 'part') ?>"></s></i><b><?= (int) $m['on'] ?>/<?= (int) $m['all'] ?></b></div><?php endforeach; ?></div>
        <a class="sm fw5" href="permission_catalogue.php?user=<?= (int) $d['id'] ?>">See every action, one by one →</a>
      </section>
      <div class="col g16">
        <section class="sl-card"><h2 class="sl-ct">Personal changes</h2><p class="mut sm">Allowed or removed for <?= h($d['first']) ?> only, on top of the role.</p><ul class="sp-list"><?php foreach ($d['overrides'] as $o): ?><li><div><b><?= h($o['name']) ?></b><small class="mono"><?= h($o['code']) ?></small></div><span class="sl-pill <?= $o['on'] ? 'delivered' : 'pending' ?>"><?= $o['on'] ? 'Allowed' : 'Removed' ?></span></li><?php endforeach; ?><?php if (!$d['overrides']): ?><li class="mut sm">None: access comes from the role<?= $d['depts'] ? ' and departments' : '' ?>.</li><?php endif; ?></ul></section>
        <section class="sl-card"><h2 class="sl-ct">Sign-ins</h2><dl class="sp-kv"><div><dt>Last sign-in</dt><dd><?= h($d['lastLogin']) ?></dd></div><div><dt>From IP</dt><dd class="mono"><?= h($d['lastIp'] ?: '—') ?></dd></div><div><dt>Password changed</dt><dd><?= h($d['pwChanged']) ?></dd></div><div><dt>Trusted devices</dt><dd><?= (int) $d['devices'] ?></dd></div></dl>
          <ul class="sp-list"><?php foreach ($d['logins'] as $l): ?><li><div><b><?= $l['ok'] ? 'Signed in' : 'Failed sign-in' ?></b><small><?= h($l['at']) ?> · <?= h($l['dev']) ?> · <?= h($l['ip']) ?></small></div><span class="sl-pill <?= $l['ok'] ? 'delivered' : 'pending' ?>"><?= $l['ok'] ? 'OK' : 'Failed' ?></span></li><?php endforeach; ?></ul></section>
      </div>
    </div>
  </div>

  <!-- ================= ACTIVITY ================= -->
  <?php if ($spPlatform): ?><div data-sl-tabpanel="platform" <?= $tab === 'platform' ? '' : 'hidden' ?>><?php $paUser = (int) $d['id']; $paName = $d['name']; include __DIR__ . '/partials/person_activity.php'; ?></div><?php endif; ?>
  <div data-sl-tabpanel="activity" <?= $tab === 'activity' ? '' : 'hidden' ?>>
    <section class="sl-card"><div class="sl-ch"><div class="col g4"><h2 class="sl-ct">Everything <?= h($d['first']) ?> did lately</h2><span class="mut sm">Latest 40 actions (page views and background refreshes left out)</span></div><?php if ($d['hasLog']): ?><a class="sl-btn sm ghost" href="<?= sl_route('StaffActivity', ['id' => $d['id']]) ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i>Day timeline</a><?php endif; ?></div>
      <ul class="sp-feed big"><?php foreach ($d['recent'] as $a): ?><li class="v-<?= h($a['verb']) ?>"><i></i><div><span><?= h($a['text']) ?><?php if ($a['ref'] !== ''): ?> <b class="mono"><?= h($a['ref']) ?></b><?php endif; ?><?php if (!$a['ok']): ?> <span class="sl-pill pending">Failed</span><?php endif; ?></span><small><?= h($a['mod']) ?> · <?= h($a['at']) ?></small></div></li><?php endforeach; ?><?php if (!$d['recent']): ?><li class="mut sm">Nothing recorded yet.</li><?php endif; ?></ul></section>
  </div>
</section>
<?php if ($d['notes'] !== '' && ($d['canEdit'] || $d['self'])): ?><section class="sl-card sp-notes"><h2 class="sl-ct"><i class="ic ic-sm i-note" aria-hidden="true"></i>Notes</h2><p><?= nl2br(h($d['notes'])) ?></p></section><?php endif; ?>
<script>document.addEventListener('click', function (e) { var g = e.target.closest('[data-sl-tab-go]'); if (!g) return; var t = document.querySelector('[data-sl-tab="' + g.getAttribute('data-sl-tab-go') + '"]'); if (t) { t.click(); t.scrollIntoView({ behavior: 'smooth', block: 'start' }); } });</script>
