<?php
/**
 * Campaign monitor: delivery receipts, "seen" tracking, pause / resume and
 * the data behind the campaign page (campaigns.php?id=, views/sl/pages/CampaignMonitor.php).
 *
 * What a campaign message goes through, per channel:
 *   queued -> sent (the provider accepted it) -> delivered -> seen -> clicked
 *   WhatsApp   delivered and seen come from the provider's receipts
 *              (webhooks/whatsapp.php: Meta Cloud "statuses", UltraMsg "message_ack"),
 *              matched on the provider message id stored on the outbox row.
 *   E-mail     seen = the open pixel, clicked = a tracked link (msg_track.php,
 *              helpers/message_tracking.php). Mail servers send no delivery receipt:
 *              "delivered" for e-mail means accepted by the mail server.
 *   SMS        sent = accepted by the SMS network. Handsets send no read receipt.
 *   In-app     seen = the customer opened the notification in the app
 *              (cdb_notifications_users.notification_read).
 *
 * Schema (added once, idempotent; also migrations/2026_12_18_campaign_monitor.sql):
 *   cdb_comm_outbox      + provider_id, delivered_at, read_at, clicked_at
 *   cdb_comm_campaigns   + throttle_per_min, paused_at, finished_at
 *   cdb_comm_inapp_sent  in-app notices posted by a campaign (campaign_id, user_id, notification_id)
 * Outbox status 'held' = a queued campaign message while its campaign is paused.
 */

require_once __DIR__ . '/ops_db.php';
require_once __DIR__ . '/comms.php';

if (!function_exists('cdp_cmpiEnsure')) {

    define('CDP_CMPI_SCHEMA', '1');

    /** Add the monitor's columns and table once. */
    function cdp_cmpiEnsure()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        if (!cdp_commEnsureTables()) {
            return $ready = false;
        }
        if (cdp_opsSetting('comms', 'monitor_schema', '') === CDP_CMPI_SCHEMA) {
            return $ready = true;
        }
        $ddl = [];
        foreach (['provider_id' => 'VARCHAR(120) NULL', 'delivered_at' => 'DATETIME NULL', 'read_at' => 'DATETIME NULL', 'clicked_at' => 'DATETIME NULL'] as $c => $def) {
            if (!cdp_opsColumnExists('cdb_comm_outbox', $c)) {
                $ddl[] = "ALTER TABLE cdb_comm_outbox ADD COLUMN $c $def";
            }
        }
        foreach (['throttle_per_min' => 'INT NULL', 'paused_at' => 'DATETIME NULL', 'finished_at' => 'DATETIME NULL'] as $c => $def) {
            if (!cdp_opsColumnExists('cdb_comm_campaigns', $c)) {
                $ddl[] = "ALTER TABLE cdb_comm_campaigns ADD COLUMN $c $def";
            }
        }
        if (!cdp_opsOne("SELECT 1 x FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND INDEX_NAME = 'idx_provider'")) {
            $ddl[] = "ALTER TABLE cdb_comm_outbox ADD KEY idx_provider (provider_id)";
        }
        $ddl[] = "CREATE TABLE IF NOT EXISTS cdb_comm_inapp_sent (
            id BIGINT NOT NULL AUTO_INCREMENT, campaign_id INT NOT NULL, user_id INT NOT NULL, notification_id INT NOT NULL, created_at DATETIME NOT NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_cmp_user (campaign_id, user_id), KEY idx_notification (notification_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        $ok = cdp_opsDdl($ddl);
        if ($ok) {
            cdp_opsSettingSet('comms', 'monitor_schema', CDP_CMPI_SCHEMA, 0);
        }
        return $ready = $ok;
    }

    // -----------------------------------------------------------------------
    // Receipts
    // -----------------------------------------------------------------------

    /** Order of the receipt states, so an older receipt never moves a message backwards. */
    function cdp_cmpiStateRank($s)
    {
        return ['failed' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4, 'played' => 4][(string) $s] ?? 0;
    }

    /**
     * Record a provider receipt for the message with this provider id.
     * $state: sent | delivered | read | played | failed. $at: unix time (default now).
     * Returns the number of outbox rows changed (0 when the id is not ours).
     */
    function cdp_cmpiReceipt($providerId, $state, $at = null, $error = '')
    {
        $providerId = trim((string) $providerId);
        $state = strtolower(trim((string) $state));
        if ($providerId === '' || !cdp_cmpiStateRank($state) || !cdp_cmpiEnsure()) {
            return 0;
        }
        $t = date('Y-m-d H:i:s', $at ? (int) $at : time());
        $b = [':p' => mb_substr($providerId, 0, 120), ':t' => $t];
        if ($state === 'read' || $state === 'played') {
            $r = cdp_opsX("UPDATE cdb_comm_outbox SET read_at = COALESCE(read_at, :t), delivered_at = COALESCE(delivered_at, :t2) WHERE provider_id = :p", $b + [':t2' => $t]);
        } elseif ($state === 'delivered') {
            $r = cdp_opsX("UPDATE cdb_comm_outbox SET delivered_at = COALESCE(delivered_at, :t) WHERE provider_id = :p", $b);
        } elseif ($state === 'failed') {
            // A message the network could not deliver after it was accepted.
            $r = cdp_opsX("UPDATE cdb_comm_outbox SET status = 'failed', last_error = :e WHERE provider_id = :p AND delivered_at IS NULL AND read_at IS NULL",
                [':p' => $b[':p'], ':e' => mb_substr($error !== '' ? $error : 'Not delivered (provider receipt)', 0, 250)]);
        } else {
            return 0;   // 'sent' is already known from the send itself
        }
        return (int) ($r['rows'] ?? 0);
    }

    /**
     * Receipts inside a WhatsApp webhook body: Meta Cloud API "statuses" and
     * UltraMsg "message_ack" events. Returns the number of receipts applied.
     */
    function cdp_cmpiWebhookReceipts(array $j)
    {
        $n = 0;
        foreach ((array) ($j['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $ch) {
                foreach ((array) ($ch['value']['statuses'] ?? []) as $s) {
                    $err = '';
                    if (!empty($s['errors'][0])) {
                        $e = $s['errors'][0];
                        $err = trim((string) ($e['title'] ?? '') . ' ' . (string) ($e['error_data']['details'] ?? ''));
                    }
                    $n += cdp_cmpiReceipt((string) ($s['id'] ?? ''), (string) ($s['status'] ?? ''), isset($s['timestamp']) ? (int) $s['timestamp'] : null, $err) > 0 ? 1 : 0;
                }
            }
        }
        if (isset($j['event_type'], $j['data']) && is_array($j['data']) && in_array($j['event_type'], ['message_ack', 'ack'], true)) {
            $d = $j['data'];
            $map = [-1 => 'failed', 1 => 'sent', 2 => 'delivered', 3 => 'read', 4 => 'played'];
            $ack = $d['ack'] ?? '';
            $state = is_numeric($ack) ? ($map[(int) $ack] ?? '') : (['server' => 'sent', 'device' => 'delivered', 'delivered' => 'delivered', 'read' => 'read', 'viewed' => 'read', 'played' => 'played', 'error' => 'failed', 'failed' => 'failed'][strtolower((string) $ack)] ?? '');
            $id = $d['id'] ?? '';
            $id = is_array($id) ? (string) ($id['_serialized'] ?? ($id['id'] ?? '')) : (string) $id;
            $ids = array_unique(array_filter([$id, preg_replace('/^.*_/', '', $id)]));
            foreach ($ids as $pid) {
                if (cdp_cmpiReceipt($pid, $state) > 0) {
                    $n++;
                    break;
                }
            }
        }
        return $n;
    }

    /** E-mail open / click of a campaign message (called by msg_track.php). */
    function cdp_cmpiStampEmail($batch, $to, $event)
    {
        if (!preg_match('/^campaign-(\d+)$/', (string) $batch, $m) || !cdp_cmpiEnsure()) {
            return;
        }
        $b = [':c' => (int) $m[1], ':to' => strtolower(trim((string) $to)), ':t' => cdp_opsNow()];
        $set = $event === 'click' ? 'clicked_at = COALESCE(clicked_at, :t), read_at = COALESCE(read_at, :t2), delivered_at = COALESCE(delivered_at, :t3)'
            : 'read_at = COALESCE(read_at, :t), delivered_at = COALESCE(delivered_at, :t3)';
        $b[':t3'] = $b[':t'];
        if ($event === 'click') {
            $b[':t2'] = $b[':t'];
        }
        cdp_opsX("UPDATE cdb_comm_outbox SET $set WHERE campaign_id = :c AND channel = 'email' AND LOWER(recipient_to) = :to", $b);
    }

    /** Remember the in-app notice a campaign posted, so "seen" can be read later. */
    function cdp_cmpiInAppSent($campaignId, $userId, $notificationId)
    {
        if ($campaignId > 0 && $notificationId > 0 && cdp_cmpiEnsure()) {
            cdp_opsX("INSERT IGNORE INTO cdb_comm_inapp_sent (campaign_id, user_id, notification_id, created_at) VALUES (:c, :u, :n, :t)",
                [':c' => (int) $campaignId, ':u' => (int) $userId, ':n' => (int) $notificationId, ':t' => cdp_opsNow()]);
        }
    }

    // -----------------------------------------------------------------------
    // Pause, resume, throttle
    // -----------------------------------------------------------------------

    /** Pause a campaign that is sending: no new batch is queued and waiting messages are held. */
    function cdp_cmpiPause($id)
    {
        cdp_cmpiEnsure();
        $r = cdp_opsX("UPDATE cdb_comm_campaigns SET status = 'paused', paused_at = :t, updated_at = :t2 WHERE id = :id AND (status IN ('sending','launching')
                         OR (status = 'sent' AND EXISTS (SELECT 1 FROM cdb_comm_outbox o WHERE o.campaign_id = :id2 AND o.status = 'queued')))",
            [':t' => cdp_opsNow(), ':t2' => cdp_opsNow(), ':id' => (int) $id, ':id2' => (int) $id]);
        if ($r['rows'] !== 1) {
            return ['ok' => false, 'error' => 'Only a campaign that is sending can be paused.'];
        }
        $h = cdp_opsX("UPDATE cdb_comm_outbox SET status = 'held' WHERE campaign_id = :id AND status = 'queued'", [':id' => (int) $id]);
        return ['ok' => true, 'held' => (int) $h['rows']];
    }

    /** Resume a paused campaign: held messages go out again (spaced by the throttle) and queueing continues. */
    function cdp_cmpiResume($id)
    {
        $c = cdp_opsOne("SELECT id, throttle_per_min FROM cdb_comm_campaigns WHERE id = :id AND status = 'paused'", [':id' => (int) $id]);
        if (!$c) {
            return ['ok' => false, 'error' => 'This campaign is not paused.'];
        }
        $r = cdp_opsX("UPDATE cdb_comm_campaigns SET status = 'sending', paused_at = NULL, updated_at = :t WHERE id = :id AND status = 'paused'", [':t' => cdp_opsNow(), ':id' => (int) $id]);
        if ($r['rows'] !== 1) {
            return ['ok' => false, 'error' => 'This campaign is not paused.'];
        }
        $per = (int) $c->throttle_per_min;
        $start = max(time(), (int) cdp_commQuietUntil());
        if ($per > 0) {
            $i = 0;
            foreach (cdp_opsQ("SELECT id FROM cdb_comm_outbox WHERE campaign_id = :id AND status = 'held' ORDER BY id", [':id' => (int) $id]) as $row) {
                cdp_opsX("UPDATE cdb_comm_outbox SET status = 'queued', send_after = :sa WHERE id = :o AND status = 'held'",
                    [':sa' => date('Y-m-d H:i:s', $start + intdiv($i++, $per) * 60), ':o' => (int) $row->id]);
            }
            $n = $i;
        } else {
            $x = cdp_opsX("UPDATE cdb_comm_outbox SET status = 'queued', send_after = :sa WHERE campaign_id = :id AND status = 'held'", [':sa' => date('Y-m-d H:i:s', $start), ':id' => (int) $id]);
            $n = (int) $x['rows'];
        }
        return ['ok' => true, 'released' => $n];
    }

    /** Save the per-minute limit of a campaign (0 / empty = as fast as the worker goes). */
    function cdp_cmpiSetThrottle($id, $perMin)
    {
        if (!cdp_cmpiEnsure()) {
            return;
        }
        $perMin = max(0, min(5000, (int) $perMin));
        cdp_opsX("UPDATE cdb_comm_campaigns SET throttle_per_min = :p WHERE id = :id", [':p' => $perMin ?: null, ':id' => (int) $id]);
    }

    /**
     * Send-time slots for one batch: the n-th recipient of the campaign goes
     * out floor(n / per minute) minutes after it started (never inside quiet hours).
     * Returns a function that hands out the next slot (unix time).
     */
    function cdp_cmpiSlotter($row)
    {
        $per = (int) ($row->throttle_per_min ?? 0);
        $quiet = (int) cdp_commQuietUntil();
        if ($per <= 0) {
            return function () use ($quiet) { return $quiet; };
        }
        $n = (int) ($row->queued_count ?? 0);
        $base = max(strtotime((string) ($row->launched_at ?: cdp_opsNow())) ?: time(), $quiet);
        return function () use (&$n, $per, $base, $quiet) {
            return max($quiet, $base + intdiv($n++, $per) * 60);
        };
    }

    // -----------------------------------------------------------------------
    // The campaign page
    // -----------------------------------------------------------------------

    /** Channel labels and what "delivered" / "seen" mean on each. */
    function cdp_cmpiChannelInfo()
    {
        return [
            'whatsapp' => ['label' => 'WhatsApp', 'delivered' => 'Delivered', 'seen' => 'Read', 'note' => 'Delivered and read come from WhatsApp\'s own ticks.'],
            'sms' => ['label' => 'SMS', 'delivered' => 'Delivered', 'seen' => '', 'note' => 'Phones send no read receipt for SMS: sent means the network accepted it.'],
            'email' => ['label' => 'E-mail', 'delivered' => 'Accepted', 'seen' => 'Opened', 'note' => 'Opened is counted when the e-mail\'s images load; clicks are exact.'],
            'inapp' => ['label' => 'In-app', 'delivered' => 'Posted', 'seen' => 'Seen', 'note' => 'Seen when the customer opens the notification in the app.'],
        ];
    }

    /** Recipient states for the filter of the recipient list. */
    function cdp_cmpiStates()
    {
        return ['waiting' => 'Waiting', 'held' => 'Paused', 'sent' => 'Sent', 'delivered' => 'Delivered', 'seen' => 'Seen', 'clicked' => 'Clicked', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];
    }

    /** SQL condition of a recipient state on the outbox (alias o). */
    function cdp_cmpiStateSql($state)
    {
        switch ($state) {
            case 'waiting': return "o.status IN ('queued','sending')";
            case 'held': return "o.status = 'held'";
            case 'sent': return "o.status = 'sent' AND o.delivered_at IS NULL AND o.read_at IS NULL";
            case 'delivered': return "o.status = 'sent' AND o.delivered_at IS NOT NULL AND o.read_at IS NULL";
            case 'seen': return "o.read_at IS NOT NULL AND o.clicked_at IS NULL";
            case 'clicked': return "o.clicked_at IS NOT NULL";
            case 'failed': return "o.status = 'failed'";
            case 'cancelled': return "o.status = 'cancelled'";
        }
        return '1=1';
    }

    /** The state word of one outbox row. */
    function cdp_cmpiRowState($o)
    {
        if (!empty($o->clicked_at)) return 'clicked';
        if (!empty($o->read_at)) return 'seen';
        if ((string) $o->status === 'sent') return !empty($o->delivered_at) ? 'delivered' : 'sent';
        if ((string) $o->status === 'held') return 'held';
        if (in_array((string) $o->status, ['queued', 'sending'], true)) return 'waiting';
        return (string) $o->status;
    }

    /** Percent, rounded, never divided by zero. */
    function cdp_cmpiPct($a, $b)
    {
        return $b > 0 ? (int) round($a / $b * 100) : 0;
    }

    /**
     * Everything about one campaign for its page: header, funnel per channel,
     * totals, the send over time, failures, links clicked, the activity trail.
     */
    function cdp_cmpiDetail($id)
    {
        cdp_cmpiEnsure();
        $c = cdp_cmpGet((int) $id);
        if (!$c) {
            return null;
        }
        $row = $c['row'];
        $info = cdp_cmpiChannelInfo();
        $id = (int) $row->id;
        $names = [];
        $pids = array_values(array_filter([(int) $row->created_by, (int) $row->approved_by]));
        if ($pids) {
            foreach (cdp_opsQ("SELECT id, fname, lname, username FROM cdb_users WHERE id IN (" . implode(',', $pids) . ")") as $u) {
                $names[(int) $u->id] = trim($u->fname . ' ' . $u->lname) ?: (string) $u->username;
            }
        }

        // Funnel per channel from the outbox.
        $funnel = [];
        foreach (cdp_opsQ("SELECT channel, COUNT(*) n, SUM(status IN ('queued','sending')) waiting, SUM(status = 'held') held, SUM(status = 'sent') sent,
                             SUM(status = 'failed') failed, SUM(status = 'cancelled') cancelled,
                             SUM(status = 'sent' AND (delivered_at IS NOT NULL OR read_at IS NOT NULL)) delivered, SUM(read_at IS NOT NULL) seen, SUM(clicked_at IS NOT NULL) clicked,
                             MIN(sent_at) first_at, MAX(sent_at) last_at
                           FROM cdb_comm_outbox WHERE campaign_id = :c GROUP BY channel", [':c' => $id]) as $r) {
            $funnel[(string) $r->channel] = ['queued' => (int) $r->n, 'waiting' => (int) $r->waiting, 'held' => (int) $r->held, 'sent' => (int) $r->sent, 'failed' => (int) $r->failed,
                'cancelled' => (int) $r->cancelled, 'delivered' => (int) $r->delivered, 'seen' => (int) $r->seen, 'clicked' => (int) $r->clicked];
        }
        // E-mail delivered = accepted by the mail server.
        if (isset($funnel['email'])) {
            $funnel['email']['delivered'] = $funnel['email']['sent'];
        }
        // SMS: delivered only when the network sent a report.
        // In-app notices posted by this campaign, and how many were opened.
        $inapp = cdp_opsOne("SELECT COUNT(*) n, SUM(nu.notification_read = 1) seen FROM cdb_comm_inapp_sent s
                             LEFT JOIN cdb_notifications_users nu ON nu.notification_id = s.notification_id AND nu.user_id = s.user_id WHERE s.campaign_id = :c", [':c' => $id]);
        if ($inapp && (int) $inapp->n > 0) {
            $funnel['inapp'] = ['queued' => (int) $inapp->n, 'waiting' => 0, 'held' => 0, 'sent' => (int) $inapp->n, 'failed' => 0, 'cancelled' => 0,
                'delivered' => (int) $inapp->n, 'seen' => (int) $inapp->seen, 'clicked' => 0];
        }
        $channels = [];
        foreach ($c['channels'] as $ch) {
            $f = $funnel[$ch] ?? ['queued' => 0, 'waiting' => 0, 'held' => 0, 'sent' => 0, 'failed' => 0, 'cancelled' => 0, 'delivered' => 0, 'seen' => 0, 'clicked' => 0];
            $channels[] = ['key' => $ch, 'label' => $info[$ch]['label'] ?? $ch, 'deliveredLabel' => $info[$ch]['delivered'] ?? 'Delivered', 'seenLabel' => $info[$ch]['seen'] ?? '',
                'note' => $info[$ch]['note'] ?? '', 'trackSeen' => ($info[$ch]['seen'] ?? '') !== '', 'trackClick' => $ch === 'email', 'trackDelivered' => in_array($ch, ['whatsapp', 'email', 'inapp'], true) || $f['delivered'] > 0] + $f
                + ['pDelivered' => cdp_cmpiPct($f['delivered'], $f['sent']), 'pSeen' => cdp_cmpiPct($f['seen'], $f['sent']), 'pClicked' => cdp_cmpiPct($f['clicked'], $f['sent']),
                   'pSent' => cdp_cmpiPct($f['sent'], $f['queued']), 'pFailed' => cdp_cmpiPct($f['failed'], $f['queued'])];
        }
        $tot = ['queued' => 0, 'waiting' => 0, 'held' => 0, 'sent' => 0, 'failed' => 0, 'cancelled' => 0, 'delivered' => 0, 'seen' => 0, 'clicked' => 0];
        foreach ($channels as $x) {
            foreach ($tot as $k => $v) {
                $tot[$k] += (int) $x[$k];
            }
        }
        // People reached: distinct customers / addresses with at least one message sent.
        $people = (int) cdp_opsVal("SELECT COUNT(DISTINCT CASE WHEN user_id > 0 THEN CONCAT('u', user_id) ELSE CONCAT('a', LOWER(recipient_to)) END) FROM cdb_comm_outbox WHERE campaign_id = :c AND status = 'sent'", [':c' => $id])
            + (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_comm_inapp_sent s WHERE s.campaign_id = :c AND NOT EXISTS (SELECT 1 FROM cdb_comm_outbox o WHERE o.campaign_id = s.campaign_id AND o.user_id = s.user_id AND o.status = 'sent')", [':c' => $id]);
        $engaged = (int) cdp_opsVal("SELECT COUNT(DISTINCT CASE WHEN user_id > 0 THEN CONCAT('u', user_id) ELSE CONCAT('a', LOWER(recipient_to)) END) FROM cdb_comm_outbox WHERE campaign_id = :c AND read_at IS NOT NULL", [':c' => $id]);

        // The send over time: per minute for a short send, per 10 minutes, per hour, per day.
        $span = cdp_opsOne("SELECT MIN(t) a, MAX(t) b FROM (SELECT sent_at t FROM cdb_comm_outbox WHERE campaign_id = :c AND sent_at IS NOT NULL
                            UNION ALL SELECT read_at FROM cdb_comm_outbox WHERE campaign_id = :c2 AND read_at IS NOT NULL) x", [':c' => $id, ':c2' => $id]);
        $timeline = [];
        $step = '';
        if ($span && $span->a) {
            $mins = max(1, (int) round((strtotime($span->b) - strtotime($span->a)) / 60));
            [$step, $fmt] = $mins > 4320 ? ['day', '%Y-%m-%d'] : ($mins > 720 ? ['hour', '%Y-%m-%d %H:00'] : ($mins > 90 ? ['10 minutes', '10'] : ['minute', '%Y-%m-%d %H:%i']));
            $bucket = function ($col) use ($fmt) {
                return $fmt === '10' ? "CONCAT(DATE_FORMAT($col, '%Y-%m-%d %H:'), LPAD(FLOOR(MINUTE($col) / 10) * 10, 2, '0'))" : "DATE_FORMAT($col, '$fmt')";
            };
            $series = [];
            foreach (['sent' => 'sent_at', 'delivered' => 'delivered_at', 'seen' => 'read_at', 'clicked' => 'clicked_at'] as $k => $col) {
                foreach (cdp_opsQ("SELECT " . $bucket($col) . " t, COUNT(*) n FROM cdb_comm_outbox WHERE campaign_id = :c AND $col IS NOT NULL GROUP BY t ORDER BY t LIMIT 500", [':c' => $id]) as $r) {
                    $series[(string) $r->t][$k] = (int) $r->n;
                }
            }
            ksort($series);
            foreach (array_slice($series, -120, null, true) as $t => $v) {
                $timeline[] = ['t' => (string) $t, 'sent' => $v['sent'] ?? 0, 'delivered' => $v['delivered'] ?? 0, 'seen' => $v['seen'] ?? 0, 'clicked' => $v['clicked'] ?? 0];
            }
        }

        // Why messages failed, and links clicked (e-mail).
        $fails = [];
        foreach (cdp_opsQ("SELECT channel, COALESCE(NULLIF(TRIM(last_error), ''), 'Unknown error') e, COUNT(*) n FROM cdb_comm_outbox WHERE campaign_id = :c AND status = 'failed'
                           GROUP BY channel, e ORDER BY n DESC LIMIT 12", [':c' => $id]) as $r) {
            $fails[] = ['channel' => (string) $r->channel, 'error' => function_exists('cdp_cmpErrorText') ? cdp_cmpErrorText((string) $r->e) : (string) $r->e, 'n' => (int) $r->n];
        }
        $links = [];
        if (cdp_opsTableExists('cdb_message_events')) {
            foreach (cdp_opsQ("SELECT url, COUNT(*) n, COUNT(DISTINCT recipient_to) u FROM cdb_message_events WHERE batch_id = :b AND event = 'click' AND url IS NOT NULL GROUP BY url ORDER BY n DESC LIMIT 10",
                [':b' => 'campaign-' . $id]) as $r) {
                $links[] = ['url' => (string) $r->url, 'n' => (int) $r->n, 'people' => (int) $r->u];
            }
        }

        // Activity: the campaign's own dates, then the audit trail.
        $act = [['at' => (string) $row->created_at, 'kind' => 'created', 'text' => 'Created', 'who' => $names[(int) $row->created_by] ?? '']];
        if (!empty($row->scheduled_at)) {
            $act[] = ['at' => (string) $row->scheduled_at, 'kind' => 'scheduled', 'text' => 'Scheduled to send', 'who' => ''];
        }
        if (!empty($row->launched_at)) {
            $act[] = ['at' => (string) $row->launched_at, 'kind' => 'started', 'text' => 'Sending started', 'who' => $names[(int) $row->approved_by] ?? ''];
        }
        if (!empty($row->paused_at)) {
            $act[] = ['at' => (string) $row->paused_at, 'kind' => 'paused', 'text' => 'Paused', 'who' => ''];
        }
        if ($span && $span->a) {
            $first = cdp_opsVal("SELECT MIN(sent_at) FROM cdb_comm_outbox WHERE campaign_id = :c", [':c' => $id], '');
            $last = cdp_opsVal("SELECT MAX(sent_at) FROM cdb_comm_outbox WHERE campaign_id = :c", [':c' => $id], '');
            if ($first) {
                $act[] = ['at' => (string) $first, 'kind' => 'first', 'text' => 'First message delivered to the provider', 'who' => ''];
            }
            if ($last && $last !== $first) {
                $act[] = ['at' => (string) $last, 'kind' => 'last', 'text' => 'Latest message sent', 'who' => ''];
            }
        }
        if (cdp_opsTableExists('cdb_activity_log')) {
            foreach (cdp_opsQ("SELECT created_at, actor_name, summary, verb FROM cdb_activity_log WHERE entity_type = 'campaign' AND entity_id = :c AND module = 'communications' ORDER BY id DESC LIMIT 60",
                [':c' => (string) $id]) as $a) {
                $act[] = ['at' => (string) $a->created_at, 'kind' => (string) $a->verb, 'text' => (string) preg_replace('/:\s.*$/', '', (string) $a->summary), 'who' => (string) $a->actor_name];
            }
        }
        usort($act, function ($a, $b) { return strcmp($b['at'], $a['at']); });

        $st = cdp_cmpStatuses();
        $label = $st[$row->status][0] ?? ucfirst((string) $row->status);
        if ($row->status === 'sent' && ($tot['waiting'] + $tot['held']) > 0) {
            $label = $tot['sent'] > 0 ? 'Sending' : 'Waiting to go out';
        }
        $live = in_array($row->status, ['scheduled', 'launching', 'sending'], true) || ($row->status === 'sent' && $tot['waiting'] > 0);
        $b = $c['bodies'];
        return [
            'id' => $id, 'name' => (string) $row->name, 'status' => (string) $row->status, 'statusLabel' => $label, 'live' => $live,
            'channels' => $channels, 'channelKeys' => $c['channels'], 'totals' => $tot, 'people' => $people, 'engaged' => $engaged,
            'audience' => cdp_cmpAudienceLabel($c['audience']), 'recipients' => (int) $row->recipients_total, 'queuedCount' => (int) $row->queued_count, 'excluded' => (int) $row->excluded_count,
            'createdBy' => $names[(int) $row->created_by] ?? '', 'approvedBy' => $names[(int) $row->approved_by] ?? '',
            'createdAt' => (string) $row->created_at, 'scheduledAt' => (string) $row->scheduled_at, 'launchedAt' => (string) $row->launched_at,
            'throttle' => (int) ($row->throttle_per_min ?? 0),
            'progress' => cdp_cmpiPct($tot['sent'] + $tot['failed'] + $tot['cancelled'], max($tot['queued'], (int) $row->recipients_total)),
            'timeline' => $timeline, 'step' => $step, 'fails' => $fails, 'links' => $links, 'activity' => array_slice($act, 0, 80),
            'content' => [
                'whatsapp' => (string) ($b['whatsapp']['body'] ?? ''), 'whatsappMedia' => $b['whatsapp']['media'] ?? null,
                'sms' => (string) ($b['sms']['body'] ?? ''),
                'email' => ['subject' => (string) ($b['email']['subject'] ?? ''), 'preheader' => (string) ($b['email']['preheader'] ?? ''), 'html' => (string) ($b['email']['html'] ?? '')],
                'inapp' => (string) ($b['inapp']['body'] ?? ''),
            ],
            'can' => [
                'pause' => in_array($row->status, ['sending', 'launching'], true) || ($row->status === 'sent' && $tot['waiting'] > 0),
                'resume' => $row->status === 'paused',
                'cancel' => in_array($row->status, ['draft', 'pending', 'scheduled', 'sending', 'launching', 'paused'], true) || ($row->status === 'sent' && $tot['waiting'] > 0),
            ],
        ];
    }

    /**
     * The recipients of a campaign, one row per message: filtered by state,
     * channel and a search, paged. In-app notices are listed too.
     * $f: state, channel, q, page, per
     */
    function cdp_cmpiRecipients($id, array $f, $forExport = false)
    {
        cdp_cmpiEnsure();
        $id = (int) $id;
        $per = $forExport ? 100000 : max(10, min(100, (int) ($f['per'] ?? 50)));
        $page = max(1, (int) ($f['page'] ?? 1));
        $state = (string) ($f['state'] ?? '');
        $ch = (string) ($f['channel'] ?? '');
        $q = mb_substr(trim((string) ($f['q'] ?? '')), 0, 80);
        $rows = [];
        $total = 0;
        $want = $ch === '' || $ch !== 'inapp';
        if ($want) {
            $w = 'o.campaign_id = :c';
            $b = [':c' => $id];
            if ($ch !== '' && isset(cdp_cmpiChannelInfo()[$ch])) {
                $w .= ' AND o.channel = :ch';
                $b[':ch'] = $ch;
            }
            if ($state !== '' && isset(cdp_cmpiStates()[$state])) {
                $w .= ' AND ' . cdp_cmpiStateSql($state);
            }
            if ($q !== '') {
                $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
                $w .= " AND (o.recipient_to LIKE :q ESCAPE '!' OR CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,'')) LIKE :q2 ESCAPE '!' OR u.locker LIKE :q3 ESCAPE '!')";
                $b += [':q' => $like, ':q2' => $like, ':q3' => $like];
            }
            $total = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_comm_outbox o LEFT JOIN cdb_users u ON u.id = o.user_id WHERE $w", $b);
            $order = "FIELD(o.status, 'failed', 'held', 'queued', 'sending', 'sent', 'cancelled'), o.id";
            foreach (cdp_opsQ("SELECT o.id, o.user_id, o.recipient_to, o.channel, o.status, o.attempts, o.last_error, o.sent_at, o.delivered_at, o.read_at, o.clicked_at, o.send_after, o.provider_id,
                                 u.fname, u.lname, u.locker
                               FROM cdb_comm_outbox o LEFT JOIN cdb_users u ON u.id = o.user_id WHERE $w ORDER BY $order LIMIT " . (($page - 1) * $per) . ", $per", $b) as $o) {
                $rows[] = ['id' => (int) $o->id, 'userId' => (int) $o->user_id, 'name' => trim((string) $o->fname . ' ' . (string) $o->lname) ?: (string) $o->recipient_to,
                    'locker' => (string) $o->locker, 'to' => (string) $o->recipient_to, 'channel' => (string) $o->channel, 'state' => cdp_cmpiRowState($o),
                    'attempts' => (int) $o->attempts, 'error' => $o->last_error && function_exists('cdp_cmpErrorText') ? cdp_cmpErrorText((string) $o->last_error) : (string) $o->last_error,
                    'sentAt' => (string) $o->sent_at, 'deliveredAt' => (string) $o->delivered_at, 'seenAt' => (string) $o->read_at, 'clickedAt' => (string) $o->clicked_at,
                    'sendAfter' => (string) $o->send_after];
            }
        }
        // In-app notices (only on the in-app filter, or in "all" when there is room on the page).
        if (($ch === '' || $ch === 'inapp') && in_array($state, ['', 'delivered', 'seen'], true) && cdp_opsTableExists('cdb_comm_inapp_sent')) {
            $w = 's.campaign_id = :c';
            $b = [':c' => $id];
            if ($state === 'seen') {
                $w .= ' AND nu.notification_read = 1';
            } elseif ($state === 'delivered') {
                $w .= ' AND COALESCE(nu.notification_read, 0) = 0';
            }
            if ($q !== '') {
                $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
                $w .= " AND (CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,'')) LIKE :q ESCAPE '!' OR u.locker LIKE :q2 ESCAPE '!')";
                $b += [':q' => $like, ':q2' => $like];
            }
            $from = "FROM cdb_comm_inapp_sent s LEFT JOIN cdb_notifications_users nu ON nu.notification_id = s.notification_id AND nu.user_id = s.user_id LEFT JOIN cdb_users u ON u.id = s.user_id WHERE $w";
            $n = (int) cdp_opsVal("SELECT COUNT(*) $from", $b);
            $skip = max(0, ($page - 1) * $per - $total);
            $room = $per - count($rows);
            if ($room > 0 && $n > 0) {
                foreach (cdp_opsQ("SELECT s.user_id, s.created_at, nu.notification_read, u.fname, u.lname, u.locker $from ORDER BY s.id LIMIT $skip, $room", $b) as $r) {
                    $rows[] = ['id' => 0, 'userId' => (int) $r->user_id, 'name' => trim((string) $r->fname . ' ' . (string) $r->lname) ?: 'Customer #' . (int) $r->user_id, 'locker' => (string) $r->locker,
                        'to' => 'In the app', 'channel' => 'inapp', 'state' => (int) $r->notification_read === 1 ? 'seen' : 'delivered', 'attempts' => 1, 'error' => '',
                        'sentAt' => (string) $r->created_at, 'deliveredAt' => (string) $r->created_at, 'seenAt' => '', 'clickedAt' => '', 'sendAfter' => ''];
                }
            }
            $total += $n;
        }
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int) ceil($total / $per))];
    }

    /** One message as the customer received it, with its timeline. */
    function cdp_cmpiMessage($campaignId, $outboxId)
    {
        cdp_cmpiEnsure();
        $o = cdp_opsOne("SELECT o.*, u.fname, u.lname, u.locker FROM cdb_comm_outbox o LEFT JOIN cdb_users u ON u.id = o.user_id WHERE o.id = :id AND o.campaign_id = :c",
            [':id' => (int) $outboxId, ':c' => (int) $campaignId]);
        if (!$o) {
            return null;
        }
        $body = (string) $o->body;
        $isHtml = strpos($body, '<!--sl-html-->') === 0;
        $steps = [['k' => 'queued', 'l' => 'Queued', 'at' => (string) $o->created_at]];
        if ($o->sent_at) {
            $steps[] = ['k' => 'sent', 'l' => 'Sent', 'at' => (string) $o->sent_at];
        }
        if ($o->delivered_at) {
            $steps[] = ['k' => 'delivered', 'l' => $o->channel === 'email' ? 'Accepted' : 'Delivered', 'at' => (string) $o->delivered_at];
        }
        if ($o->read_at) {
            $steps[] = ['k' => 'seen', 'l' => $o->channel === 'email' ? 'Opened' : 'Read', 'at' => (string) $o->read_at];
        }
        if ($o->clicked_at) {
            $steps[] = ['k' => 'clicked', 'l' => 'Clicked a link', 'at' => (string) $o->clicked_at];
        }
        if ($o->status === 'failed') {
            $steps[] = ['k' => 'failed', 'l' => 'Failed: ' . (function_exists('cdp_cmpErrorText') ? cdp_cmpErrorText((string) $o->last_error) : (string) $o->last_error), 'at' => ''];
        }
        $clicks = [];
        if ($o->channel === 'email' && cdp_opsTableExists('cdb_message_events')) {
            foreach (cdp_opsQ("SELECT event, url, created_at FROM cdb_message_events WHERE batch_id = :b AND recipient_to = :t ORDER BY id LIMIT 40",
                [':b' => 'campaign-' . (int) $campaignId, ':t' => strtolower((string) $o->recipient_to)]) as $e) {
                $clicks[] = ['event' => (string) $e->event, 'url' => (string) $e->url, 'at' => (string) $e->created_at];
            }
        }
        return ['id' => (int) $o->id, 'channel' => (string) $o->channel, 'to' => (string) $o->recipient_to, 'name' => trim((string) $o->fname . ' ' . (string) $o->lname),
            'locker' => (string) $o->locker, 'userId' => (int) $o->user_id, 'subject' => (string) $o->subject, 'state' => cdp_cmpiRowState($o), 'attempts' => (int) $o->attempts,
            'body' => $isHtml ? '' : $body, 'html' => $isHtml ? substr($body, strlen('<!--sl-html-->')) : '', 'steps' => $steps, 'events' => $clicks];
    }

    /** CSV of the recipients (no spreadsheet formulas). */
    function cdp_cmpiExportCsv($id)
    {
        $r = cdp_cmpiRecipients($id, [], true);
        $f = fopen('php://output', 'w');
        fputcsv($f, ['Name', 'Locker', 'Channel', 'Address', 'State', 'Sent', 'Delivered', 'Seen', 'Clicked', 'Attempts', 'Error']);
        $safe = function ($v) { $v = (string) $v; return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; };
        $st = cdp_cmpiStates();
        foreach ($r['rows'] as $x) {
            fputcsv($f, array_map($safe, [$x['name'], $x['locker'], cdp_cmpiChannelInfo()[$x['channel']]['label'] ?? $x['channel'], $x['to'], $st[$x['state']] ?? $x['state'],
                $x['sentAt'], $x['deliveredAt'], $x['seenAt'], $x['clickedAt'], $x['attempts'], $x['error']]));
        }
        fclose($f);
    }

    /**
     * Delivered / seen counts for the campaign list (one query for all ids).
     * @return array<int, array{delivered:int, seen:int, clicked:int}>
     */
    function cdp_cmpiListStats(array $ids)
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids || !cdp_cmpiEnsure()) {
            return [];
        }
        $out = [];
        foreach (cdp_opsQ("SELECT campaign_id, SUM(status = 'sent' AND (delivered_at IS NOT NULL OR read_at IS NOT NULL OR channel = 'email')) d, SUM(read_at IS NOT NULL) s, SUM(clicked_at IS NOT NULL) k,
                             SUM(status = 'held') h
                           FROM cdb_comm_outbox WHERE campaign_id IN (" . implode(',', $ids) . ") GROUP BY campaign_id") as $r) {
            $out[(int) $r->campaign_id] = ['delivered' => (int) $r->d, 'seen' => (int) $r->s, 'clicked' => (int) $r->k, 'held' => (int) $r->h];
        }
        foreach (cdp_opsQ("SELECT s.campaign_id, COUNT(*) n, SUM(nu.notification_read = 1) seen FROM cdb_comm_inapp_sent s
                           LEFT JOIN cdb_notifications_users nu ON nu.notification_id = s.notification_id AND nu.user_id = s.user_id
                           WHERE s.campaign_id IN (" . implode(',', $ids) . ") GROUP BY s.campaign_id") as $r) {
            $k = (int) $r->campaign_id;
            $out[$k] = ($out[$k] ?? ['delivered' => 0, 'seen' => 0, 'clicked' => 0, 'held' => 0]);
            $out[$k]['delivered'] += (int) $r->n;
            $out[$k]['seen'] += (int) $r->seen;
        }
        return $out;
    }
}
