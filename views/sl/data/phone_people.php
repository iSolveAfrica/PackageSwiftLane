<?php
/**
 * Small helpers for the phone screens of the people and finance pages (views/sl/phone/*, by ph-people).
 * Only reads what the matching web page already shows; every query is scoped like the web page.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';

/** Previous / next links for a paged phone list (same "page" parameter as the web table). */
function sl_ppPager(int $page, int $per, int $count): string
{
    $pages = max(1, (int) ceil($count / max(1, $per)));
    if ($pages <= 1) return '';
    $prev = $page > 1 ? '<a href="' . h(sl_url(['page' => $page - 1 > 1 ? $page - 1 : null])) . '" aria-label="Previous page"><i class="ic ic-sm i-left" aria-hidden="true"></i>Previous</a>' : '<span class="pp-off" aria-hidden="true">Previous</span>';
    $next = $page < $pages ? '<a href="' . h(sl_url(['page' => $page + 1])) . '" aria-label="Next page">Next<i class="ic ic-sm i-right" aria-hidden="true"></i></a>' : '<span class="pp-off" aria-hidden="true">Next</span>';
    return '<nav class="pp-pg" aria-label="Pages">' . $prev . '<span>Page ' . $page . ' of ' . $pages . '</span>' . $next . '</nav>';
}

/**
 * Staff & branches, phone: today's shifts of one branch (helpers/staffops.php, scoped by cdp_staffScopeSql
 * inside cdp_staffShifts, the same as the Shifts tab of the web page).
 */
function sl_ppStaffHub(int $branchId): array
{
    $branches = [];
    foreach (cdp_staffBranches(true) as $b) $branches[] = ['id' => (int) $b->id, 'name' => (string) $b->name, 'n' => (int) ($b->staff_count ?? 0)];
    if ($branchId && !in_array($branchId, array_column($branches, 'id'), true)) $branchId = 0;
    $today = date('Y-m-d');
    $rows = [];
    $on = 0; $late = 0; $total = 0;
    foreach (cdp_staffShifts($today, $today, $branchId) as $s) {
        $total++;
        $name = trim((string) $s->staff_name) ?: 'Staff';
        $lateMin = $s->check_in_at ? (int) floor((strtotime((string) $s->check_in_at) - strtotime($today . ' ' . $s->start_time)) / 60) : 0;
        if ($s->status === 'checked_in') $on++;
        if ($s->check_in_at && $lateMin > 0) $late++;
        if ($s->status === 'checked_in') $pill = $lateMin > 0 ? ['Late ' . $lateMin . ' min', 'pending'] : ['On', 'delivered'];
        elseif ($s->status === 'completed') $pill = ['Done', 'plain'];
        elseif ($s->status === 'scheduled') $pill = strtotime($today . ' ' . $s->start_time) < time() ? ['Not in', 'overdue'] : ['Planned', 'plain'];
        else $pill = [ucfirst((string) $s->status), 'plain'];
        $when = $s->check_in_at ? 'In ' . date('H:i', strtotime((string) $s->check_in_at)) : substr((string) $s->start_time, 0, 5) . '–' . substr((string) $s->end_time, 0, 5);
        $rows[] = ['id' => (int) $s->id, 'open' => $s->status === 'scheduled', 'branch' => $s->branch_id !== null ? (int) $s->branch_id : null, 'name' => $name, 'ini' => sl_initials($name), 'sub' => $when . ($s->note ? ' · ' . $s->note : ($branchId ? '' : ' · ' . ($s->branch_name ?: 'No branch'))), 'pill' => $pill];
    }
    return ['branches' => $branches, 'branch' => $branchId, 'rows' => $rows, 'on' => $on, 'late' => $late, 'total' => $total];
}

/**
 * Staff activity, phone: the newest actions of everyone the viewer may see ($people comes from sl_saPeople(), so the
 * scope is the web page's). $span: live (last hour) | today | week.
 */
function sl_ppTeamFeed(array $people, string $span, int $max = 30): array
{
    $ids = array_map('intval', array_column($people, 'id'));
    if (!$ids || !cdp_activityTableReady()) return [];
    $from = ['live' => date('Y-m-d H:i:s', time() - 3600), 'today' => date('Y-m-d 00:00:00'), 'week' => date('Y-m-d 00:00:00', strtotime('monday this week'))][$span] ?? date('Y-m-d 00:00:00');
    $byId = array_column($people, null, 'id');
    $out = [];
    foreach (sl_rows("SELECT id, user_id, verb, module, summary, action_label, entity_label, created_at FROM cdb_activity_log WHERE user_id IN (" . implode(',', $ids) . ") AND created_at >= :f AND verb <> 'view' AND COALESCE(entity_type, '') <> 'protected_area' AND " . cdp_activityNoiseSql() . ' ORDER BY id DESC LIMIT 200', [':f' => $from]) as $r) {
        $who = $byId[(int) $r->user_id] ?? null;
        if (!$who) continue;
        $what = trim((string) ($r->summary ?: $r->action_label)) ?: 'Used the app';
        $last = count($out) - 1;
        // the same action repeated by the same person reads as one line
        if ($last >= 0 && $out[$last]['id'] === (int) $r->user_id && $out[$last]['what'] === $what) { $out[$last]['n']++; continue; }
        if (count($out) >= $max) break;
        $out[] = ['id' => (int) $r->user_id, 'name' => $who['name'], 'ini' => $who['ini'], 'what' => $what, 'where' => cdp_activityModuleLabel((string) $r->module), 'verb' => (string) $r->verb, 'ago' => sl_ago($r->created_at), 'n' => 1];
    }
    return $out;
}

/** Sums per day for the last $n days, oldest first. $from: "table alias WHERE ..." built from code only. */
function sl_ppDays(string $from, string $col, string $val = 'COUNT(*)', int $n = 12): array
{
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) $out[date('Y-m-d', strtotime("-$i day"))] = 0;
    foreach (sl_rows("SELECT DATE($col) AS d, $val AS n FROM $from AND $col >= CURDATE() - INTERVAL " . ($n - 1) . " DAY GROUP BY DATE($col)") as $r) if (isset($out[$r->d])) $out[$r->d] = (float) $r->n;
    return array_values($out);
}
