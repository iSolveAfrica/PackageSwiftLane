<?php
/**
 * T-Bin: what was deleted, came back or is gone, and the chosen entry beside it. Data, rights and POST actions of recycle_bin.php
 * (helpers/recycle_bin.php); names, icons and dates: views/sl/phone/_bin.php; restoring: dataJs/sl/phone/recycle_bin.js.
 */
require_once __DIR__ . '/_mg.php';
array_push($slPhone['scripts'], 'dataJs/sl/phone/recycle_bin.js', 'dataJs/sl/tablet/manage.js');
require CDP_ROOT . '/views/sl/phone/_bin.php';
$sel = preg_replace('~[^A-Za-z0-9_.-]~', '', (string) ($_GET['sel'] ?? ''));
$r = null;
foreach ($list['rows'] as $x) if ($x['batch_id'] === $sel) $r = $x;
$r = $r ?? ($list['rows'][0] ?? null);
$ic = fn(array $x) => $k === 'purged' ? 'trash' : ($k === 'restored' ? 'reply' : $icon($x['main_table']));
$by = fn(array $x) => $k === 'binned' ? [$x['deleted_by_name'], $x['deleted_at']] : ($k === 'restored' ? [$x['restored_by_name'], $x['restored_at']] : [$x['purged_by_name'], $x['purged_at']]);
$chips = [];
foreach (['binned' => 'In the bin', 'restored' => 'Restored', 'purged' => 'Gone'] as $s => $l) $chips[] = [$l, $url(['status' => $s]), $s === $k, (int) $st[$s]];
$more_ = $r ? $back($r) : '';
$line = ($more_ !== '' ? 'Comes back with ' . $more_ . '.' : 'It comes back as it was.');
$facts = [];
if ($r) {
    // plain facts of the main record; sums, numbers of other tables and secrets stay out
    $say = ['order_no' => 'Number', 'fname' => 'First name', 'lname' => 'Last name', 'name' => 'Name', 'username' => 'Username', 'email' => 'Email', 'phone' => 'Phone', 'locker' => 'Locker', 'title' => 'Title', 'subject' => 'Subject', 'total_weight' => 'Weight', 'order_date' => 'Day', 'tracking' => 'Number', 'address' => 'Address', 'city' => 'City', 'zone_name' => 'Area', 'status' => 'Status', 'note' => 'Note', 'notes' => 'Note', 'description' => 'About'];
    foreach (rb_batchDetail($user, $r['batch_id'], $k) as $x) if ($x['table'] === $r['main_table'] && is_array($x['data'])) {
        foreach ($say as $f_ => $l) { $v = $x['data'][$f_] ?? null; if ($v === null || is_array($v) || trim((string) $v) === '' || isset($facts[$l]) || (in_array($f_, ['status'], true) && is_numeric($v))) continue; $facts[$l] = [$l, $f_ === 'total_weight' ? rtrim(rtrim(number_format((float) $v, 2), '0'), '.') . ' ' . ($core->weight_p ?? 'lb') : ($f_ === 'order_date' ? sl_date($v, 'j M Y') : ($f_ === 'status' ? ucfirst(str_replace('_', ' ', trim((string) $v))) : mb_strimwidth(trim(strip_tags((string) $v)), 0, 120, '…')))]; }
        break;
    }
}
$can = $k === 'binned' && $r && ($d['canRestore'] || $d['canPurge']);
if ($k === 'binned' && $d['canRestore']) sl_phoneSheet('binrow', 'Restore', '<div class="v2-shb"><p data-rb-text></p><div class="mx-btns"><button type="button" class="mx-btn" data-rb-restore><i class="ic ic-sm i-reply" aria-hidden="true"></i><span>Restore</span></button><button type="button" class="mx-btn sec" data-sheet-close>Not now</button></div></div>');
?>
<?= mg_css() ?>
<?= mg_top('Bin', $st['binned'] ? sl_num($st['binned']) . ' deleted' : 'Empty', '') ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="Deleted records" data-tb-part="list"><div class="top"><?= mg_search('recycle_bin.php', 'Number, name or who deleted it', $f['q'], ['status' => $k]) ?><?= mg_chips($chips, 'Which records') ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($list['rows'] as $x) { [$w, $t] = $by($x); echo mg_row($ic($x), $name($x), ucfirst($who($w)) . ($k === 'purged' && $x['purge_reason'] ? ', ' . $x['purge_reason'] : ''), ['href' => sl_url(['sel' => $x['batch_id'], 'status' => $k]), 'attrs' => 'data-tb-swap', 'tone' => 'plain', 'on' => $r && $x['batch_id'] === $r['batch_id'], 'right' => '<span class="rt">' . h($when($t)) . '</span>']); }
if (!$list['rows']) echo $f['q'] !== '' ? mg_none('search', 'Nothing found') : mg_none(['binned' => 'trash', 'restored' => 'reply', 'purged' => 'check'][$k], ['binned' => 'The bin is empty', 'restored' => 'Nothing restored yet', 'purged' => 'Nothing deleted for good'][$k]); ?></div><?= sl_tabletPager((int) $list['total'], (int) $list['per'], (int) $list['page']) ?></section>
<section class="pn clip mg-sp" aria-label="The record" data-tb-part="detail"><?php if ($r): ?><div class="mg-h"><?= mg_up() ?><span class="gi plain"><i class="ic i-<?= h($ic($r)) ?>" aria-hidden="true"></i></span><div style="flex:1;min-width:0"><h2><?= h($name($r)) ?></h2><small><?= h(preg_replace('/^Hr /', 'HR ', (string) $r['type'])) ?></small></div><span class="sl-pill <?= ['binned' => 'pending', 'restored' => 'delivered', 'purged' => 'plain'][$k] ?>"><?= ['binned' => 'In the bin', 'restored' => 'Restored', 'purged' => 'Gone'][$k] ?></span></div>
<div class="mg-body"><div class="mg-c mg-bin"><div><?= mg_kv([['Deleted by', trim((string) $r['deleted_by_name']) !== '' && stripos((string) $r['deleted_by_name'], 'database:') !== 0 ? $r['deleted_by_name'] : 'The system'], ['When', $when($r['deleted_at'])], ['Why', $r['reason'] ?: 'No reason given'], $k === 'restored' ? ['Restored by', $r['restored_by_name'] . ', ' . $when($r['restored_at'])] : null, $k === 'purged' ? ['Gone for good', $when($r['purged_at'])] : null]) ?>
<?php if ($facts): ?><h3 class="mg-t">What it was</h3><div><?php foreach ($facts as [$l, $v]): ?><div class="mg-line"><span><?= h($l) ?></span><b><?= h($v) ?></b></div><?php endforeach; ?></div><?php endif; ?></div>
<div><h3 class="mg-t"><?= $k === 'binned' ? 'Comes back with it' : 'Went with it' ?></h3><div class="mg-tree"><?php $o = ''; foreach ($r['parts'] as $p) { $n = $p['n'] - ($p['table'] === $r['main_table'] ? 1 : 0); if ($n > 0) $o .= mg_row($icon($p['table']), $n . ' ' . (strpos($l = $names[$p['table']] ?? $p['label'], 'Mr.') === 0 ? $plural($l, $n) : lcfirst($plural($l, $n))), '', ['tone' => 'plain']); } echo $o ?: mg_row('check', 'Nothing else', '', ['tone' => 'plain']); ?></div></div></div></div>
<?php if ($can): ?><div class="mg-act"><?php if ($d['canPurge']): ?><a class="tbtn bad" href="recycle_bin.php?purge=<?= h(rawurlencode($r['batch_id'])) ?>" data-tb-pane>Delete for good</a><?php endif; ?><?php if ($d['canRestore']): ?><button type="button" class="tbtn pri" style="flex:1" data-rb="<?= h($r['batch_id']) ?>" data-rb-name="Restore <?= h($name($r)) ?>?" data-rb-line="<?= h($line) ?>" aria-haspopup="dialog"><i class="ic i-reply" aria-hidden="true"></i>Restore</button><?php endif; ?></div><?php elseif ($k === 'binned'): ?><div class="mg-act"><span class="mg-dim">You can look, but not restore. Ask an administrator.</span></div><?php endif; ?>
<?php else: ?><?= mg_none('trash', 'Nothing chosen') ?><?php endif; ?></section>
</div></main>
