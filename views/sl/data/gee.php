<?php
/**
 * Mr. GEE on the phone: the voice screen (gee_voice.php) and "Where this came from" (gee_sources.php).
 * Customers talk to ajax/support/customer_ajax.php, staff and riders to ajax/ai_assistant/chat_ajax.php; both keep what
 * an answer was based on (cdb_cs_messages.meta, cdb_ai_messages.tools). A person only ever reads their own answers.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/querys.php';
require_once CDP_ROOT . '/helpers/support_king.php';
require_once CDP_ROOT . '/helpers/ai_assistant.php';
require_once CDP_ROOT . '/helpers/voice_presets.php';

/** A stored support time (support clock) as a Unix time; 0 when empty. */
function sl_geeTs($v): int
{
    return $v ? (int) cdp_csTs($v) : 0;
}

/** Message text as safe HTML: paragraphs, bullets and **bold** only. */
function sl_geeText(string $t): string
{
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', h(trim($t)));
    $t = preg_replace('/\[([^\]\n]+)\]\((https?:[^)\s]+|[a-z_]+\.php[^)\s]*)\)/', '$1', $t);
    return nl2br(preg_replace('/^\s*[-•]\s+/m', '• ', $t), false);
}

/** What a customer's answer was based on: [[icon, title, sub, href], ...]. */
function sl_geeCustomerSources(array $meta, string $at): array
{
    $when = 'Read ' . sl_ago(sl_geeTs($at));
    $out = [];
    $seen = [];
    $add = function (string $k, string $icon, string $t, string $s, string $href = '') use (&$out, &$seen) {
        if (isset($seen[$k])) return;
        $seen[$k] = 1;
        $out[] = [$icon, $t, $s, $href];
    };
    foreach ((array) ($meta['cards'] ?? []) as $c) {
        $ref = (string) ($c['ref'] ?? ($c['tracking'] ?? ''));
        if ($ref !== '') $add('r' . $ref, ($c['icon'] ?? '') === 'i-ship' ? 'ship' : 'box', $ref, trim((string) ($c['status'] ?? '') . ' · ' . $when, ' ·'), sl_route('LiveTracking', ['t' => $ref]));
    }
    foreach ((array) ($meta['sources'] ?? []) as $s) {
        $a = cdp_csOne("SELECT title, updated_at FROM cdb_cs_kb WHERE id = :i AND status = 'published' AND audience IN ('public','customer')", [':i' => (int) ($s['id'] ?? 0)]);
        $t = $a ? (string) $a->title : (string) ($s['title'] ?? 'Help article');
        $add('k' . (int) ($s['id'] ?? 0), 'book', 'Help article · ' . $t, $a ? 'Updated ' . sl_date(sl_geeTs($a->updated_at), 'j M Y') : 'No longer published', $a ? 'support.php?view=help&q=' . rawurlencode($t) : '');
    }
    if (!empty($meta['learned'])) $add('learned', 'users', 'Answers from our team', 'Checked by a person before use');
    $areas = [
        'list_records' => ['box', 'Your parcels', sl_route('MyParcels')], 'get_record' => ['box', 'Your parcels', sl_route('MyParcels')], 'system_overview' => ['box', 'Your parcels', sl_route('MyParcels')],
        'list_issues' => ['alert', 'Parcels with a problem', sl_route('MyParcels')], 'my_tickets' => ['ticket', 'Your requests', 'support.php?view=requests'], 'list_pages' => ['grid', 'Pages of this app', ''],
    ];
    $areas['finance_summary'] = ['receipt', 'Your bills', cdp_financeEnabled() ? sl_route('MyBills') : ''];
    foreach ((array) ($meta['tools'] ?? []) as $t) {
        $n = (string) ($t['name'] ?? '');
        if (isset($areas[$n]) && !empty($t['ok'])) $add($areas[$n][1], $areas[$n][0], $areas[$n][1], $when, $areas[$n][2]);
    }
    $byIntent = ['where' => 'list_records', 'eta' => 'list_records', 'owe' => 'finance_summary'];
    $i = (string) ($meta['intent'] ?? '');
    if (isset($byIntent[$i]) && !array_filter(array_keys($seen), fn($k) => $k[0] === 'r')) $add($areas[$byIntent[$i]][1], $areas[$byIntent[$i]][0], $areas[$byIntent[$i]][1], $when, $areas[$byIntent[$i]][2]);
    if ($i === 'pickup') $add('pickup', 'clock', 'Pickup hours and address', 'From our help articles and support hours', 'support.php?view=help');
    if ($i === 'myaddress') $add('addr', 'pin', 'Your shipping address', $when, 'client_virtual_mail_box_addresses.php');
    return $out;
}

/** Same for the staff assistant: [used, not used]. */
function sl_geeStaffSources(array $tools, string $at, $user): array
{
    require_once CDP_ROOT . '/helpers/ai_assistant_tools.php';
    $lists = ['shipments' => ['plane', 'courier_list.php'], 'pickups' => ['truck', 'pickup_list.php'], 'customer packages' => ['box', 'customer_packages_list.php'], 'packages' => ['box', 'customer_packages_list.php'],
        'consolidations' => ['layers', 'consolidate_list.php'], 'package consolidations' => ['ship', 'consolidate_package_list.php'], 'prealerts' => ['inbox', 'prealert_list.php']];
    $perm = ['courier_list.php' => 'view_shipment_list', 'pickup_list.php' => 'view_pickup_list', 'customer_packages_list.php' => 'view_package_list', 'consolidate_list.php' => 'view_consolidate_list',
        'consolidate_package_list.php' => 'view_consolidate_package_list', 'prealert_list.php' => 'prealert_list'];
    $icons = ['finance_summary' => 'dollar', 'find_customer' => 'users', 'recent_activity' => 'clock', 'list_issues' => 'alert', 'list_pages' => 'grid', 'list_statuses' => 'tag', 'system_overview' => 'chart', 'platform_activity' => 'activity', 'search_site' => 'search'];
    $areas = cdp_aiToolAreaLabels();
    $used = $not = [];
    foreach ($tools as $t) {
        if (!is_array($t)) continue;
        $n = (string) ($t['name'] ?? '');
        $detail = trim((string) ($t['detail'] ?? ($t['summary'] ?? '')));
        $mod = strtolower(trim(explode(' · ', $detail)[0]));
        [$ic, $url] = $lists[$mod] ?? [$icons[$n] ?? 'file', ''];
        if ($url !== '' && !$user->cdp_hasPermission($perm[$url])) $url = '';
        $label = ($areas[$n] ?? ucfirst(str_replace('_', ' ', $n))) . (isset($lists[$mod]) ? ' · ' . ucfirst($mod) : '');
        $rest = isset($lists[$mod]) ? trim(implode(' · ', array_slice(explode(' · ', $detail), 1))) : $detail;
        $key = $n . '|' . $detail;
        if (!empty($t['ok'])) $used[$key] = [$ic, $label, trim($rest . ' · read ' . sl_ago($at), ' ·'), $url];
        else $not[$key] = [$label, $rest];
    }
    return [array_values($used), array_values($not)];
}

/** One stored answer of this person with its question and sources, or null when it is not theirs. */
function sl_geeSources(int $id, $user): ?array
{
    $uid = (int) $_SESSION['userid'];
    if ($id < 1) return null;
    if (cdp_csIsCustomer($user)) {
        if (!cdp_csEnsureTables()) return null;
        $m = cdp_csOne("SELECT m.* FROM cdb_cs_messages m JOIN cdb_cs_conversations c ON c.id = m.conversation_id
            WHERE m.id = :i AND c.customer_id = :u AND m.author_type = 'king' AND m.visibility = 'public'", [':i' => $id, ':u' => $uid]);
        if (!$m) return null;
        $q = cdp_csOne("SELECT body FROM cdb_cs_messages WHERE conversation_id = :c AND id < :i AND author_type = 'customer' AND visibility = 'public' ORDER BY id DESC LIMIT 1", [':c' => (int) $m->conversation_id, ':i' => $id]);
        require_once CDP_ROOT . '/helpers/support_learn.php';
        return ['id' => $id, 'question' => $q ? (string) $q->body : '', 'answer' => (string) $m->body, 'used' => sl_geeCustomerSources(cdp_csDecode($m->meta), (string) $m->created_at), 'not' => [],
            'vote' => cdp_csLearnVotesFor([$id])[$id] ?? '', 'canVote' => true, 'back' => 'gee_voice.php', 'when' => sl_ago(sl_geeTs($m->created_at)), 'model' => ''];
    }
    if (!cdp_aiEnsureTables()) return null;
    $m = sl_row("SELECT m.* FROM cdb_ai_messages m JOIN cdb_ai_conversations c ON c.id = m.conversation_id
        WHERE m.id = :i AND c.user_id = :u AND c.is_deleted = 0 AND m.role = 'assistant'", [':i' => $id, ':u' => $uid]);
    if (!$m) return null;
    $q = sl_row("SELECT content FROM cdb_ai_messages WHERE conversation_id = :c AND id < :i AND role = 'user' ORDER BY id DESC LIMIT 1", [':c' => (int) $m->conversation_id, ':i' => $id]);
    [$used, $not] = sl_geeStaffSources(json_decode((string) $m->tools, true) ?: [], (string) $m->created_at, $user);
    return ['id' => $id, 'question' => $q ? (string) $q->content : '', 'answer' => (string) $m->content, 'used' => $used, 'not' => $not, 'vote' => '', 'canVote' => false,
        'back' => 'ai_assistant.php?c=' . (int) $m->conversation_id, 'when' => sl_ago($m->created_at), 'model' => ''];
}

/** "Your parcels, help article": the short line under an answer. */
function sl_geeFrom(?array $s): string
{
    if (!$s || !$s['used']) return '';
    $isRef = fn($x) => preg_match('/^[A-Z0-9][A-Z0-9-]*\d+[A-Z0-9-]*$/', $x[1]);
    $refs = array_filter($s['used'], $isRef);
    $rest = array_values(array_filter($s['used'], fn($x) => !$isRef($x)));
    $n = $refs ? [count($refs) === 1 ? reset($refs)[1] : count($refs) . ' of your parcels'] : [];
    foreach (array_slice($rest, 0, 3) as $x) $n[] = lcfirst($x[1]);
    return ucfirst(implode(', ', $n));
}

/** The latest answer of this person (0 when there is none), for the "Sources" row of the menu. */
function sl_geeLastAnswer($user): int
{
    $uid = (int) $_SESSION['userid'];
    if (cdp_csIsCustomer($user)) {
        return cdp_csEnsureTables() ? (int) sl_scalar("SELECT MAX(m.id) FROM cdb_cs_messages m JOIN cdb_cs_conversations c ON c.id = m.conversation_id WHERE c.customer_id = :u AND m.author_type = 'king' AND m.visibility = 'public'", [':u' => $uid]) : 0;
    }
    return cdp_aiEnsureTables() ? (int) sl_scalar("SELECT MAX(m.id) FROM cdb_ai_messages m JOIN cdb_ai_conversations c ON c.id = m.conversation_id WHERE c.user_id = :u AND c.is_deleted = 0 AND m.role = 'assistant'", [':u' => $uid]) : 0;
}

function sl_geeVoiceData($user, $core, $userData): array
{
    $uid = (int) $_SESSION['userid'];
    $customer = cdp_csIsCustomer($user);
    $preset = sl_voicePresets()[cdp_aiSetting('voice_name', 'gh_man')] ?? sl_voicePresets()['gh_man'];
    $tone = sl_voiceTones()[cdp_aiSetting('voice_tone', 'warm')] ?? sl_voiceTones()['warm'];
    $d = ['king' => cdp_kingName(), 'first' => trim((string) ($userData->fname ?? '')), 'customer' => $customer, 'conv' => 0, 'msgs' => [], 'asks' => [], 'live' => true, 'why' => '', 'person' => '',
        'voice' => $preset['label'] . ($preset['accent'] === 'gh' ? ' · Ghanaian accent' : '') . ' · ' . strtolower($tone['label']), 'last' => sl_geeLastAnswer($user)];
    if ($customer) {
        $d['live'] = cdp_csEnsureTables();
        if (!$d['live']) { $d['why'] = 'Support is not available right now. Please try again later.'; return $d; }
        $conv = cdp_csKingLiveConv($uid);
        if ($conv) {
            $d['conv'] = (int) $conv->id;
            foreach (array_slice(cdp_csMessages($conv->id, null, 'customer'), -6) as $m) {
                $king = $m['author_type'] === 'king';
                $d['msgs'][] = ['id' => $m['id'], 'me' => $m['author_type'] === 'customer', 'king' => $king, 'who' => $m['author'], 'html' => sl_geeText($m['body']), 'from' => $king ? sl_geeFrom(sl_geeSources($m['id'], $user)) : ''];
            }
        }
        foreach (cdp_csKingChips() as $c) {
            if ($c['intent'] === 'human' || ($c['intent'] === 'owe' && !cdp_financeEnabled())) continue;
            $d['asks'][] = ['q' => $c['label'], 'intent' => $c['intent']];
        }
        $p = cdp_csTeamPulse();
        $hours = trim((string) cdp_csSetting('business_hours', ''));
        $d['person'] = $p['typical_min'] ? 'Usually answers in ' . (int) $p['typical_min'] . ' min' : ($hours !== '' ? $hours : 'Our team replies in the chat');
        return $d;
    }
    require_once CDP_ROOT . '/views/sl/data/ai.php';
    $ai = sl_aiStaffData($user, $core, $userData);
    $d['live'] = $ai['configured'] && $ai['canUse'];
    if (!$d['live']) $d['why'] = $d['king'] . ' is not set up yet. ' . ($ai['canManage'] ? 'Choose a provider and add its key in the Mr. GEE centre on a computer.' : 'A super admin sets it up.');
    if ($ai['conv']) {
        $d['conv'] = $ai['conv']['id'];
        foreach (array_slice(cdp_aiMessages($d['conv']), -6) as $m) {
            $king = $m['role'] === 'assistant';
            $d['msgs'][] = ['id' => $m['id'], 'me' => !$king, 'king' => $king, 'who' => $d['king'], 'html' => sl_geeText($m['content']), 'from' => $king ? sl_geeFrom(sl_geeSources($m['id'], $user)) : ''];
        }
    }
    foreach (array_slice($ai['starters'], 0, 4) as $s) if (substr($s['label'], -3) !== '…') $d['asks'][] = ['q' => $s['label'], 'intent' => ''];
    return $d;
}
