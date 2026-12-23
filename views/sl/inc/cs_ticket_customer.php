<?php
/**
 * The ticket's customer panel: who they are, how to reach them, their shipments and packages, and their
 * earlier tickets, so an agent answering the chat has everything on one screen.
 * Needs $c (cdp_csCustomer360) and $t (the ticket view array). Included by views/sl/pages/CsTicket.php.
 */
$open = array_values(array_filter($c['tickets'], fn($x) => !in_array($x['status'], ['resolved', 'closed'], true)));
$digits = preg_replace('/\D+/', '', (string) $c['phone']);
$tot = $c['totals'] ?? ['shipments' => count($c['records']), 'packages' => 0, 'tickets' => count($c['tickets']) + 1, 'chats' => 0];
$statusNames = cdp_csStatuses();
?>
<section class="sl-card col g12 tk-cust" aria-label="Customer">
  <div class="row g12"><span class="sl-av lg dark"><?= h(sl_initials($c['name'] ?: '?')) ?></span><div class="grow" style="min-width:0"><div class="fw5 tk-cust-name"><?= h($c['name'] ?: 'Customer') ?></div><div class="mut sm"><?= !empty($c['company']) ? h($c['company']) . ' · ' : '' ?>Customer since <?= h(sl_date($c['since'], 'M Y')) ?><?= $c['locker'] ? ' · locker <b class="mono">' . h($c['locker']) . '</b>' : '' ?></div>
  <?php if ($c['csat_avg'] !== null || (isset($c['active']) && !$c['active'])): ?><div class="row g6 wrap" style="margin-top:4px"><?php if ($c['csat_avg'] !== null): ?><span class="ov-pill ok" title="Average of <?= (int) $c['csat_n'] ?> ratings">Rating <?= h($c['csat_avg']) ?>/5</span><?php endif; ?><?php if (isset($c['active']) && !$c['active']): ?><span class="ov-pill warn">Account inactive</span><?php endif; ?></div><?php endif; ?></div></div>
  <div class="tk-cust-act">
    <?php if ($digits): ?><a class="sl-btn ghost sm" href="tel:+<?= h($digits) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i>Call</a><a class="sl-btn ghost sm" href="https://wa.me/<?= h($digits) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i>WhatsApp</a><?php endif; ?>
    <?php if ($c['email']): ?><a class="sl-btn ghost sm" href="mailto:<?= h($c['email']) ?>?subject=<?= rawurlencode($t['ref'] . ' · ' . $t['subject']) ?>"><i class="ic ic-sm i-mail" aria-hidden="true"></i>E-mail</a><?php endif; ?>
  </div>
  <div class="tk-kv">
    <span>Phone</span><span class="mono"><?= $c['phone'] ? h($c['phone']) : '—' ?></span>
    <span>E-mail</span><span class="tk-ell" title="<?= h($c['email']) ?>"><?= $c['email'] ? h($c['email']) : '—' ?></span>
    <?php if (!empty($c['address'])): ?><span>Address</span><span><?= h($c['address']) ?></span><?php endif; ?>
    <span>Last sign-in</span><span><?= $c['last_login'] && strpos((string) $c['last_login'], '0000') !== 0 ? h(sl_ago($c['last_login'])) : 'Never' ?></span>
    <?php if (!empty($c['signup'])): ?><span>Joined via</span><span><?= h(ucwords(str_replace('_', ' ', $c['signup']))) ?></span><?php endif; ?>
  </div>
  <div class="tk-stats">
    <a href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>"><b><?= (int) $tot['shipments'] ?></b><span>Shipments</span></a>
    <a href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>"><b><?= (int) $tot['packages'] ?></b><span>Packages</span></a>
    <a href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>"><b><?= (int) $tot['tickets'] ?></b><span>Tickets · <?= count($open) + 1 ?> open</span></a>
    <a href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>" class="<?= $c['unpaid_count'] ? 'due' : '' ?>"><b><?= (int) $c['unpaid_count'] ?></b><span>Unpaid</span></a>
  </div>
  <?php if (!empty($c['notes'])): ?><div class="tk-note"><b class="sm">Account notes</b><div class="sm"><?= nl2br(h(mb_strimwidth($c['notes'], 0, 600, '…'))) ?></div></div><?php endif; ?>
  <?php
  $hist = $d['custHistory'] ?? null;
  $tabs = $hist ? array_filter(['shipment' => 'Shipments', 'package' => 'Packages', 'pickup' => 'Pickups', 'activity' => 'Activity'], fn($k) => $k === 'activity' || $k === 'shipment' || !empty($hist[$k]), ARRAY_FILTER_USE_KEY) : [];
  ?>
  <?php if ($hist): ?>
  <div class="tk-hist" data-tk-hist>
    <h3 class="tk-sub">Shipping and activity</h3>
    <div class="tk-htabs" role="tablist" aria-label="Customer records">
      <?php $first = true; foreach ($tabs as $k => $l): ?><button type="button" role="tab" id="tk-htab-<?= h($k) ?>" aria-controls="tk-hp-<?= h($k) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>" data-tk-htab="<?= h($k) ?>"><?= h($l) ?> <em><?= count($hist[$k]) ?></em></button><?php $first = false; endforeach; ?>
    </div>
    <label class="tk-hfind"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Filter: tracking no., status, date" aria-label="Filter the customer's records" data-tk-hfind></label>
    <?php $first = true; foreach ($tabs as $k => $l): ?>
    <div class="tk-hlist" role="tabpanel" id="tk-hp-<?= h($k) ?>" aria-labelledby="tk-htab-<?= h($k) ?>"<?= $first ? '' : ' hidden' ?>>
      <?php if ($k === 'activity'): foreach ($hist['activity'] as $e): ?>
        <div class="tk-act" data-tk-hrow><span class="sl-tile sm"><i class="ic ic-sm i-<?= h($e['icon']) ?>" aria-hidden="true"></i></span><span class="grow col" style="min-width:0"><span class="sm"><?= h($e['text']) ?></span><span class="mut" style="font-size:12.5px"><?= $e['what'] !== '' ? '<span class="mono">' . h($e['what']) . '</span> · ' : '' ?><?= $e['status'] !== '' ? h($e['status']) . ' · ' : '' ?><?= h($e['who']) ?> · <?= h(sl_date($e['at'], 'M j, Y H:i')) ?></span></span></div>
      <?php endforeach; if (!$hist['activity']): ?><span class="mut sm">No activity recorded for this customer yet.</span><?php endif; ?>
      <?php else: foreach ($hist[$k] as $r): ?>
        <a class="tk-rec" data-tk-hrow data-tk-pop href="<?= h($r['url']) ?>"><span class="tk-dot" style="<?= $r['color'] !== '' ? '--dot:' . h($r['color']) : '' ?>" aria-hidden="true"></span><span class="grow col" style="min-width:0"><span class="mono fw5"><?= h($r['ref'] ?: '#' . $r['id']) ?></span><span class="mut tk-ell" style="font-size:13px"><?= $r['status'] !== '' ? h($r['status']) . ' · ' : '' ?><?= h(sl_date($r['date'], 'M j, Y')) ?><?= $r['kg'] ? ' · ' . h(rtrim(rtrim(number_format($r['kg'], 2), '0'), '.')) . ' wt' : '' ?></span></span><span class="col" style="align-items:flex-end;gap:2px"><?php if (isset($r['total'])): ?><span class="sm mono"><?= h(sl_money($r['total'])) ?></span><?php endif; ?><?php if ($r['paid'] !== null): ?><span class="ov-pill <?= $r['paid'] === 'Paid' ? 'ok' : 'warn' ?>"><?= h($r['paid']) ?></span><?php endif; ?></span></a>
      <?php endforeach; if (!$hist[$k]): ?><span class="mut sm">No <?= h(strtolower($l)) ?> yet.</span><?php endif; endif; ?>
    </div>
    <?php $first = false; endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="col g6"><h3 class="tk-sub">Earlier tickets</h3>
    <?php foreach (array_slice($c['tickets'], 0, 6) as $o): $done = in_array($o['status'], ['resolved', 'closed'], true); ?><a class="tk-rec" data-tk-pop href="<?= h(sl_route('CsTicket', ['id' => $o['id']])) ?>"><span class="mono mut sm"><?= h($o['ref']) ?></span><span class="grow tk-ell"><?= h($o['subject']) ?></span><span class="mut sm"><?= h(sl_date($o['created_at'], 'M j')) ?></span><span class="ov-pill <?= $done ? 'ok' : 'warn' ?>"><?= h($statusNames[$o['status']] ?? $o['status']) ?></span></a><?php endforeach; ?>
    <?php if (!$c['tickets']): ?><span class="mut sm">This is their first ticket.</span><?php endif; ?>
  </div>
  <div class="row g8 wrap"><a class="sl-btn sm grow" href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>">Full customer profile <i class="ic ic-sm i-right" aria-hidden="true"></i></a><a class="sl-btn ghost sm" href="<?= h($c['profile_url']) ?>">Edit account</a></div>
</section>
<script>/* customer records tabs and filter */
(function(){var h=document.querySelector('[data-tk-hist]');if(!h)return;
  function rows(){var p=h.querySelector('.tk-hlist:not([hidden])');return p?p.querySelectorAll('[data-tk-hrow]'):[];}
  function filter(){var q=(h.querySelector('[data-tk-hfind]').value||'').toLowerCase().trim();rows().forEach(function(r){r.hidden=q!==''&&r.textContent.toLowerCase().indexOf(q)<0;});}
  h.addEventListener('click',function(e){var b=e.target.closest('[data-tk-htab]');if(!b)return;var k=b.getAttribute('data-tk-htab');
    h.querySelectorAll('[data-tk-htab]').forEach(function(x){x.setAttribute('aria-selected',String(x===b));});
    h.querySelectorAll('.tk-hlist').forEach(function(p){p.hidden=p.id!=='tk-hp-'+k;});filter();});
  h.querySelector('[data-tk-hfind]').addEventListener('input',filter);
})();</script>
