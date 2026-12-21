<?php
/**
 * Recycle Bin (recycle_bin.php). Engine: helpers/recycle_bin.php · script: dataJs/sl/recycle_bin.js
 * Tabs: In the bin / Restored / Permanently deleted (entries grouped per deleting action) and the Deletion log
 * (every delete, cancellation, restore and permanent deletion, append-only).
 */
$f = $d['f'];
$st = $d['stats'];
$hl = $d['health'];
$tabs = [
    ['k' => 'binned', 'label' => 'In the bin', 'n' => $st['binned']],
    ['k' => 'restored', 'label' => 'Restored', 'n' => $st['restored']],
    ['k' => 'purged', 'label' => 'Permanently deleted', 'n' => $st['purged']],
];
$events = ['' => 'All events', 'deleted' => 'Deleted', 'cancelled' => 'Cancelled', 'restored' => 'Restored', 'purged' => 'Permanently deleted'];
$evBadge = ['deleted' => 'warn', 'cancelled' => 'plain', 'restored' => 'ok', 'purged' => 'bad'];
$inBin = $d['tab'] === 'bin' && $f['status'] === 'binned';
?>
<div class="sl-head">
  <div><h1 class="sl-title">Recycle Bin</h1><p class="sl-lede">Everything deleted waits here until it is restored or deleted permanently<?= $d['canPurge'] ? '' : ' by an administrator' ?></p></div>
  <div class="row g8 wrap">
    <?php if ($d['isAdminRank']): ?><button type="button" class="sl-btn ghost" data-sl-action="recycle_bin.php" data-p-op="sync" title="Install or refresh the database triggers that copy deleted rows here"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Check capture</button><?php endif; ?>
  </div>
</div>

<?php if ($hl['tables'] > 0 && $hl['covered'] < $hl['tables']): ?>
<div class="sl-banner <?= $hl['covered'] === 0 ? 'warn' : 'info' ?>"><i class="ic ic-sm i-alert" aria-hidden="true"></i><div><?= (int) $hl['covered'] ?> of <?= (int) $hl['tables'] ?> tables are captured by the database. Deletes from the other <?= (int) ($hl['tables'] - $hl['covered']) ?> are copied here by the application instead, which covers the app's own screens but not direct database changes. <?= $d['isAdminRank'] ? 'Use “Check capture”, or ask the database administrator to grant the TRIGGER privilege (docs/RECYCLE_BIN.md).' : 'An administrator can fix this from this page.' ?></div></div>
<?php endif; ?>

<div class="grid cols4">
  <div class="sl-card sl-metric"><div class="sl-ml"><span>In the bin</span></div><div class="sl-mv"><?= sl_num($st['binned']) ?></div><div class="mut sm"><?= sl_num($st['binned_rows']) ?> row<?= $st['binned_rows'] === 1 ? '' : 's' ?><?= $st['oldest'] ? ' · oldest ' . h(sl_date($st['oldest'])) : '' ?></div></div>
  <div class="sl-card sl-metric"><div class="sl-ml"><span>Deleted, last 30 days</span></div><div class="sl-mv"><?= sl_num($st['deleted_30']) ?></div><div class="mut sm">recorded deletions</div></div>
  <div class="sl-card sl-metric"><div class="sl-ml"><span>Cancelled, last 30 days</span></div><div class="sl-mv"><?= sl_num($st['cancelled_30']) ?></div><div class="mut sm">shipments, pickups and more</div></div>
  <div class="sl-card sl-metric"><div class="sl-ml"><span>Restored</span></div><div class="sl-mv"><?= sl_num($st['restored']) ?></div><div class="mut sm"><?= sl_num($st['purged']) ?> deleted permanently</div></div>
</div>

<nav class="sl-tabs rb-tabs" aria-label="Recycle bin views">
  <?php foreach ($tabs as $t): ?><a class="<?= $d['tab'] === 'bin' && $f['status'] === $t['k'] ? 'on' : '' ?>" href="<?= h(sl_url(['tab' => 'bin', 'status' => $t['k'], 'page' => null, 'event' => null])) ?>"><?= h($t['label']) ?> <span class="mut">(<?= sl_num($t['n']) ?>)</span></a><?php endforeach; ?>
  <a class="<?= $d['tab'] === 'log' ? 'on' : '' ?>" href="<?= h(sl_url(['tab' => 'log', 'status' => null, 'page' => null, 'table' => null])) ?>">Deletion log</a>
</nav>

<?php if ($d['tab'] === 'bin'): $L = $d['list']; ?>
<section class="sl-card flush">
  <form method="get" class="row wrap g12 rb-filters">
    <input type="hidden" name="tab" value="bin"><input type="hidden" name="status" value="<?= h($f['status']) ?>">
    <div class="sl-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" value="<?= h($f['q']) ?>" aria-label="Search the bin" placeholder="Search number, name or who deleted it"></div>
    <label class="sl-sel native rb-w"><select name="table" aria-label="Record type" onchange="this.form.submit()"><option value="">All record types</option><?php foreach ($d['tables'] as $t => $lbl): ?><option value="<?= h($t) ?>" <?= $f['table'] === $t ? 'selected' : '' ?>><?= h($lbl) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label>
    <label class="sl-field rb-date"><span class="sl-lab">From</span><input class="sl-in" type="date" name="from" value="<?= h($f['from']) ?>"></label>
    <label class="sl-field rb-date"><span class="sl-lab">To</span><input class="sl-in" type="date" name="to" value="<?= h($f['to']) ?>"></label>
    <button class="sl-btn ghost" type="submit">Filter</button>
  </form>
  <?php if ($inBin && ($d['canRestore'] || $d['canPurge'])): ?>
  <div class="row wrap g8 rb-bulk" id="rb-bulk" hidden>
    <span class="sm" id="rb-bulk-n">0 selected</span>
    <?php if ($d['canRestore']): ?><button type="button" class="sl-btn ghost sm" data-rb-bulk="restore"><i class="ic ic-sm i-reply" aria-hidden="true"></i>Restore selected</button><?php endif; ?>
    <?php if ($d['canPurge']): ?><button type="button" class="sl-btn ghost sm rb-danger" data-rb-bulk="purge"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete selected permanently</button><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="sl-tw"><table class="sl-table rb-table">
    <thead><tr>
      <?php if ($inBin): ?><th class="rb-ck"><input type="checkbox" id="rb-all" aria-label="Select all on this page"></th><?php endif; ?>
      <th>Record</th><th>Deleted by</th><th>When</th>
      <?php if ($f['status'] === 'restored'): ?><th>Restored</th><?php elseif ($f['status'] === 'purged'): ?><th>Permanently deleted</th><?php endif; ?>
      <th class="rb-actions"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($L['rows'] as $r):
        $others = array_values(array_filter($r['parts'], function ($p) use ($r) { return $p['table'] !== $r['main_table']; }));
        $more = max(0, (int) $r['n'] - 1);
        $where = trim(preg_replace('~\?.*$~', '', basename((string) $r['deleted_uri'])));
    ?>
      <tr data-rb-batch="<?= h($r['batch_id']) ?>">
        <?php if ($inBin): ?><td class="rb-ck"><input type="checkbox" class="rb-pick" value="<?= h($r['batch_id']) ?>" aria-label="Select <?= h($r['type'] . ' ' . $r['label']) ?>"></td><?php endif; ?>
        <td><div class="col">
          <span class="row g8 wrap"><span class="sl-badge plain"><?= h($r['type']) ?></span><span class="mono"><?= h($r['label']) ?></span></span>
          <?php if ($more > 0): ?><span class="mut sm" title="<?= h(implode(', ', array_map(function ($p) { return $p['n'] . ' × ' . $p['label']; }, $r['parts']))) ?>">with <?= (int) $more ?> related row<?= $more === 1 ? '' : 's' ?><?= $others ? ': ' . h(implode(', ', array_map(function ($p) { return mb_strtolower($p['label']); }, $others))) : '' ?></span><?php endif; ?>
          <?php if ($r['reason']): ?><span class="mut sm">Reason: <?= h($r['reason']) ?></span><?php endif; ?>
        </div></td>
        <td><?= h($r['deleted_by_name'] ?: 'Unknown') ?><div class="mut sm mono" title="<?= h((string) $r['deleted_uri']) ?>"><?= h(trim(($r['deleted_ip'] ?: '') . ($where !== '' ? ' · ' . $where : ''), ' ·')) ?></div></td>
        <td class="sm"><span title="<?= h($r['deleted_at']) ?>"><?= h(sl_date($r['deleted_at'], 'M j, Y H:i')) ?></span><div class="mut sm"><?= h(sl_ago($r['deleted_at'])) ?></div></td>
        <?php if ($f['status'] === 'restored'): ?><td class="sm"><?= h($r['restored_by_name'] ?: '') ?><div class="mut sm"><?= h(sl_date($r['restored_at'], 'M j, Y H:i')) ?></div></td>
        <?php elseif ($f['status'] === 'purged'): ?><td class="sm"><?= h($r['purged_by_name'] ?: '') ?><div class="mut sm"><?= h(sl_date($r['purged_at'], 'M j, Y H:i')) ?></div><?php if ($r['purge_reason']): ?><div class="mut sm">Reason: <?= h($r['purge_reason']) ?></div><?php endif; ?></td>
        <?php endif; ?>
        <td><span class="row g4 rb-act">
          <?php if ($f['status'] !== 'purged'): ?><button type="button" class="sl-ib sm" data-rb-view="<?= h($r['batch_id']) ?>" data-rb-status="<?= h($r['status']) ?>" data-rb-title="<?= h($r['type'] . ' ' . $r['label']) ?>" aria-label="View <?= h($r['type'] . ' ' . $r['label']) ?>" title="View the deleted data"><i class="ic ic-sm i-eye" aria-hidden="true"></i></button><?php endif; ?>
          <?php if ($inBin && $d['canRestore']): ?><button type="button" class="sl-btn ghost sm" data-sl-action="recycle_bin.php" data-p-op="restore" data-p-batch="<?= h($r['batch_id']) ?>" data-sl-confirm="Restore <?= h($r['type'] . ' ' . $r['label']) ?><?= $more ? ' and its ' . (int) $more . ' related rows' : '' ?>?" data-sl-reload><i class="ic ic-sm i-reply" aria-hidden="true"></i>Restore</button><?php endif; ?>
          <?php if ($inBin && $d['canPurge']): ?><button type="button" class="sl-ib sm rb-danger" aria-label="Delete <?= h($r['type'] . ' ' . $r['label']) ?> permanently" title="Delete permanently" data-rb-purge="<?= h($r['batch_id']) ?>" data-rb-title="<?= h($r['type'] . ' ' . $r['label']) ?>"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button><?php endif; ?>
        </span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$L['rows']): ?><tr><td colspan="<?= $inBin ? 5 : 5 ?>"><div class="sl-empty"><span class="sl-tile"><i class="ic i-trash" aria-hidden="true"></i></span><?= $f['status'] === 'binned' ? 'The bin is empty.' : 'Nothing here yet.' ?></div></td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= sl_pager((int) ($L['page'] ?? 1), (int) ($L['per'] ?? 25), (int) $L['total'], 'entries') ?>
</section>

<?php else: $G = $d['log']; ?>
<section class="sl-card flush">
  <form method="get" class="row wrap g12 rb-filters">
    <input type="hidden" name="tab" value="log">
    <div class="sl-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" value="<?= h($f['q']) ?>" aria-label="Search the deletion log" placeholder="Search number, name, person or reason"></div>
    <label class="sl-sel native rb-w"><select name="event" aria-label="Event" onchange="this.form.submit()"><?php foreach ($events as $k => $lbl): ?><option value="<?= h($k) ?>" <?= $f['event'] === $k ? 'selected' : '' ?>><?= h($lbl) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label>
    <label class="sl-field rb-date"><span class="sl-lab">From</span><input class="sl-in" type="date" name="from" value="<?= h($f['from']) ?>"></label>
    <label class="sl-field rb-date"><span class="sl-lab">To</span><input class="sl-in" type="date" name="to" value="<?= h($f['to']) ?>"></label>
    <button class="sl-btn ghost" type="submit">Filter</button>
  </form>
  <div class="sl-tw"><table class="sl-table rb-log">
    <thead><tr><th>Time</th><th>Event</th><th>What</th><th>Who</th><th>Reason</th></tr></thead>
    <tbody>
    <?php foreach ($G['rows'] as $r): ?>
      <tr>
        <td class="mono sm"><?= h(sl_date($r['created_at'], 'M j, Y H:i')) ?></td>
        <td><span class="sl-badge <?= h($evBadge[$r['event']] ?? 'plain') ?>"><?= h($events[$r['event']] ?? ucfirst($r['event'])) ?></span></td>
        <td><div class="col"><span><?= h($r['summary'] ?: trim(rb_tableLabel((string) $r['entity_type']) . ' ' . $r['entity_label'])) ?></span><?php if ((int) $r['rows_count'] > 1): ?><span class="mut sm"><?= (int) $r['rows_count'] ?> rows</span><?php endif; ?><?php if ($r['endpoint']): ?><span class="mut sm mono"><?= h(basename((string) $r['endpoint'])) ?></span><?php endif; ?></div></td>
        <td><?= h($r['actor_name'] ?: 'System') ?><?php if ($r['role_name']): ?><div class="mut sm"><?= h($r['role_name']) ?></div><?php endif; ?><?php if ($r['ip']): ?><div class="mut sm mono"><?= h($r['ip']) ?></div><?php endif; ?></td>
        <td class="sm"><?= h($r['reason'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$G['rows']): ?><tr><td colspan="5"><div class="sl-empty"><span class="sl-tile"><i class="ic i-clock" aria-hidden="true"></i></span>No deletions or cancellations recorded for this filter.</div></td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?= sl_pager((int) ($G['page'] ?? 1), (int) ($G['per'] ?? 50), (int) $G['total'], 'events') ?>
</section>
<?php endif; ?>

<div class="sl-dialog" id="rb-view" hidden><div class="sl-modal rb-modal" role="dialog" aria-labelledby="rb-view-h">
  <div class="row g8"><h2 class="sl-ct grow" id="rb-view-h">Deleted record</h2><button type="button" class="sl-ib sm" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
  <p class="mut sm">A copy of every row this action removed, exactly as it was.</p>
  <div id="rb-view-body" class="rb-view-body"><div class="sl-skeleton" style="height:120px"></div></div>
</div></div>

<?php if ($d['canPurge']): ?>
<div class="sl-dialog" id="rb-purge" hidden><form class="sl-modal rb-modal" id="rb-purge-form" role="dialog" aria-labelledby="rb-purge-h">
  <div class="row g10"><span class="sl-tile rb-tile-danger"><i class="ic i-trash" aria-hidden="true"></i></span><div class="col grow"><h2 class="sl-ct" id="rb-purge-h">Delete permanently?</h2><span class="mut sm" id="rb-purge-what"></span></div></div>
  <p class="sm">The saved copy is erased and cannot be brought back. A record of what it was, who deleted it and who erased it stays in the deletion log.</p>
  <label class="sl-field"><span class="sl-lab">Reason</span><input class="sl-in" name="reason" id="rb-purge-reason" maxlength="500" required placeholder="Why it must go for good"></label>
  <label class="sl-field"><span class="sl-lab">Type DELETE to confirm</span><input class="sl-in" name="confirm" id="rb-purge-confirm" autocomplete="off" required></label>
  <div class="row g8"><button type="submit" class="sl-btn rb-danger-btn"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete permanently</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>
</form></div>
<?php endif; ?>
