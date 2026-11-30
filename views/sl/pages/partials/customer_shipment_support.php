<?php
// Included after the existing parcel scope check. Support rechecks ownership independently.
if(!sl_userIs('client'))return;
$entityType=$cwEntityType??'shipment';$entityId=(int)($d['id']??0);$uid=(int)$_SESSION['userid'];
require_once CDP_ROOT.'/helpers/support.php';
$entity=cdp_csEntity($entityType,$entityId);if(!$entity||(int)$entity['owner']!==$uid)return;
$cases=[];
if(sl_tableExists('cdb_cs_links')&&sl_tableExists('cdb_cs_tickets'))$cases=sl_rows('SELECT t.id,t.public_ref,t.subject,t.status,t.updated_at FROM cdb_cs_links l JOIN cdb_cs_tickets t ON t.id=l.ticket_id WHERE l.entity_type=:type AND l.entity_id=:entity AND t.customer_id=:u AND t.is_internal=0 ORDER BY t.updated_at DESC LIMIT 10',[':type'=>$entityType,':entity'=>$entityId,':u'=>$uid]);
?>
<section class="sl-card col g12"><div class="row between wrap g8"><h2 class="sl-ct">Help with this parcel</h2><a class="sl-btn ghost" href="support.php?about=<?= h($entityType.':'.$entityId) ?>">Ask about <?= h($entity['ref']) ?></a></div><p class="mut">Send a message or attach documents to a support request linked to this parcel.</p>
<?php foreach($cases as $case):?><a class="row between wrap g8" href="support.php?t=<?= (int)$case->id ?>"><span><?= h($case->public_ref.' · '.$case->subject) ?></span><span class="sl-pill"><?= h(str_replace('_',' ',$case->status)) ?></span><small><?= h(sl_date($case->updated_at,'M j, H:i')) ?></small></a><?php endforeach;?><?php if(!$cases):?><p class="mut sm">No linked support requests yet.</p><?php endif;?></section>
