<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * This software and its source code are proprietary and confidential    *
// * property of iSolveAfrica Ltd. and were developed specifically for     *
// * Swiftlane.                                                            *
// *                                                                       *
// *************************************************************************

/**
 * Swift Lane AI customer assistant - storage, settings and the knowledge
 * it learns. Swift Lane's own module: it shares nothing with any other
 * product's AI (its tables, settings and library all live here).
 *
 *   helpers/swift_ai.php         this file: tables, settings, conversations, knowledge
 *   helpers/swift_ai_engine.php  the conversation with Claude and its tools
 *   lib/swift_ai/vendor          the Anthropic PHP library (committed, own autoloader)
 *   ajax/swift_ai/*              customer chat + staff endpoints
 *   swift_ai.php                 the staff page (Tools > AI Assistant)
 *   views/inc/swift_ai_widget.php the chat bubble on every customer page
 *
 * Always on: the chat bubble shows on every customer page unless a super
 * admin switches the assistant off. With no API key the customer can still
 * write in and the chat goes straight to the team, so the channel never goes
 * dark.
 *
 * How it learns (cdb_swiftai_knowledge):
 *   - staff answer a handed-over chat -> the exchange is turned into a
 *     general question + answer (no personal details) and saved;
 *   - the assistant could not answer -> the question is listed under
 *     "Questions to answer"; the answer staff type is used from then on;
 *   - staff add answers by hand;
 *   - thumbs up / down on each reply count against the answers it used.
 * With "learn straight away" on (the default) learned answers are used at
 * once; otherwise they wait for a click on "Approve".
 *
 * Tables are created on first use (same pattern as cdb_sms_settings).
 */

if (!function_exists('swiftai_ensureTables')) {

    /** Creates every Swift AI table when missing. True when they exist afterwards. */
    function swiftai_ensureTables()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        $ddl = [
            "CREATE TABLE IF NOT EXISTS cdb_swiftai_settings (
                setting_key   VARCHAR(64) NOT NULL,
                setting_value MEDIUMTEXT  NULL,
                updated_by    INT         NULL,
                updated_at    DATETIME    NULL,
                PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS cdb_swiftai_conversations (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                customer_id     INT          NOT NULL,
                status          VARCHAR(16)  NOT NULL DEFAULT 'ai',
                handover_reason VARCHAR(255) NULL,
                assigned_to     INT          NULL,
                customer_unread INT          NOT NULL DEFAULT 0,
                staff_unread    INT          NOT NULL DEFAULT 0,
                created_at      DATETIME     NOT NULL,
                updated_at      DATETIME     NOT NULL,
                closed_at       DATETIME     NULL,
                KEY idx_customer (customer_id, status),
                KEY idx_status (status, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS cdb_swiftai_messages (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                conversation_id INT          NOT NULL,
                sender          VARCHAR(10)  NOT NULL,
                staff_id        INT          NULL,
                body            TEXT         NOT NULL,
                knowledge_ids   VARCHAR(255) NULL,
                feedback        TINYINT      NOT NULL DEFAULT 0,
                model           VARCHAR(64)  NULL,
                input_tokens    INT          NULL,
                output_tokens   INT          NULL,
                created_at      DATETIME     NOT NULL,
                KEY idx_conv (conversation_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

            "CREATE TABLE IF NOT EXISTS cdb_swiftai_knowledge (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                question    TEXT         NOT NULL,
                answer      TEXT         NULL,
                status      VARCHAR(12)  NOT NULL DEFAULT 'approved',
                source      VARCHAR(12)  NOT NULL DEFAULT 'manual',
                asked_count INT          NOT NULL DEFAULT 1,
                used_count  INT          NOT NULL DEFAULT 0,
                helpful     INT          NOT NULL DEFAULT 0,
                unhelpful   INT          NOT NULL DEFAULT 0,
                conversation_id INT      NULL,
                created_by  INT          NULL,
                updated_by  INT          NULL,
                created_at  DATETIME     NOT NULL,
                updated_at  DATETIME     NOT NULL,
                KEY idx_status (status, used_count)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        ];
        try {
            $db = new Conexion;
            // Usual case: the tables exist. One cheap read instead of four DDL
            // statements on every page (DDL takes metadata locks).
            $db->cdp_query("SELECT (SELECT 1 FROM cdb_swiftai_settings LIMIT 1) AS a,
                                   (SELECT 1 FROM cdb_swiftai_conversations LIMIT 1) AS b,
                                   (SELECT 1 FROM cdb_swiftai_messages LIMIT 1) AS c,
                                   (SELECT 1 FROM cdb_swiftai_knowledge LIMIT 1) AS d");
            if ($db->cdp_execute() !== false) {
                return $ready = true;
            }
            foreach ($ddl as $sql) {
                $db->cdp_query($sql);
                if ($db->cdp_execute() === false) {
                    return $ready = false;
                }
            }
            $ready = true;
        } catch (Throwable $e) {
            $ready = false;
        }
        return $ready;
    }

    function swiftai_now()
    {
        return date('Y-m-d H:i:s');
    }
}

/* ------------------------------------------------------------------------
 * Settings
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_settingDefaults')) {

    /** Every setting with the value it has until someone changes it. */
    function swiftai_settingDefaults()
    {
        return [
            // On unless a super admin switches it off: this is the main
            // customer-service channel.
            'enabled'          => '1',
            'api_key'          => '',
            'model'            => 'claude-opus-5-5',
            // Chat replies: "low" keeps answers quick; raise it for harder questions.
            'effort'           => 'low',
            'assistant_name'   => 'Swift Assistant',
            'greeting'         => "Hi! I'm here to help with your shipments, packages, bills and anything about our service. What can I do for you?",
            // Free text the assistant always knows: hours, rates, addresses, policies.
            'business_info'    => '',
            // 'auto' = learned answers are used at once; 'review' = staff approve first.
            'learn_mode'       => 'auto',
            'max_per_hour'     => '60',
        ];
    }

    function swiftai_settingsAll($fresh = false)
    {
        static $cache = null;
        if ($cache !== null && !$fresh) {
            return $cache;
        }
        $cache = swiftai_settingDefaults();
        if (!swiftai_ensureTables()) {
            return $cache;
        }
        try {
            $db = new Conexion;
            $db->cdp_query("SELECT setting_key, setting_value FROM cdb_swiftai_settings");
            foreach ((array) $db->cdp_registros() as $r) {
                $cache[(string) $r->setting_key] = (string) $r->setting_value;
            }
        } catch (Throwable $e) {
            // defaults stand
        }
        return $cache;
    }

    function swiftai_setting($key)
    {
        $all = swiftai_settingsAll();
        return array_key_exists($key, $all) ? $all[$key] : '';
    }

    function swiftai_settingSet($key, $value, $userId = null)
    {
        if (!swiftai_ensureTables()) {
            return false;
        }
        $db = new Conexion;
        $db->cdp_query("INSERT INTO cdb_swiftai_settings (setting_key, setting_value, updated_by, updated_at)
            VALUES (:k, :v, :u, :t)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value),
                updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)");
        $db->bind(':k', (string) $key);
        $db->bind(':v', (string) $value);
        $db->bind(':u', $userId !== null ? (int) $userId : null);
        $db->bind(':t', swiftai_now());
        $ok = ($db->cdp_execute() !== false);
        swiftai_settingsAll(true);
        return $ok;
    }

    /** Models offered on the settings page (id => label). */
    function swiftai_models()
    {
        return [
            'claude-opus-5-5'   => 'Claude Opus 5.5 (best)',
            'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (faster)',
            'claude-haiku-5-5'  => 'Claude Haiku 5.5 (fastest)',
        ];
    }

    /** The API key: the server's ANTHROPIC_API_KEY wins, else the saved one. */
    function swiftai_apiKey()
    {
        $env = getenv('ANTHROPIC_API_KEY');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }
        return trim((string) swiftai_setting('api_key'));
    }

    function swiftai_apiKeyFromEnv()
    {
        $env = getenv('ANTHROPIC_API_KEY');
        return is_string($env) && trim($env) !== '';
    }

    function swiftai_libraryReady()
    {
        return is_file(dirname(__DIR__) . '/lib/swift_ai/vendor/autoload.php') && PHP_VERSION_ID >= 80100;
    }

    /** The chat bubble shows to customers. */
    function swiftai_enabled()
    {
        return (string) swiftai_setting('enabled') === '1';
    }

    /** The assistant can answer (switched on, key present, library installed). */
    function swiftai_aiReady()
    {
        return swiftai_enabled() && swiftai_apiKey() !== '' && swiftai_libraryReady();
    }

    /**
     * Why the assistant cannot answer, in words for the settings page
     * ('' when it can).
     */
    function swiftai_notReadyReason()
    {
        if (!swiftai_enabled()) {
            return 'The assistant is switched off, so customers do not see the chat.';
        }
        if (!swiftai_libraryReady()) {
            return PHP_VERSION_ID < 80100
                ? 'The server runs PHP ' . PHP_VERSION . '; the assistant needs PHP 8.1 or newer.'
                : 'The AI library is missing from lib/swift_ai/vendor. Upload that folder from the repository.';
        }
        if (swiftai_apiKey() === '') {
            return 'No Claude API key yet. Customers can still chat, but every chat goes to your team until a key is saved.';
        }
        return '';
    }
}

/* ------------------------------------------------------------------------
 * Who may do what
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_isCustomer')) {

    function swiftai_isCustomer($user)
    {
        if (!is_object($user) || empty($user->logged_in)) {
            return false;
        }
        require_once __DIR__ . '/rbac.php';
        return cdp_roleIsClient((int) $user->userlevel);
    }

    /** Settings, API key and the on/off switch: admins and super admins. */
    function swiftai_canManage($user)
    {
        if (!is_object($user) || empty($user->logged_in)) {
            return false;
        }
        require_once __DIR__ . '/rbac.php';
        $role = (int) $user->userlevel;
        return cdp_roleHasFlag($role, 'is_superadmin') || cdp_roleHasFlag($role, 'is_admin');
    }

    /** The inbox and the knowledge list: any staff member (not customers, not drivers). */
    function swiftai_canAnswer($user)
    {
        if (!is_object($user) || empty($user->logged_in) || swiftai_isCustomer($user)) {
            return false;
        }
        require_once __DIR__ . '/rbac.php';
        return cdp_dashboardType((int) $user->userlevel) !== 'driver';
    }
}

/* ------------------------------------------------------------------------
 * Conversations
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_openConversation')) {

    /** The customer's open conversation, or null. */
    function swiftai_openConversation($customerId)
    {
        if (!swiftai_ensureTables()) {
            return null;
        }
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_swiftai_conversations
                        WHERE customer_id = :c AND status <> 'closed'
                        ORDER BY id DESC LIMIT 1");
        $db->bind(':c', (int) $customerId);
        $row = $db->cdp_registro();
        return $row ?: null;
    }

    /** The open conversation, started when there is none. */
    function swiftai_conversationFor($customerId)
    {
        $conv = swiftai_openConversation($customerId);
        if ($conv) {
            return $conv;
        }
        $now = swiftai_now();
        $db = new Conexion;
        $db->cdp_query("INSERT INTO cdb_swiftai_conversations (customer_id, status, created_at, updated_at)
                        VALUES (:c, 'ai', :t, :t2)");
        $db->bind(':c', (int) $customerId);
        $db->bind(':t', $now);
        $db->bind(':t2', $now);
        $db->cdp_execute();
        return swiftai_conversation((int) $db->dbh->lastInsertId());
    }

    function swiftai_conversation($id)
    {
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_swiftai_conversations WHERE id = :id LIMIT 1");
        $db->bind(':id', (int) $id);
        $row = $db->cdp_registro();
        return $row ?: null;
    }

    /**
     * Adds a message and keeps the conversation's unread counters.
     * @param string $sender customer|ai|staff|system
     */
    function swiftai_addMessage($convId, $sender, $body, array $extra = [])
    {
        $db = new Conexion;
        $db->cdp_query("INSERT INTO cdb_swiftai_messages
                (conversation_id, sender, staff_id, body, knowledge_ids, model, input_tokens, output_tokens, created_at)
                VALUES (:c, :s, :st, :b, :k, :m, :it, :ot, :t)");
        $db->bind(':c', (int) $convId);
        $db->bind(':s', (string) $sender);
        $db->bind(':st', isset($extra['staff_id']) ? (int) $extra['staff_id'] : null);
        $db->bind(':b', (string) $body);
        $db->bind(':k', !empty($extra['knowledge_ids']) ? implode(',', array_map('intval', $extra['knowledge_ids'])) : null);
        $db->bind(':m', isset($extra['model']) ? (string) $extra['model'] : null);
        $db->bind(':it', isset($extra['input_tokens']) ? (int) $extra['input_tokens'] : null);
        $db->bind(':ot', isset($extra['output_tokens']) ? (int) $extra['output_tokens'] : null);
        $db->bind(':t', swiftai_now());
        $db->cdp_execute();
        $id = (int) $db->dbh->lastInsertId();

        // Staff see the chat as unread when the customer writes while a
        // person has it; the customer sees anything that is not their own.
        $set = "updated_at = :t";
        if ($sender === 'customer') {
            $set .= ", staff_unread = IF(status IN ('waiting','staff'), staff_unread + 1, staff_unread)";
        } else {
            $set .= ", customer_unread = customer_unread + 1";
        }
        $db->cdp_query("UPDATE cdb_swiftai_conversations SET $set WHERE id = :id");
        $db->bind(':t', swiftai_now());
        $db->bind(':id', (int) $convId);
        $db->cdp_execute();
        return $id;
    }

    /** Messages after $afterId, oldest first. */
    function swiftai_messages($convId, $afterId = 0, $limit = 200)
    {
        $db = new Conexion;
        $db->cdp_query("SELECT m.*, u.fname AS staff_fname
                        FROM cdb_swiftai_messages m
                        LEFT JOIN cdb_users u ON u.id = m.staff_id
                        WHERE m.conversation_id = :c AND m.id > :a
                        ORDER BY m.id ASC LIMIT " . (int) $limit);
        $db->bind(':c', (int) $convId);
        $db->bind(':a', (int) $afterId);
        return (array) $db->cdp_registros();
    }

    /**
     * @param string $status ai|waiting|staff|closed
     */
    function swiftai_setStatus($convId, $status, array $extra = [])
    {
        $sql = "UPDATE cdb_swiftai_conversations SET status = :s, updated_at = :t";
        if (array_key_exists('reason', $extra)) {
            $sql .= ", handover_reason = :r";
        }
        if (array_key_exists('assigned_to', $extra)) {
            $sql .= ", assigned_to = :a";
        }
        if ($status === 'closed') {
            $sql .= ", closed_at = :t2, staff_unread = 0";
        }
        if ($status === 'ai') {
            $sql .= ", staff_unread = 0";
        }
        $db = new Conexion;
        $db->cdp_query($sql . " WHERE id = :id");
        $db->bind(':s', (string) $status);
        $db->bind(':t', swiftai_now());
        if (array_key_exists('reason', $extra)) {
            $db->bind(':r', mb_substr((string) $extra['reason'], 0, 255));
        }
        if (array_key_exists('assigned_to', $extra)) {
            $db->bind(':a', $extra['assigned_to'] !== null ? (int) $extra['assigned_to'] : null);
        }
        if ($status === 'closed') {
            $db->bind(':t2', swiftai_now());
        }
        $db->bind(':id', (int) $convId);
        return $db->cdp_execute() !== false;
    }

    /** Customer messages in the last hour (the per-customer rate limit). */
    function swiftai_customerMessagesLastHour($customerId)
    {
        $db = new Conexion;
        $db->cdp_query("SELECT COUNT(*) AS n FROM cdb_swiftai_messages m
                        JOIN cdb_swiftai_conversations c ON c.id = m.conversation_id
                        WHERE c.customer_id = :c AND m.sender = 'customer'
                          AND m.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $db->bind(':c', (int) $customerId);
        $r = $db->cdp_registro();
        return $r ? (int) $r->n : 0;
    }

    /** Chats waiting for a person (the badge on the staff menu). */
    function swiftai_waitingCount()
    {
        if (!swiftai_ensureTables()) {
            return 0;
        }
        $db = new Conexion;
        $db->cdp_query("SELECT COUNT(*) AS n FROM cdb_swiftai_conversations
                        WHERE status = 'waiting' OR (status = 'staff' AND staff_unread > 0)");
        $r = $db->cdp_registro();
        return $r ? (int) $r->n : 0;
    }
}

/* ------------------------------------------------------------------------
 * Knowledge (what the assistant has learned)
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_knowledgeApproved')) {

    /**
     * Approved answers for the assistant's prompt, most used first, up to
     * $maxChars of text so the prompt stays a sensible size.
     */
    function swiftai_knowledgeApproved($maxChars = 60000)
    {
        if (!swiftai_ensureTables()) {
            return [];
        }
        $db = new Conexion;
        $db->cdp_query("SELECT id, question, answer FROM cdb_swiftai_knowledge
                        WHERE status = 'approved' AND answer IS NOT NULL AND answer <> ''
                        ORDER BY (helpful - unhelpful) DESC, used_count DESC, id ASC
                        LIMIT 1000");
        $out = [];
        $used = 0;
        foreach ((array) $db->cdp_registros() as $r) {
            $len = mb_strlen($r->question) + mb_strlen($r->answer);
            if ($used + $len > $maxChars) {
                break;
            }
            $used += $len;
            $out[] = $r;
        }
        // Stable order (by id) keeps the cached prompt prefix identical
        // between requests until the knowledge itself changes.
        usort($out, function ($a, $b) { return (int) $a->id <=> (int) $b->id; });
        return $out;
    }

    /** Keyword search over approved answers (for the assistant's search tool). */
    function swiftai_knowledgeSearch($query, $limit = 5)
    {
        $words = array_values(array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $query)),
            function ($w) { return mb_strlen($w) >= 3; }
        ));
        if (!$words) {
            return [];
        }
        $words = array_slice(array_unique($words), 0, 8);
        $score = [];
        $where = [];
        $db = new Conexion;
        foreach ($words as $i => $w) {
            $score[] = "(CASE WHEN LOWER(question) LIKE :w{$i} THEN 2 ELSE 0 END + CASE WHEN LOWER(answer) LIKE :x{$i} THEN 1 ELSE 0 END)";
            $where[] = "LOWER(question) LIKE :y{$i} OR LOWER(answer) LIKE :z{$i}";
        }
        $db->cdp_query("SELECT id, question, answer, (" . implode(' + ', $score) . ") AS score
                        FROM cdb_swiftai_knowledge
                        WHERE status = 'approved' AND answer IS NOT NULL AND answer <> ''
                          AND (" . implode(' OR ', $where) . ")
                        ORDER BY score DESC, used_count DESC LIMIT " . (int) $limit);
        foreach ($words as $i => $w) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w) . '%';
            foreach (['w', 'x', 'y', 'z'] as $p) {
                $db->bind(":{$p}{$i}", $like);
            }
        }
        return (array) $db->cdp_registros();
    }

    /**
     * Saves a question the assistant could not answer. A question already on
     * the list is counted again instead of listed twice.
     */
    function swiftai_knowledgeAddGap($question, $convId = null)
    {
        $question = trim(mb_substr((string) $question, 0, 1000));
        if ($question === '') {
            return 0;
        }
        $db = new Conexion;
        $db->cdp_query("SELECT id FROM cdb_swiftai_knowledge
                        WHERE status = 'gap' AND LOWER(question) = LOWER(:q) LIMIT 1");
        $db->bind(':q', $question);
        $hit = $db->cdp_registro();
        if ($hit) {
            $db->cdp_query("UPDATE cdb_swiftai_knowledge SET asked_count = asked_count + 1, updated_at = :t WHERE id = :id");
            $db->bind(':t', swiftai_now());
            $db->bind(':id', (int) $hit->id);
            $db->cdp_execute();
            return (int) $hit->id;
        }
        return swiftai_knowledgeInsert($question, null, 'gap', 'assistant', null, $convId);
    }

    /** @return int the new id */
    function swiftai_knowledgeInsert($question, $answer, $status, $source, $userId = null, $convId = null)
    {
        if (!swiftai_ensureTables()) {
            return 0;
        }
        $now = swiftai_now();
        $db = new Conexion;
        $db->cdp_query("INSERT INTO cdb_swiftai_knowledge
                (question, answer, status, source, conversation_id, created_by, updated_by, created_at, updated_at)
                VALUES (:q, :a, :s, :src, :c, :u, :u2, :t, :t2)");
        $db->bind(':q', trim((string) $question));
        $db->bind(':a', $answer !== null ? trim((string) $answer) : null);
        $db->bind(':s', (string) $status);
        $db->bind(':src', (string) $source);
        $db->bind(':c', $convId !== null ? (int) $convId : null);
        $db->bind(':u', $userId !== null ? (int) $userId : null);
        $db->bind(':u2', $userId !== null ? (int) $userId : null);
        $db->bind(':t', $now);
        $db->bind(':t2', $now);
        $db->cdp_execute();
        return (int) $db->dbh->lastInsertId();
    }

    function swiftai_knowledgeCountUse(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return;
        }
        $db = new Conexion;
        $db->cdp_query("UPDATE cdb_swiftai_knowledge SET used_count = used_count + 1
                        WHERE id IN (" . implode(',', $ids) . ")");
        $db->cdp_execute();
    }

    /** Thumbs up / down on a reply also scores the answers it was built from. */
    function swiftai_knowledgeScore(array $ids, $delta)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !in_array((int) $delta, [1, -1], true)) {
            return;
        }
        $col = $delta > 0 ? 'helpful' : 'unhelpful';
        $db = new Conexion;
        $db->cdp_query("UPDATE cdb_swiftai_knowledge SET $col = $col + 1 WHERE id IN (" . implode(',', $ids) . ")");
        $db->cdp_execute();
    }
}
