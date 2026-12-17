<?php
/**
 * Mr. GEE learns from the team (merged from main's "AI customer chat" into Mr. GEE).
 *
 * Three things, all in cdb_cs_learned / cdb_cs_king_votes:
 *  1. Questions Mr. GEE could not answer (search_help found nothing) are listed for the team
 *     (status 'unanswered'; asking again bumps times_asked instead of adding a row).
 *  2. The first staff reply in a chat Mr. GEE handed over becomes a suggested answer
 *     (status 'suggested') to the customer's question. Nothing is used until a person approves it.
 *  3. Customers tap thumbs up / down on Mr. GEE's replies. Votes are kept per message and
 *     rank the approved answers Mr. GEE used in that reply.
 *
 * Approved answers ('approved') are searched next to the help articles by Mr. GEE's search_help tool.
 * Staff page: AI for Customers (support_ai.php?view=learn). Writes: ajax/support/learn_ajax.php.
 */
require_once __DIR__ . '/support.php';

if (!function_exists('cdp_csLearnEnsure')) {

    function cdp_csLearnEnsure(): bool
    {
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        try {
            $pdo = (new Conexion)->dbh;
            $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_cs_learned (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                question TEXT NOT NULL,
                question_key VARCHAR(191) NOT NULL DEFAULT '',
                answer TEXT NULL,
                status ENUM('unanswered','suggested','approved','dismissed') NOT NULL DEFAULT 'unanswered',
                source ENUM('unanswered','staff_reply','manual') NOT NULL DEFAULT 'unanswered',
                conversation_id INT UNSIGNED NULL, ticket_id INT UNSIGNED NULL, message_id INT UNSIGNED NULL,
                customer_id INT UNSIGNED NULL, answered_by INT UNSIGNED NULL, approved_by INT UNSIGNED NULL,
                times_asked INT UNSIGNED NOT NULL DEFAULT 1, times_used INT UNSIGNED NOT NULL DEFAULT 0,
                helpful INT UNSIGNED NOT NULL DEFAULT 0, not_helpful INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
                KEY idx_status (status, updated_at), KEY idx_key (question_key), KEY idx_conv (conversation_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_cs_king_votes (
                message_id INT UNSIGNED NOT NULL PRIMARY KEY,
                conversation_id INT UNSIGNED NOT NULL, customer_id INT UNSIGNED NOT NULL,
                helpful TINYINT(1) NOT NULL, created_at DATETIME NOT NULL,
                KEY idx_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $ok = true;
        } catch (Throwable $e) {
            error_log('CS_LEARN_ENSURE ' . $e->getMessage());
            $ok = false;
        }
        return $ok;
    }

    /** Same question, different wording of spaces, case and punctuation: one row. */
    function cdp_csLearnKey(string $q): string
    {
        $q = mb_strtolower(trim($q));
        $q = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $q);
        return mb_substr(trim(preg_replace('/\s+/', ' ', $q)), 0, 190);
    }

    /** The customer's last typed message in a conversation (not a quick-reply button), optionally before a message id. */
    function cdp_csLearnLastQuestion(int $convId, int $beforeId = 0): ?object
    {
        $rows = cdp_csQ("SELECT id, body, meta FROM cdb_cs_messages WHERE conversation_id = :c AND author_type = 'customer' AND visibility = 'public'"
            . ($beforeId ? ' AND id < :b' : '') . ' ORDER BY id DESC LIMIT 8', $beforeId ? [':c' => $convId, ':b' => $beforeId] : [':c' => $convId]);
        foreach ($rows as $m) {
            $body = trim((string) $m->body);
            if ($body === '' || (cdp_csDecode($m->meta)['kind'] ?? '') === 'quick' || mb_strlen($body) < 6) {
                continue;
            }
            if (function_exists('cdp_csKingIntent') && in_array(cdp_csKingIntent($body, 0, 'human'), ['hello', 'thanks', 'ack', 'no', 'yes', 'human'], true)) {
                continue;
            }
            return $m;
        }
        return null;
    }

    /** 1. Mr. GEE found nothing to answer with: list the question for the team. */
    function cdp_csLearnUnanswered(int $convId, int $customerId, string $fallback = ''): void
    {
        if (!cdp_csLearnEnsure()) {
            return;
        }
        $m = cdp_csLearnLastQuestion($convId);
        $q = cdp_csClip($m ? (string) $m->body : $fallback, 1000);
        $key = cdp_csLearnKey($q);
        if ($key === '') {
            return;
        }
        $now = cdp_csNow();
        $have = cdp_csOne("SELECT id, conversation_id FROM cdb_cs_learned WHERE question_key = :k AND status IN ('unanswered','suggested') LIMIT 1", [':k' => $key]);
        if ($have) {
            if ((int) $have->conversation_id !== $convId) {
                cdp_csX("UPDATE cdb_cs_learned SET times_asked = times_asked + 1, conversation_id = :c, customer_id = :u, updated_at = :n WHERE id = :i",
                    [':c' => $convId, ':u' => $customerId ?: null, ':n' => $now, ':i' => (int) $have->id]);
            }
            return;
        }
        cdp_csX("INSERT INTO cdb_cs_learned (question, question_key, status, source, conversation_id, message_id, customer_id, created_at, updated_at)
            VALUES (:q, :k, 'unanswered', 'unanswered', :c, :m, :u, :n, :n2)",
            [':q' => $q, ':k' => $key, ':c' => $convId, ':m' => $m ? (int) $m->id : null, ':u' => $customerId ?: null, ':n' => $now, ':n2' => $now]);
    }

    /**
     * 2. A staff member answered the customer in a chat Mr. GEE was part of. The first staff reply
     * after the customer's question becomes a suggested answer (or fills the open unanswered row).
     */
    function cdp_csLearnFromStaff(int $convId, int $messageId, int $staffId, string $body): void
    {
        if (!cdp_csLearnEnsure() || trim($body) === '') {
            return;
        }
        // Only chats Mr. GEE was in, and only the first staff reply after a customer question.
        if (!cdp_csOne("SELECT id FROM cdb_cs_messages WHERE conversation_id = :c AND author_type = 'king' LIMIT 1", [':c' => $convId])) {
            return;
        }
        $q = cdp_csLearnLastQuestion($convId, $messageId);
        if (!$q) {
            return;
        }
        if (cdp_csOne("SELECT id FROM cdb_cs_messages WHERE conversation_id = :c AND author_type = 'staff' AND visibility = 'public' AND id > :q AND id < :m LIMIT 1",
            [':c' => $convId, ':q' => (int) $q->id, ':m' => $messageId])) {
            return; // already answered this question; later replies are the conversation, not the answer
        }
        $key = cdp_csLearnKey((string) $q->body);
        $now = cdp_csNow();
        $conv = cdp_csOne("SELECT ticket_id, customer_id FROM cdb_cs_conversations WHERE id = :c", [':c' => $convId]);
        $open = cdp_csOne("SELECT id FROM cdb_cs_learned WHERE (conversation_id = :c OR question_key = :k) AND status = 'unanswered' ORDER BY conversation_id = :c2 DESC LIMIT 1",
            [':c' => $convId, ':k' => $key, ':c2' => $convId]);
        $b = [':a' => cdp_csClip($body, 4000), ':s' => $staffId ?: null, ':t' => $conv && $conv->ticket_id ? (int) $conv->ticket_id : null, ':n' => $now];
        if ($open) {
            cdp_csX("UPDATE cdb_cs_learned SET answer = :a, status = 'suggested', source = 'staff_reply', answered_by = :s, ticket_id = :t, updated_at = :n WHERE id = :i", $b + [':i' => (int) $open->id]);
            return;
        }
        if ($key === '' || cdp_csOne("SELECT id FROM cdb_cs_learned WHERE question_key = :k AND status IN ('suggested','approved') LIMIT 1", [':k' => $key])) {
            return; // the team already has an answer for this question
        }
        cdp_csX("INSERT INTO cdb_cs_learned (question, question_key, answer, status, source, conversation_id, ticket_id, message_id, customer_id, answered_by, created_at, updated_at)
            VALUES (:q, :k, :a, 'suggested', 'staff_reply', :c, :t, :m, :u, :s, :n, :n2)",
            $b + [':q' => cdp_csClip((string) $q->body, 1000), ':k' => $key, ':c' => $convId, ':m' => (int) $q->id, ':u' => $conv && $conv->customer_id ? (int) $conv->customer_id : null, ':n2' => $now]);
    }

    /** Approved answers matching a question, best first (word overlap, then customer votes). */
    function cdp_csLearnSearch(string $query, int $limit = 3): array
    {
        if (!cdp_csLearnEnsure()) {
            return [];
        }
        $words = array_slice(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query)), fn($w) => mb_strlen($w) >= 3), 0, 10);
        if (!$words) {
            return [];
        }
        $out = [];
        foreach (cdp_csQ("SELECT id, question, answer, helpful, not_helpful, updated_at FROM cdb_cs_learned WHERE status = 'approved' ORDER BY updated_at DESC LIMIT 500") as $r) {
            $q = mb_strtolower($r->question);
            $a = mb_strtolower((string) $r->answer);
            $s = 0;
            foreach ($words as $w) {
                $s += (mb_strpos($q, $w) !== false ? 3 : 0) + (mb_strpos($a, $w) !== false ? 1 : 0);
            }
            if ($s < 3) {
                continue;
            }
            // Answers customers found unhelpful sink; clearly bad ones (3+ votes, mostly down) are left out.
            $votes = (int) $r->helpful + (int) $r->not_helpful;
            if ($votes >= 3 && (int) $r->not_helpful > 2 * (int) $r->helpful) {
                continue;
            }
            $out[] = ['score' => $s + ((int) $r->helpful - (int) $r->not_helpful) * 0.5, 'id' => (int) $r->id, 'question' => (string) $r->question, 'answer' => (string) $r->answer, 'updated_at' => (string) $r->updated_at];
        }
        usort($out, fn($x, $y) => $y['score'] <=> $x['score']);
        return array_slice($out, 0, $limit);
    }

    function cdp_csLearnUsed(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids && cdp_csLearnEnsure()) {
            cdp_csX('UPDATE cdb_cs_learned SET times_used = times_used + 1 WHERE id IN (' . implode(',', $ids) . ')');
        }
    }

    /** 3. A customer's thumbs up / down on one of Mr. GEE's replies in their own chat. One vote per reply; changing it moves the counts. */
    function cdp_csLearnVote(int $messageId, int $customerId, bool $helpful): array
    {
        if (!cdp_csLearnEnsure()) {
            return ['ok' => false, 'error' => 'Not available right now.'];
        }
        $m = cdp_csOne("SELECT m.id, m.conversation_id, m.meta FROM cdb_cs_messages m JOIN cdb_cs_conversations c ON c.id = m.conversation_id
            WHERE m.id = :i AND m.author_type = 'king' AND m.visibility = 'public' AND c.customer_id = :u", [':i' => $messageId, ':u' => $customerId]);
        if (!$m) {
            return ['ok' => false, 'error' => 'That message is not in your chat.'];
        }
        $prev = cdp_csOne("SELECT helpful FROM cdb_cs_king_votes WHERE message_id = :i", [':i' => $messageId]);
        if ($prev && (bool) $prev->helpful === $helpful) {
            return ['ok' => true, 'vote' => $helpful ? 'up' : 'down'];
        }
        cdp_csX("INSERT INTO cdb_cs_king_votes (message_id, conversation_id, customer_id, helpful, created_at) VALUES (:i, :c, :u, :h, :n)
            ON DUPLICATE KEY UPDATE helpful = VALUES(helpful), created_at = VALUES(created_at)",
            [':i' => $messageId, ':c' => (int) $m->conversation_id, ':u' => $customerId, ':h' => $helpful ? 1 : 0, ':n' => cdp_csNow()]);
        $learned = array_values(array_filter(array_map('intval', cdp_csDecode($m->meta)['learned'] ?? [])));
        if ($learned) {
            $in = implode(',', $learned);
            $col = $helpful ? 'helpful' : 'not_helpful';
            cdp_csX("UPDATE cdb_cs_learned SET $col = $col + 1 WHERE id IN ($in)");
            if ($prev) {
                $old = $helpful ? 'not_helpful' : 'helpful';
                cdp_csX("UPDATE cdb_cs_learned SET $old = GREATEST($old - 1, 0) WHERE id IN ($in)");
            }
        }
        return ['ok' => true, 'vote' => $helpful ? 'up' : 'down'];
    }

    /** Votes the customer already gave, for the messages in a list: id => 'up'|'down'. */
    function cdp_csLearnVotesFor(array $messageIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $messageIds)));
        if (!$ids || !cdp_csLearnEnsure()) {
            return [];
        }
        $out = [];
        foreach (cdp_csQ('SELECT message_id, helpful FROM cdb_cs_king_votes WHERE message_id IN (' . implode(',', $ids) . ')') as $v) {
            $out[(int) $v->message_id] = $v->helpful ? 'up' : 'down';
        }
        return $out;
    }

    /** Everything the staff page shows. */
    function cdp_csLearnOverview(): array
    {
        if (!cdp_csLearnEnsure()) {
            return ['ready' => false];
        }
        $rows = fn(string $status, string $order) => array_map(fn($r) => [
            'id' => (int) $r->id, 'question' => (string) $r->question, 'answer' => (string) ($r->answer ?? ''), 'status' => (string) $r->status, 'source' => (string) $r->source,
            'asked' => (int) $r->times_asked, 'used' => (int) $r->times_used, 'up' => (int) $r->helpful, 'down' => (int) $r->not_helpful,
            'ticket_id' => (int) $r->ticket_id, 'by' => trim((string) ($r->by_name ?? '')), 'at' => (string) $r->updated_at,
        ], cdp_csQ("SELECT l.*, CONCAT(u.fname, ' ', u.lname) AS by_name FROM cdb_cs_learned l LEFT JOIN cdb_users u ON u.id = COALESCE(l.approved_by, l.answered_by)
            WHERE l.status = :s ORDER BY $order LIMIT 100", [':s' => $status]));
        $v = cdp_csOne("SELECT SUM(helpful = 1) AS up, SUM(helpful = 0) AS down FROM cdb_cs_king_votes WHERE created_at >= NOW() - INTERVAL 30 DAY");
        $up = (int) ($v->up ?? 0);
        $down = (int) ($v->down ?? 0);
        $bad = array_map(fn($r) => ['id' => (int) $r->message_id, 'body' => (string) $r->body, 'conv' => (int) $r->conversation_id, 'ticket_id' => (int) $r->ticket_id, 'at' => (string) $r->created_at],
            cdp_csQ("SELECT v.message_id, v.conversation_id, v.created_at, m.body, c.ticket_id FROM cdb_cs_king_votes v JOIN cdb_cs_messages m ON m.id = v.message_id
                LEFT JOIN cdb_cs_conversations c ON c.id = v.conversation_id WHERE v.helpful = 0 ORDER BY v.created_at DESC LIMIT 10"));
        return [
            'ready' => true,
            'unanswered' => $rows('unanswered', 'times_asked DESC, updated_at DESC'),
            'suggested' => $rows('suggested', 'updated_at DESC'),
            'approved' => $rows('approved', '(helpful - not_helpful) DESC, times_used DESC, updated_at DESC'),
            'votes' => ['up' => $up, 'down' => $down, 'pct' => $up + $down ? (int) round(100 * $up / ($up + $down)) : null],
            'badReplies' => $bad,
        ];
    }
}
