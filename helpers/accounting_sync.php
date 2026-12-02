<?php
/** Queue source changes in the caller's transaction. Posting is handled by the accounting worker. */
function acc_queueSource(PDO $db,int $cid,int $sid): void
{
    static $available=null;
    if ($available===null) {
        $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='cdb_acc_sync_queue'");
        $available=(int)$q->fetchColumn()>0;
    }
    if (!$available) return;
    $q=$db->prepare('INSERT INTO cdb_acc_sync_queue(consolidate_id,sender_id,actor,updated_at)
        VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE actor=VALUES(actor),updated_at=NOW(),last_error=NULL');
    if (!$q || !$q->execute([$cid,$sid,(int)($_SESSION['userid']??0)])) throw new RuntimeException('Could not queue the accounting source change.');
    // Post after the source request has committed; failures remain in the durable queue.
    static $scheduled=[];
    $connection=spl_object_id($db);
    if (PHP_SAPI!=='cli' && !isset($scheduled[$connection])) {
        $scheduled[$connection]=true;
        register_shutdown_function(function () use ($db) {
            if ($db->inTransaction()) return;
            try { acc_processQueue($db); }
            catch (Throwable $e) { error_log('Accounting queue worker: '.$e->getMessage()); }
        });
    }
}

function acc_processQueue(PDO $db,int $limit=25): array
{
    if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO) return [];
    require_once __DIR__.'/accounting.php';
    if (!acc_ready($db) || !(int)$db->query('SELECT auto_sync FROM cdb_acc_settings WHERE id=1')->fetchColumn()) return [];
    $rows=$db->query('SELECT consolidate_id,sender_id FROM cdb_acc_sync_queue ORDER BY last_error IS NOT NULL,updated_at LIMIT '.max(1,min(100,$limit)))->fetchAll(PDO::FETCH_ASSOC);
    $errors=[];
    foreach ($rows as $row) {
        $service=new SwiftAccounting($db,0);
        try {
            $service->transaction(function () use ($service,$row) {
                $event=$service->query('SELECT * FROM cdb_acc_sync_queue WHERE consolidate_id=? AND sender_id=? FOR UPDATE',
                    [$row['consolidate_id'],$row['sender_id']])->fetch(PDO::FETCH_ASSOC);
                if (!$event) return;
                $service->actor=(int)$event['actor'];
                $service->syncSources((int)$event['consolidate_id'],(int)$event['sender_id']);
                $service->query('DELETE FROM cdb_acc_sync_queue WHERE consolidate_id=? AND sender_id=?',[$event['consolidate_id'],$event['sender_id']]);
            });
        } catch (Throwable $e) {
            error_log('Accounting source synchronization: '.$e->getMessage());
            $message=($e instanceof DomainException || $e instanceof InvalidArgumentException)?$e->getMessage():'Synchronization failed. Review the server log.';
            $service->query('UPDATE cdb_acc_sync_queue SET last_error=? WHERE consolidate_id=? AND sender_id=?',
                [$message,$row['consolidate_id'],$row['sender_id']]);
            $errors[]=$message;
        }
    }
    return array_values(array_unique($errors));
}
