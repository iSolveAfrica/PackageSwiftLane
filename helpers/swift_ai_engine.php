<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * Swift Lane AI - the conversation with Claude.
 *
 * One customer message -> swiftai_reply(): the conversation so far goes to
 * Claude with a set of read-only tools that only ever see THIS customer's
 * records (every query is filtered by the logged-in customer's id, whatever
 * the message says). Claude may call tools a few times, then answers.
 *
 * Tools:
 *   find_my_shipments   the customer's shipments and packages, newest first
 *   track               one tracking number (theirs only) with its history
 *   my_bills            consolidation bills and what is still owed
 *   my_account          name, locker number, overseas warehouse addresses
 *   search_answers      the knowledge the team has taught the assistant
 *   note_unanswered_question  lists a question for the team to answer
 *   hand_over_to_team   passes the chat to a person
 *
 * Also here: swiftai_learnFromStaffReply(), which turns a staff answer into
 * a reusable question + answer for next time.
 */

require_once __DIR__ . '/swift_ai.php';

if (!function_exists('swiftai_client')) {

    /** The Anthropic client (Swift Lane's own copy of the library). */
    function swiftai_client()
    {
        static $client = null;
        if ($client !== null) {
            return $client;
        }
        require_once dirname(__DIR__) . '/lib/swift_ai/vendor/autoload.php';
        $client = new \Anthropic\Client(
            apiKey: swiftai_apiKey(),
            // A customer is waiting on the other end: keep a hung request short.
            requestOptions: ['timeout' => 90, 'maxRetries' => 2]
        );
        return $client;
    }

    /** Server-side refusal fallback is offered on these models. */
    function swiftai_modelHasFallbacks($model)
    {
        return in_array($model, ['claude-opus-5-5', 'claude-sonnet-5-5'], true);
    }

    /**
     * One Messages API call. Uses the beta endpoint so a declined request is
     * retried server-side on a fallback model ("default" routing).
     */
    function swiftai_callClaude(array $params)
    {
        $client = swiftai_client();
        $model  = $params['model'];
        $args = [
            'model'     => $model,
            'maxTokens' => $params['maxTokens'] ?? 4000,
            'messages'  => $params['messages'],
        ];
        foreach (['system', 'tools', 'outputConfig'] as $k) {
            if (isset($params[$k])) {
                $args[$k] = $params[$k];
            }
        }
        if (swiftai_modelHasFallbacks($model)) {
            $args['fallbacks'] = 'default';
            $args['betas'] = ['server-side-fallback-2026-07-01'];
        }
        return $client->beta->messages->create(...$args);
    }

    /** Text of every text block in a response. */
    function swiftai_responseText($response)
    {
        $out = '';
        foreach ((array) $response->content as $block) {
            if (($block->type ?? '') === 'text') {
                $out .= $block->text;
            }
        }
        return trim($out);
    }

    /**
     * A response's content as request blocks for the next turn of the tool
     * loop, unchanged except as the fallback rules require: after a
     * mid-output fallback, thinking and tool_use blocks before the last
     * `fallback` block are left out; the fallback block stays in place.
     */
    function swiftai_echoContent($response)
    {
        $blocks = [];
        foreach ((array) $response->content as $block) {
            $arr = json_decode(json_encode($block), true);
            if (!is_array($arr)) {
                continue;
            }
            $arr = swiftai_dropNulls($arr);
            // "direct" is the default caller; echo only a non-default one.
            if (($arr['type'] ?? '') === 'tool_use') {
                if (($arr['caller']['type'] ?? '') === 'direct') {
                    unset($arr['caller']);
                }
                // json_decode(..., true) turns {} into []; the API needs an object.
                if (empty($arr['input'])) {
                    $arr['input'] = new stdClass();
                }
            }
            $blocks[] = $arr;
        }
        $lastFallback = -1;
        foreach ($blocks as $i => $b) {
            if (($b['type'] ?? '') === 'fallback') {
                $lastFallback = $i;
            }
        }
        if ($lastFallback > 0) {
            $keep = [];
            foreach ($blocks as $i => $b) {
                $t = $b['type'] ?? '';
                if ($i < $lastFallback && in_array($t, ['thinking', 'redacted_thinking', 'tool_use'], true)) {
                    continue;
                }
                $keep[] = $b;
            }
            $blocks = $keep;
        }
        return $blocks;
    }

    function swiftai_dropNulls(array $a)
    {
        foreach ($a as $k => $v) {
            if ($v === null) {
                unset($a[$k]);
            } elseif (is_array($v) && $v !== [] && array_keys($v) !== range(0, count($v) - 1)) {
                $a[$k] = swiftai_dropNulls($v);
            }
        }
        return $a;
    }
}

/* ------------------------------------------------------------------------
 * The prompt
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_systemPrompt')) {

    /**
     * The stable part of the system prompt: who the assistant is, how it
     * works, the business information and everything it has learned. Kept
     * byte-identical between requests (no dates, no customer data) so it is
     * served from the prompt cache.
     */
    function swiftai_systemPrompt($core = null)
    {
        $core = $core ?: new Core();
        $company = trim((string) ($core->site_name ?? 'Swift Lane'));
        $name    = trim((string) swiftai_setting('assistant_name')) ?: 'Swift Assistant';
        $info    = trim((string) swiftai_setting('business_info'));

        $p  = "You are {$name}, the customer service assistant for {$company}, a courier and logistics company. ";
        $p .= "You chat with logged-in customers in the web chat on the {$company} customer portal. ";
        $p .= "Customers ship goods with us: shipments, packages bought online and delivered to our overseas warehouses, consolidations (many packages shipped together by air or sea), pickups, and bills.\n\n";

        $p .= "How to help:\n";
        $p .= "- Use the tools to look up the customer's own records before answering anything about their shipments, packages, bills, locker number or warehouse addresses. Never guess a status, date, amount or address.\n";
        $p .= "- The tools only return this customer's records. If a tracking number is not found, say it is not on their account and ask them to check the number; do not discuss other people's shipments.\n";
        $p .= "- For general questions (rates, opening hours, how a service works, policies), use the team's answers below and the search_answers tool. Only state facts that come from the tools, the business information or the team's answers.\n";
        $p .= "- When you do not have the information to answer a general question, call note_unanswered_question with the question in general form (no personal details), tell the customer you will check with the team, and offer to pass the chat to a person.\n";
        $p .= "- Call hand_over_to_team when the customer asks for a person, is upset or complaining, reports something lost, damaged or wrong, needs a refund, a change to a shipment, a price agreement or anything else only staff can do, or when you are unsure. Tell the customer a team member will reply in this chat.\n";
        $p .= "- You cannot change records, take payments or make promises about delivery dates beyond what the records show.\n\n";

        $p .= "Style: friendly, short and clear, like a helpful person on WhatsApp. Plain text; short lists are fine. Reply in the customer's language. ";
        $p .= "Give the answer first, then any detail. Quote tracking numbers exactly. Show money with its currency as the tools give it.\n";

        if ($info !== '') {
            $p .= "\n<business_information>\n" . $info . "\n</business_information>\n";
        }

        $kb = swiftai_knowledgeApproved();
        if ($kb) {
            $p .= "\n<team_answers>\nAnswers the team has approved. Prefer these over anything else for general questions. Each has an id: pass the ids you relied on to cite_answers.\n";
            foreach ($kb as $k) {
                $p .= "<answer id=\"" . (int) $k->id . "\">\nQ: " . trim($k->question) . "\nA: " . trim($k->answer) . "\n</answer>\n";
            }
            $p .= "</team_answers>\n";
        }
        return $p;
    }

    /** The changing part: today's date and who the customer is. */
    function swiftai_customerContext($customer)
    {
        $c  = "Today is " . date('l j F Y, H:i') . ".\n";
        $c .= "You are chatting with " . trim((string) ($customer->fname ?? '') . ' ' . (string) ($customer->lname ?? ''));
        if (!empty($customer->locker)) {
            $c .= " (locker number " . $customer->locker . ")";
        }
        $c .= ".";
        return $c;
    }

    /** Tool definitions sent to Claude. */
    function swiftai_tools()
    {
        $tools = [
            [
                'name' => 'find_my_shipments',
                'description' => "List the customer's own shipments and packages, newest first, with tracking number, type, date, current status and expected arrival. Optional search text matches tracking numbers and statuses.",
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'search' => ['type' => 'string', 'description' => 'Part of a tracking number or a status word, e.g. "delivered". Empty for all.'],
                        'limit'  => ['type' => 'integer', 'description' => 'How many to return, 1-25. Default 10.'],
                    ],
                ],
            ],
            [
                'name' => 'track',
                'description' => "Full details and status history for one of the customer's tracking numbers (shipment or package), including the consolidation it travels in and its expected arrival.",
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'tracking_number' => ['type' => 'string', 'description' => 'The tracking number exactly as the customer gave it.'],
                    ],
                    'required' => ['tracking_number'],
                ],
            ],
            [
                'name' => 'my_account',
                'description' => "The customer's name, locker number, email, phone and the overseas warehouse addresses they should use when shopping online (with their locker number filled in).",
                'input_schema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
            [
                'name' => 'search_answers',
                'description' => "Search the answers the team has taught you, for general questions about the service. Use it when the team answers in your instructions do not cover the question.",
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['query' => ['type' => 'string']],
                    'required' => ['query'],
                ],
            ],
            [
                'name' => 'cite_answers',
                'description' => 'Record which team answers (by id) your reply relies on, so the team can see which answers help customers. Call it before your final reply whenever you used one.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['ids' => ['type' => 'array', 'items' => ['type' => 'integer']]],
                    'required' => ['ids'],
                ],
            ],
            [
                'name' => 'note_unanswered_question',
                'description' => 'Put a general question you could not answer on the list for the team, so they can teach you the answer. Write it as a general question without personal details.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['question' => ['type' => 'string']],
                    'required' => ['question'],
                ],
            ],
            [
                'name' => 'hand_over_to_team',
                'description' => 'Pass this chat to a person on the team. After this you stop answering and a team member replies in the same chat.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['reason' => ['type' => 'string', 'description' => 'One line for the team: what the customer needs.']],
                    'required' => ['reason'],
                ],
            ],
        ];

        require_once __DIR__ . '/finance_switch.php';
        if (cdp_financeEnabled()) {
            $tools[] = [
                'name' => 'my_bills',
                'description' => "The customer's bills for consolidated shipments: amount billed, discounts, paid and balance still owed, in GHS.",
                'input_schema' => ['type' => 'object', 'properties' => new stdClass()],
            ];
        }
        return $tools;
    }
}

/* ------------------------------------------------------------------------
 * Tools: every one is scoped to $customerId
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_runTool')) {

    /**
     * Runs one tool call. $state collects side effects (handover, cited ids).
     * @return string JSON for the tool_result
     */
    function swiftai_runTool($name, array $input, $customer, $conv, array &$state)
    {
        $cid = (int) $customer->id;
        switch ($name) {
            case 'find_my_shipments':
                return json_encode(swiftai_toolFindShipments($cid, (string) ($input['search'] ?? ''), (int) ($input['limit'] ?? 10)));
            case 'track':
                return json_encode(swiftai_toolTrack($cid, (string) ($input['tracking_number'] ?? '')));
            case 'my_account':
                return json_encode(swiftai_toolAccount($customer));
            case 'my_bills':
                return json_encode(swiftai_toolBills($cid));
            case 'search_answers':
                $rows = swiftai_knowledgeSearch((string) ($input['query'] ?? ''));
                $out = [];
                foreach ($rows as $r) {
                    $out[] = ['id' => (int) $r->id, 'question' => $r->question, 'answer' => $r->answer];
                }
                return json_encode($out ? ['answers' => $out] : ['answers' => [], 'note' => 'No team answer matches.']);
            case 'cite_answers':
                foreach ((array) ($input['ids'] ?? []) as $id) {
                    $state['knowledge_ids'][] = (int) $id;
                }
                return json_encode(['ok' => true]);
            case 'note_unanswered_question':
                if (empty($state['dry_run'])) {
                    swiftai_knowledgeAddGap((string) ($input['question'] ?? ''), (int) $conv->id ?: null);
                }
                return json_encode(['ok' => true, 'note' => 'Listed for the team.']);
            case 'hand_over_to_team':
                $state['handover'] = trim((string) ($input['reason'] ?? '')) ?: 'Customer needs a person.';
                return json_encode(['ok' => true, 'note' => 'A team member will reply in this chat. Tell the customer, briefly.']);
        }
        return json_encode(['error' => 'Unknown tool']);
    }

    function swiftai_loadQueries()
    {
        require_once __DIR__ . '/querys.php';
        require_once __DIR__ . '/consolidation_ref.php';
    }

    /** One shipment/package row as the assistant sees it. */
    function swiftai_shapeRecord($row, $isPackage)
    {
        swiftai_loadQueries();
        $eff = cdp_getEffectiveStatus($row->order_no, $row->status_courier, $row->is_consolidate ?? null, $isPackage);
        $eta = cdp_getEffectiveEta((int) $row->order_id, $row->order_no, $row->order_deli_time ?? null, $row->is_consolidate ?? null, $isPackage);
        $out = [
            'tracking_number' => (string) $row->order_prefix . (string) $row->order_no,
            'type'            => $isPackage ? 'package (online shopping)' : (((int) ($row->is_pickup ?? 0) === 1) ? 'pickup' : 'shipment'),
            'date'            => (string) ($row->order_date ?? ''),
            'status'          => $eff->mod_style !== '' ? $eff->mod_style : (string) ($row->status_label ?? ''),
        ];
        $eta = is_scalar($eta) ? trim((string) $eta) : '';
        if ($eta !== '' && strtoupper($eta) !== 'N/A') {
            $out['expected_arrival'] = $eta;
        }
        if ($eff->in_consolidation) {
            $out['travels_in_consolidation'] = (string) $eff->consolidate_code;
            $awb = cdp_consolidationAwb($eff->consolidate_code);
            if ($awb) {
                $out['consolidation_awb'] = (string) $awb;
            }
        }
        return $out;
    }

    function swiftai_toolFindShipments($cid, $search, $limit)
    {
        $limit = max(1, min(25, $limit ?: 10));
        $search = trim($search);
        $rows = [];
        foreach ([['cdb_add_order', false], ['cdb_customers_packages', true]] as $t) {
            list($table, $isPackage) = $t;
            $db = new Conexion;
            $db->cdp_query("SELECT a.*, s.mod_style AS status_label
                            FROM {$table} a
                            LEFT JOIN cdb_styles s ON s.id = a.status_courier
                            WHERE a.sender_id = :c AND a.status_courier <> 14
                            ORDER BY a.order_id DESC LIMIT 60");
            $db->bind(':c', (int) $cid);
            foreach ((array) $db->cdp_registros() as $r) {
                $rows[] = swiftai_shapeRecord($r, $isPackage);
            }
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $rows = array_values(array_filter($rows, function ($r) use ($needle) {
                return mb_strpos(mb_strtolower($r['tracking_number'] . ' ' . $r['status'] . ' ' . $r['type']), $needle) !== false;
            }));
        }
        usort($rows, function ($a, $b) { return strcmp($b['date'], $a['date']); });
        $total = count($rows);
        return ['count' => $total, 'showing' => array_slice($rows, 0, $limit)];
    }

    function swiftai_toolTrack($cid, $tracking)
    {
        $tracking = strtoupper(preg_replace('/\s+/', '', $tracking));
        if ($tracking === '') {
            return ['found' => false];
        }
        foreach ([['cdb_add_order', false], ['cdb_customers_packages', true]] as $t) {
            list($table, $isPackage) = $t;
            $db = new Conexion;
            $db->cdp_query("SELECT a.*, s.mod_style AS status_label
                            FROM {$table} a
                            LEFT JOIN cdb_styles s ON s.id = a.status_courier
                            WHERE a.sender_id = :c AND a.status_courier <> 14
                              AND (UPPER(CONCAT(a.order_prefix, a.order_no)) = :t OR a.order_no = :n)
                            LIMIT 1");
            $db->bind(':c', (int) $cid);
            $db->bind(':t', $tracking);
            $db->bind(':n', $tracking);
            $row = $db->cdp_registro();
            if (!$row) {
                continue;
            }
            $out = swiftai_shapeRecord($row, $isPackage);
            $code = (string) $row->order_prefix . (string) $row->order_no;

            $db->cdp_query("SELECT ct.t_date, ct.comments, s.mod_style AS status
                            FROM cdb_courier_track ct
                            LEFT JOIN cdb_styles s ON s.id = ct.status_courier
                            WHERE ct.order_track = :o ORDER BY ct.id ASC LIMIT 40");
            $db->bind(':o', $code);
            $hist = [];
            foreach ((array) $db->cdp_registros() as $h) {
                $hist[] = array_filter(['date' => (string) $h->t_date, 'status' => (string) $h->status, 'note' => trim(strip_tags((string) $h->comments))]);
            }
            $out['history'] = $hist;

            $itemTable = $isPackage ? 'cdb_customers_packages_detail' : 'cdb_add_order_item';
            try {
                $db->cdp_query("SELECT order_item_description FROM {$itemTable} WHERE order_id = :id LIMIT 20");
                $db->bind(':id', (int) $row->order_id);
                $items = [];
                foreach ((array) $db->cdp_registros() as $it) {
                    $d = trim(strip_tags((string) $it->order_item_description));
                    if ($d !== '') {
                        $items[] = $d;
                    }
                }
                if ($items) {
                    $out['items'] = $items;
                }
            } catch (Throwable $e) {
                // item list is a nice-to-have
            }
            $out['found'] = true;
            return $out;
        }
        return ['found' => false, 'note' => 'No shipment or package with that number on this customer\'s account.'];
    }

    function swiftai_toolAccount($customer)
    {
        $out = [
            'name'          => trim((string) ($customer->fname ?? '') . ' ' . (string) ($customer->lname ?? '')),
            'locker_number' => (string) ($customer->locker ?? ''),
            'email'         => (string) ($customer->email ?? ''),
            'phone'         => (string) ($customer->phone ?? ''),
            'warehouse_addresses' => [],
        ];
        try {
            $core = new Core();
            if (method_exists($core, 'cdp_getVirtualMailboxes')) {
                foreach ((array) $core->cdp_getVirtualMailboxes('') as $mb) {
                    $addr = preg_replace('/\(?locker\s*ID\)?/i', ' (' . (string) ($customer->locker ?? '') . ') ', (string) $mb->address);
                    $out['warehouse_addresses'][] = [
                        'country' => (string) $mb->country,
                        'address' => trim(preg_replace('/\s+/', ' ', strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], "\n", $addr)))),
                    ];
                }
            }
        } catch (Throwable $e) {
            // addresses are optional
        }
        return $out;
    }

    function swiftai_toolBills($cid)
    {
        require_once __DIR__ . '/finance_switch.php';
        if (!cdp_financeEnabled()) {
            return ['note' => 'Bills are not available.'];
        }
        require_once __DIR__ . '/fs_payments.php';
        swiftai_loadQueries();
        $db = new Conexion;
        $db->cdp_query("SELECT b.consolidate_id, b.amount_ghs, b.billed_at, c.c_prefix, c.c_no,
                           COALESCE((SELECT SUM(" . cdp_fsMoneyExpr('p') . ") FROM cdb_fs_payments p
                                     WHERE p.consolidate_id = b.consolidate_id AND p.sender_id = b.sender_id
                                       AND " . cdp_fsMoneySqlFilter('p') . "), 0) AS paid_ghs,
                           COALESCE((SELECT SUM(d.amount_ghs) FROM cdb_fs_discounts d
                                     WHERE d.consolidate_id = b.consolidate_id AND d.sender_id = b.sender_id), 0) AS discount_ghs
                        FROM cdb_consolidate_customer_billing b
                        LEFT JOIN cdb_consolidate c ON c.consolidate_id = b.consolidate_id
                        WHERE b.sender_id = :sid
                        ORDER BY b.billed_at DESC LIMIT 30");
        $db->bind(':sid', (int) $cid);
        $bills = [];
        $owed = 0.0;
        foreach ((array) $db->cdp_registros() as $r) {
            $billed   = round((float) $r->amount_ghs, 2);
            $discount = round((float) $r->discount_ghs, 2);
            $paid     = round((float) $r->paid_ghs, 2);
            $net      = round(max(0, $billed - $discount), 2);
            $balance  = round(max(0, $net - $paid), 2);
            $owed    += $balance;
            $bills[] = [
                'consolidation' => cdp_consolidationRef($r),
                'billed_on'     => (string) $r->billed_at,
                'billed_ghs'    => $billed,
                'discount_ghs'  => $discount,
                'paid_ghs'      => $paid,
                'balance_ghs'   => $balance,
                'settled'       => $balance <= 0.005,
            ];
        }
        return ['currency' => 'GHS', 'total_owed' => round($owed, 2), 'bills' => $bills,
                'how_to_pay' => 'Customers can see and pay bills on the "My Bills" page of the portal.'];
    }
}

/* ------------------------------------------------------------------------
 * The reply
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_reply')) {

    /**
     * The conversation so far as API messages: customer = user; assistant
     * and staff = assistant. Roles alternate and the list starts with the
     * customer, as the API requires.
     */
    function swiftai_historyMessages($convId)
    {
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM (
                            SELECT m.id, m.sender, m.body, u.fname AS staff_fname
                            FROM cdb_swiftai_messages m
                            LEFT JOIN cdb_users u ON u.id = m.staff_id
                            WHERE m.conversation_id = :c
                            ORDER BY m.id DESC LIMIT 40
                        ) t ORDER BY id ASC");
        $db->bind(':c', (int) $convId);
        $msgs = [];
        foreach ((array) $db->cdp_registros() as $m) {
            if ($m->sender === 'system') {
                continue;
            }
            $role = $m->sender === 'customer' ? 'user' : 'assistant';
            $text = (string) $m->body;
            if ($m->sender === 'staff') {
                $text = '[Reply from ' . (trim((string) $m->staff_fname) ?: 'a team member') . ' on the team] ' . $text;
            }
            if ($msgs && $msgs[count($msgs) - 1]['role'] === $role) {
                $msgs[count($msgs) - 1]['content'] .= "\n\n" . $text;
            } else {
                $msgs[] = ['role' => $role, 'content' => $text];
            }
        }
        while ($msgs && $msgs[0]['role'] !== 'user') {
            array_shift($msgs);
        }
        return $msgs;
    }

    /**
     * Answers the customer's latest message.
     *
     * @return array{ok:bool, text:string, handover:?string, knowledge_ids:int[], model?:string,
     *               input_tokens?:int, output_tokens?:int, error?:string}
     */
    function swiftai_reply($conv, $customer, ?array $messages = null)
    {
        // $messages: a ready conversation (the staff "try it" box); otherwise
        // the stored conversation is read.
        $messages = $messages ?? swiftai_historyMessages((int) $conv->id);
        if (!$messages || $messages[count($messages) - 1]['role'] !== 'user') {
            return ['ok' => false, 'text' => '', 'handover' => null, 'knowledge_ids' => [], 'error' => 'nothing_to_answer'];
        }

        $model  = (string) swiftai_setting('model') ?: 'claude-opus-5-5';
        $effort = (string) swiftai_setting('effort') ?: 'low';
        $system = [
            ['type' => 'text', 'text' => swiftai_systemPrompt(), 'cache_control' => ['type' => 'ephemeral']],
            ['type' => 'text', 'text' => swiftai_customerContext($customer)],
        ];
        $tools = swiftai_tools();
        $state = ['handover' => null, 'knowledge_ids' => [], 'dry_run' => empty($conv->id)];
        $inTok = 0;
        $outTok = 0;
        $served = $model;

        for ($turn = 0; $turn < 8; $turn++) {
            $response = swiftai_callClaude([
                'model'        => $model,
                'maxTokens'    => 8000,
                'system'       => $system,
                'tools'        => $tools,
                'messages'     => $messages,
                'outputConfig' => ['effort' => $effort],
            ]);
            $inTok  += (int) ($response->usage->inputTokens ?? 0);
            $outTok += (int) ($response->usage->outputTokens ?? 0);
            $served = (string) ($response->model ?? $model);
            $stop   = (string) ($response->stopReason ?? '');

            if ($stop === 'refusal') {
                return ['ok' => true, 'handover' => 'The assistant could not answer this message.', 'knowledge_ids' => [],
                        'text' => "I can't help with that one here, so I've passed your message to our team. Someone will reply in this chat.",
                        'model' => $served, 'input_tokens' => $inTok, 'output_tokens' => $outTok];
            }

            $toolUses = [];
            foreach ((array) $response->content as $block) {
                if (($block->type ?? '') === 'tool_use') {
                    $toolUses[] = $block;
                }
            }

            if ($stop !== 'tool_use' || !$toolUses) {
                $text = swiftai_responseText($response);
                if ($text === '') {
                    $text = $state['handover']
                        ? "I've passed this to our team. Someone will reply in this chat shortly."
                        : "Sorry, I didn't get that. Could you say it another way?";
                }
                return ['ok' => true, 'text' => $text, 'handover' => $state['handover'],
                        'knowledge_ids' => array_values(array_unique($state['knowledge_ids'])),
                        'model' => $served, 'input_tokens' => $inTok, 'output_tokens' => $outTok];
            }

            $messages[] = ['role' => 'assistant', 'content' => swiftai_echoContent($response)];
            $results = [];
            foreach ($toolUses as $tu) {
                $input = is_array($tu->input) ? $tu->input : (array) json_decode(json_encode($tu->input), true);
                try {
                    $out = swiftai_runTool((string) $tu->name, $input, $customer, $conv, $state);
                    $results[] = ['type' => 'tool_result', 'tool_use_id' => $tu->id, 'content' => $out];
                } catch (Throwable $e) {
                    error_log('[swift_ai] tool ' . $tu->name . ': ' . $e->getMessage());
                    $results[] = ['type' => 'tool_result', 'tool_use_id' => $tu->id, 'is_error' => true,
                                  'content' => 'The lookup failed. Tell the customer you could not check right now.'];
                }
            }
            $messages[] = ['role' => 'user', 'content' => $results];
        }

        return ['ok' => true, 'handover' => 'The assistant needed too many steps for this question.', 'knowledge_ids' => [],
                'text' => "Let me get a team member to help with this. Someone will reply in this chat.",
                'model' => $served, 'input_tokens' => $inTok, 'output_tokens' => $outTok];
    }

    /** Words for an API error, for the staff settings page. */
    function swiftai_describeError(Throwable $e)
    {
        $cls = get_class($e);
        if (strpos($cls, 'AuthenticationException') !== false) {
            return 'The Claude API key was refused. Check it on the AI Assistant settings.';
        }
        if (strpos($cls, 'PermissionDeniedException') !== false) {
            return 'The API key does not have access to this model.';
        }
        if (strpos($cls, 'PaymentRequiredException') !== false) {
            return 'The Anthropic account is out of credit.';
        }
        if (strpos($cls, 'RateLimitException') !== false) {
            return 'Too many requests to Claude right now (rate limit).';
        }
        if (strpos($cls, 'NotFoundException') !== false) {
            return 'The chosen model is not available to this API key.';
        }
        if (strpos($cls, 'BadRequestException') !== false) {
            return 'Claude rejected the request: ' . mb_substr($e->getMessage(), 0, 300);
        }
        if (strpos($cls, 'APIConnectionException') !== false || strpos($cls, 'Timeout') !== false) {
            return 'Could not reach the Claude API from this server (network or timeout).';
        }
        if (strpos($cls, 'OverloadedException') !== false || strpos($cls, 'InternalServerException') !== false
            || strpos($cls, 'ServiceUnavailableException') !== false) {
            return 'Claude is busy right now; try again in a moment.';
        }
        return mb_substr($e->getMessage(), 0, 300);
    }

    /** A small request that proves the key and model work. */
    function swiftai_testConnection()
    {
        try {
            $model = (string) swiftai_setting('model') ?: 'claude-opus-5-5';
            $r = swiftai_callClaude([
                'model'        => $model,
                'maxTokens'    => 200,
                'messages'     => [['role' => 'user', 'content' => 'Reply with the single word: ready']],
                'outputConfig' => ['effort' => 'low'],
            ]);
            return ['ok' => true, 'message' => 'Connected. ' . $r->model . ' replied: "' . mb_substr(swiftai_responseText($r), 0, 60) . '"'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => swiftai_describeError($e)];
        }
    }
}

/* ------------------------------------------------------------------------
 * Learning from staff answers
 * --------------------------------------------------------------------- */

if (!function_exists('swiftai_learnFromStaffReply')) {

    /**
     * Turns what the customer asked and what staff answered into a general
     * question + answer the assistant can reuse with every customer. Answers
     * that only make sense for this one customer (their parcel, their bill)
     * are not saved. Personal details are never saved.
     *
     * @return int the new knowledge id, or 0
     */
    function swiftai_learnFromStaffReply($convId, $staffId)
    {
        if (!swiftai_aiReady()) {
            return 0;
        }
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM (
                            SELECT id, sender, body FROM cdb_swiftai_messages
                            WHERE conversation_id = :c AND sender IN ('customer','staff')
                            ORDER BY id DESC LIMIT 12
                        ) t ORDER BY id ASC");
        $db->bind(':c', (int) $convId);
        $rows = (array) $db->cdp_registros();
        if (!$rows || end($rows)->sender !== 'staff') {
            return 0;
        }
        $transcript = '';
        foreach ($rows as $r) {
            $transcript .= ($r->sender === 'customer' ? 'Customer: ' : 'Staff: ') . trim($r->body) . "\n";
        }

        $prompt = "Below is the end of a customer service chat at a courier company. A staff member has just answered the customer.\n\n"
            . "<chat>\n" . $transcript . "</chat>\n\n"
            . "Decide whether the staff member's latest answer contains general knowledge that would help answer OTHER customers in future "
            . "(for example prices, rules, opening hours, how a service works, where to drop off, how long shipping takes). "
            . "If it only concerns this customer's own shipment, payment or account, it is not reusable.\n"
            . "If reusable, write one general question a customer might ask and the answer, based only on what the staff member said. "
            . "Remove names, phone numbers, tracking numbers, amounts owed and any other personal details. Keep company facts such as published prices.";

        try {
            $model = (string) swiftai_setting('model') ?: 'claude-opus-5-5';
            $r = swiftai_callClaude([
                'model'        => $model,
                'maxTokens'    => 2000,
                'messages'     => [['role' => 'user', 'content' => $prompt]],
                'outputConfig' => [
                    'effort' => 'low',
                    'format' => [
                        'type'   => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'reusable' => ['type' => 'boolean'],
                                'question' => ['type' => 'string'],
                                'answer'   => ['type' => 'string'],
                            ],
                            'required' => ['reusable', 'question', 'answer'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
            ]);
            if (($r->stopReason ?? '') === 'refusal') {
                return 0;
            }
            $data = json_decode(swiftai_responseText($r), true);
        } catch (Throwable $e) {
            error_log('[swift_ai] learn: ' . $e->getMessage());
            return 0;
        }
        if (!is_array($data) || empty($data['reusable'])) {
            return 0;
        }
        $q = trim((string) ($data['question'] ?? ''));
        $a = trim((string) ($data['answer'] ?? ''));
        if ($q === '' || $a === '') {
            return 0;
        }
        // Already known (same question, any status): keep the list free of repeats.
        $db->cdp_query("SELECT id FROM cdb_swiftai_knowledge WHERE LOWER(question) = LOWER(:q) LIMIT 1");
        $db->bind(':q', $q);
        if ($db->cdp_registro()) {
            return 0;
        }
        $status = swiftai_setting('learn_mode') === 'review' ? 'pending' : 'approved';
        return swiftai_knowledgeInsert($q, $a, $status, 'learned', $staffId, $convId);
    }
}
