<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * HR & Payroll, part 2: office locations and attendance, performance
 * appraisals, training, discipline / grievance cases, exits with final
 * settlement, and insights (payroll anomalies and attrition risk).
 * Tables: migrations/2026_12_01_hrm_people_ops.sql.
 */

require_once __DIR__ . '/payroll.php';
require_once __DIR__ . '/hr_access.php';

// ---------------------------------------------------------------------------
// Office locations and attendance
// ---------------------------------------------------------------------------

if (!function_exists('hr_branchGeoList')) {

    function hr_branchGeoList()
    {
        return cdp_opsQ("SELECT b.id branch_id, b.code, b.name, b.city, c.name country_name, g.lat, g.lng, g.radius_m, g.updated_at,
                                (SELECT COUNT(*) FROM cdb_hr_employees e WHERE e.branch_id = b.id AND e.status = 'active') staff
                         FROM cdb_staff_branches b LEFT JOIN cdb_staff_countries c ON c.id = b.country_id LEFT JOIN cdb_hr_branch_geo g ON g.branch_id = b.id
                         WHERE b.active = 1 ORDER BY c.name, b.name");
    }

    function hr_branchGeoSave(array $in)
    {
        $b = (int) ($in['branch_id'] ?? 0);
        $lat = trim((string) ($in['lat'] ?? ''));
        $lng = trim((string) ($in['lng'] ?? ''));
        if ($b <= 0) {
            return ['ok' => false, 'error' => 'Choose the branch.'];
        }
        if ($lat === '' && $lng === '') {
            cdp_opsX("DELETE FROM cdb_hr_branch_geo WHERE branch_id = :b", [':b' => $b]);
            hr_audit('signin', 'update', "Office location removed for branch #{$b}", 'hr_branch_geo', $b);
            return ['ok' => true, 'message' => 'Location removed.'];
        }
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return ['ok' => false, 'errors' => ['lat' => 'Enter latitude and longitude in degrees, e.g. 5.6037 and -0.1870.']];
        }
        $radius = trim((string) ($in['radius_m'] ?? '')) === '' ? null : max(10, min(2000, (int) $in['radius_m']));
        $r = cdp_opsX("INSERT INTO cdb_hr_branch_geo (branch_id, lat, lng, radius_m, updated_by, updated_at) VALUES (:b, :lat, :lng, :r, :by, NOW())
                       ON DUPLICATE KEY UPDATE lat = VALUES(lat), lng = VALUES(lng), radius_m = VALUES(radius_m), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)",
            [':b' => $b, ':lat' => round((float) $lat, 7), ':lng' => round((float) $lng, 7), ':r' => $radius, ':by' => hr_uid()]);
        hr_audit('signin', 'update', "Office location set for branch #{$b}: {$lat}, {$lng}" . ($radius ? " ({$radius} m)" : ''), 'hr_branch_geo', $b);
        return ['ok' => $r['ok'], 'message' => 'Office location saved.'];
    }

    function hr_attendance(array $f)
    {
        $from = hr_date($f['from'] ?? '') ?: date('Y-m-d', strtotime('-6 days'));
        $to = hr_date($f['to'] ?? '') ?: hr_today();
        $w = 'a.work_date BETWEEN :f AND :t';
        $b = [':f' => $from, ':t' => $to];
        foreach (['user_id', 'branch_id'] as $k) {
            if (!empty($f[$k])) {
                $w .= " AND a.$k = :$k";
                $b[":$k"] = (int) $f[$k];
            }
        }
        if (!empty($f['status'])) {
            $w .= ' AND a.status = :s';
            $b[':s'] = (string) $f['status'];
        }
        $rows = cdp_opsQ("SELECT a.id, a.user_id, a.branch_id, a.work_date, a.status, a.sign_in_at, a.sign_out_at, a.last_seen_at, a.sign_out_reason, a.distance_m, a.accuracy_m, a.minutes, a.note, a.ip,
                                 TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, br.name branch_name
                          FROM cdb_hr_attendance a JOIN cdb_users u ON u.id = a.user_id LEFT JOIN cdb_staff_branches br ON br.id = a.branch_id
                          WHERE $w ORDER BY a.sign_in_at DESC LIMIT 1000", $b);
        $active = (int) cdp_opsVal("SELECT COUNT(DISTINCT user_id) FROM cdb_hr_attendance WHERE sign_out_at IS NULL AND status IN ('ok','exempt') AND work_date = CURDATE()");
        $byDay = cdp_opsQ("SELECT work_date label, COUNT(DISTINCT CASE WHEN status IN ('ok','exempt') THEN user_id END) present, SUM(status = 'denied') denied,
                                  ROUND(SUM(CASE WHEN status IN ('ok','exempt') THEN COALESCE(minutes,0) END)/60, 1) hours
                           FROM cdb_hr_attendance WHERE work_date BETWEEN :f AND :t GROUP BY work_date ORDER BY work_date", [':f' => $from, ':t' => $to]);
        $staff = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE status = 'active'");
        $today = cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, b.name branch_name,
                                  (SELECT MIN(sign_in_at) FROM cdb_hr_attendance x WHERE x.user_id = e.user_id AND x.work_date = CURDATE() AND x.status IN ('ok','exempt')) first_in,
                                  (SELECT COUNT(*) FROM cdb_hr_leave_requests l WHERE l.user_id = e.user_id AND l.status = 'approved' AND CURDATE() BETWEEN l.start_date AND l.end_date) on_leave
                           FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id WHERE e.status = 'active' ORDER BY u.fname");
        return ['rows' => $rows, 'from' => $from, 'to' => $to, 'active_now' => $active, 'by_day' => $byDay, 'staff' => $staff, 'today' => $today,
            'offices_missing' => (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_staff_branches b WHERE b.active = 1 AND NOT EXISTS (SELECT 1 FROM cdb_hr_branch_geo g WHERE g.branch_id = b.id)"),
            'config' => array_diff_key(hr_accessConfig(true), ['_t' => 1])];
    }
}

// ---------------------------------------------------------------------------
// Performance appraisals
// ---------------------------------------------------------------------------

if (!function_exists('hr_cycles')) {

    function hr_cycles()
    {
        return cdp_opsQ("SELECT c.*, (SELECT COUNT(*) FROM cdb_hr_appraisals a WHERE a.cycle_id = c.id) total,
                                (SELECT COUNT(*) FROM cdb_hr_appraisals a WHERE a.cycle_id = c.id AND a.status = 'final') done,
                                (SELECT ROUND(AVG(score),2) FROM cdb_hr_appraisals a WHERE a.cycle_id = c.id AND a.status = 'final') avg_score
                         FROM cdb_hr_appraisal_cycles c ORDER BY c.period_end DESC");
    }

    function hr_defaultKpis()
    {
        return [['name' => 'Quality of work', 'weight' => 30], ['name' => 'Productivity and targets', 'weight' => 30], ['name' => 'Attendance and punctuality', 'weight' => 15],
            ['name' => 'Teamwork and conduct', 'weight' => 15], ['name' => 'Customer focus', 'weight' => 10]];
    }

    /** Opens a cycle and creates a draft review for every active employee (reviewer = line manager). */
    function hr_cycleCreate(array $in)
    {
        $name = trim((string) ($in['name'] ?? ''));
        $s = hr_date($in['period_start'] ?? '');
        $e = hr_date($in['period_end'] ?? '');
        if ($name === '' || !$s || !$e || $e < $s) {
            return ['ok' => false, 'error' => 'Name the cycle and choose its period.'];
        }
        $kpis = cdp_opsDecode($in['kpis'] ?? '', []) ?: hr_defaultKpis();
        $r = cdp_opsX("INSERT INTO cdb_hr_appraisal_cycles (name, period_start, period_end, status, kpi_template, created_by, created_at) VALUES (:n, :s, :e, 'open', :k, :by, NOW())",
            [':n' => mb_substr($name, 0, 120), ':s' => $s, ':e' => $e, ':k' => cdp_opsJson($kpis), ':by' => hr_uid()]);
        $n = 0;
        foreach (cdp_opsQ("SELECT user_id, line_manager_id FROM cdb_hr_employees WHERE status = 'active'") as $emp) {
            $x = cdp_opsX("INSERT IGNORE INTO cdb_hr_appraisals (cycle_id, user_id, reviewer_id, kpis, status, updated_at) VALUES (:c, :u, :rv, :k, 'draft', NOW())",
                [':c' => $r['id'], ':u' => $emp->user_id, ':rv' => $emp->line_manager_id, ':k' => cdp_opsJson($kpis)]);
            $n += $x['rows'];
        }
        hr_audit('performance', 'create', "Appraisal cycle {$name} opened for {$n} employees", 'hr_cycle', $r['id']);
        return ['ok' => $r['ok'], 'id' => $r['id'], 'message' => "Cycle opened: {$n} reviews created."];
    }

    function hr_appraisals($cycleId, $reviewerId = 0, $userId = 0)
    {
        $w = 'a.cycle_id = :c';
        $b = [':c' => (int) $cycleId];
        if ($reviewerId) {
            $w .= ' AND (a.reviewer_id = :rv)';
            $b[':rv'] = (int) $reviewerId;
        }
        if ($userId) {
            $w .= ' AND a.user_id = :u';
            $b[':u'] = (int) $userId;
        }
        $rows = cdp_opsQ("SELECT a.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.job_title, d.name department_name,
                                 TRIM(CONCAT(COALESCE(r.fname,''),' ',COALESCE(r.lname,''))) reviewer_name, c.name cycle_name, c.status cycle_status
                          FROM cdb_hr_appraisals a JOIN cdb_users u ON u.id = a.user_id JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id
                          LEFT JOIN cdb_hr_employees e ON e.user_id = a.user_id LEFT JOIN cdb_departments d ON d.id = e.department_id
                          LEFT JOIN cdb_users r ON r.id = a.reviewer_id WHERE $w ORDER BY u.fname", $b);
        foreach ($rows as $r) {
            $r->kpis = cdp_opsDecode($r->kpis, []);
        }
        return $rows;
    }

    /** Weighted score (1-5) from KPI scores. Pure. */
    function hr_appraisalScore(array $kpis)
    {
        $w = 0;
        $s = 0;
        foreach ($kpis as $k) {
            $sc = isset($k['score']) && $k['score'] !== '' ? (float) $k['score'] : null;
            if ($sc === null) {
                continue;
            }
            $wt = max(0, (float) ($k['weight'] ?? 0));
            $w += $wt;
            $s += $wt * max(0, min(5, $sc));
        }
        return $w > 0 ? round($s / $w, 2) : null;
    }

    /** Rating label for a score from "4.5:Outstanding,3.5:…". Pure. */
    function hr_ratingFor($score, $bands)
    {
        if ($score === null) {
            return null;
        }
        $list = [];
        foreach (explode(',', (string) $bands) as $p) {
            $x = explode(':', $p, 2);
            if (count($x) === 2 && is_numeric(trim($x[0]))) {
                $list[] = [(float) trim($x[0]), trim($x[1])];
            }
        }
        usort($list, function ($a, $b) { return $b[0] <=> $a[0]; });
        foreach ($list as $l) {
            if ($score >= $l[0]) {
                return $l[1];
            }
        }
        return $list ? end($list)[1] : null;
    }

    function hr_appraisalSave($id, array $in, $mode)
    {
        $a = cdp_opsOne("SELECT a.*, c.status cycle_status FROM cdb_hr_appraisals a JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id WHERE a.id = :id", [':id' => (int) $id]);
        if (!$a || $a->cycle_status !== 'open') {
            return ['ok' => false, 'error' => 'This review is closed.'];
        }
        $me = hr_uid();
        $isSelf = (int) $a->user_id === $me;
        $isReviewer = (int) $a->reviewer_id === $me || hr_can('performance_manage');
        if ($a->status === 'final') {
            return ['ok' => false, 'error' => 'This review is final.'];
        }
        $kpis = cdp_opsDecode($a->kpis, []);
        $incoming = is_array($in['kpis'] ?? null) ? $in['kpis'] : cdp_opsDecode($in['kpis'] ?? '', []);
        foreach ($kpis as $i => $k) {
            if (!isset($incoming[$i])) {
                continue;
            }
            if ($isSelf && $mode === 'self' && isset($incoming[$i]['self']) && $incoming[$i]['self'] !== '') {
                $kpis[$i]['self'] = max(1, min(5, (float) $incoming[$i]['self']));
            }
            if ($isReviewer && !$isSelf && $mode !== 'self') {
                if (isset($incoming[$i]['score']) && $incoming[$i]['score'] !== '') {
                    $kpis[$i]['score'] = max(1, min(5, (float) $incoming[$i]['score']));
                }
                if (isset($incoming[$i]['target'])) {
                    $kpis[$i]['target'] = mb_substr((string) $incoming[$i]['target'], 0, 120);
                }
            }
        }
        if ($mode === 'self') {
            if (!$isSelf) {
                return ['ok' => false, 'error' => 'Only the employee writes the self-review.'];
            }
            cdp_opsX("UPDATE cdb_hr_appraisals SET kpis = :k, self_comment = :c, status = IF(status = 'draft', 'self', status), updated_by = :by, updated_at = NOW() WHERE id = :id",
                [':k' => cdp_opsJson($kpis), ':c' => mb_substr((string) ($in['self_comment'] ?? ''), 0, 4000), ':by' => $me, ':id' => $a->id]);
            return ['ok' => true, 'message' => 'Self-review saved.'];
        }
        if (!$isReviewer || $isSelf) {
            return ['ok' => false, 'error' => 'Only the line manager or HR can score this review (not your own).'];
        }
        $score = hr_appraisalScore($kpis);
        $rating = hr_ratingFor($score, hr_setting('rating_bands'));
        $final = $mode === 'final';
        $inc = null;
        if ($final) {
            if ($score === null) {
                return ['ok' => false, 'error' => 'Score every KPI before finalising.'];
            }
            $inc = ($in['increment_pct'] ?? '') !== '' ? (float) $in['increment_pct'] : null;
            if ($inc === null) {
                foreach (explode(',', hr_setting('increment_by_rating')) as $p) {
                    $x = explode(':', $p, 2);
                    if (count($x) === 2 && trim($x[0]) === $rating) {
                        $inc = (float) $x[1];
                    }
                }
            }
        }
        cdp_opsX("UPDATE cdb_hr_appraisals SET kpis = :k, reviewer_comment = :c, score = :s, rating = :r, increment_pct = :i, bonus_amount = :bo, status = :st, updated_by = :by, updated_at = NOW() WHERE id = :id",
            [':k' => cdp_opsJson($kpis), ':c' => mb_substr((string) ($in['reviewer_comment'] ?? $a->reviewer_comment), 0, 4000), ':s' => $score, ':r' => $rating, ':i' => $inc,
                ':bo' => ($in['bonus_amount'] ?? '') !== '' ? hr_toPesewas($in['bonus_amount']) : null, ':st' => $final ? 'final' : 'review', ':by' => $me, ':id' => $a->id]);
        hr_audit('performance', $final ? 'approve' : 'update', 'Appraisal of ' . cdp_opsUserName($a->user_id) . ($final ? " finalised: {$score} ({$rating})" : ' scored'), 'hr_appraisal', $a->id);
        // link to pay: a final review with an increment proposes a salary change (second person approves)
        if ($final && $inc > 0 && !empty($in['propose_increment'])) {
            $e = hr_employeeRow($a->user_id);
            if ($e && (int) $e->basic_salary > 0) {
                hr_proposeSalary($a->user_id, ['basic_salary' => (int) $e->basic_salary + hr_pctOf((int) $e->basic_salary, (int) round($inc * 100))], hr_today(), 'Appraisal: ' . $rating);
            }
        }
        return ['ok' => true, 'score' => $score, 'rating' => $rating, 'message' => $final ? "Final: {$score} — {$rating}." : 'Scores saved.'];
    }

    function hr_cycleClose($id)
    {
        cdp_opsX("UPDATE cdb_hr_appraisal_cycles SET status = 'closed' WHERE id = :id", [':id' => (int) $id]);
        hr_audit('performance', 'update', "Appraisal cycle #{$id} closed", 'hr_cycle', $id);
        return ['ok' => true, 'message' => 'Cycle closed.'];
    }
}

// ---------------------------------------------------------------------------
// Training
// ---------------------------------------------------------------------------

if (!function_exists('hr_trainings')) {

    function hr_trainings()
    {
        $rows = cdp_opsQ("SELECT t.*, (SELECT COUNT(*) FROM cdb_hr_training_attendees a WHERE a.training_id = t.id) invited,
                                 (SELECT COUNT(*) FROM cdb_hr_training_attendees a WHERE a.training_id = t.id AND a.status IN ('attended','passed')) attended
                          FROM cdb_hr_trainings t ORDER BY COALESCE(t.start_date, '9999-12-31') DESC");
        $att = cdp_opsQ("SELECT a.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_training_attendees a JOIN cdb_users u ON u.id = a.user_id ORDER BY u.fname");
        $by = [];
        foreach ($att as $a) {
            $by[(int) $a->training_id][] = $a;
        }
        foreach ($rows as $r) {
            $r->attendees = $by[(int) $r->id] ?? [];
        }
        return $rows;
    }

    function hr_trainingSave(array $in)
    {
        $title = trim((string) ($in['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'errors' => ['title' => 'Name the training.']];
        }
        $b = [':t' => mb_substr($title, 0, 160), ':p' => mb_substr((string) ($in['provider'] ?? ''), 0, 120) ?: null, ':c' => mb_substr((string) ($in['category'] ?? ''), 0, 40) ?: null,
            ':s' => hr_date($in['start_date'] ?? ''), ':e' => hr_date($in['end_date'] ?? ''), ':l' => mb_substr((string) ($in['location'] ?? ''), 0, 120) ?: null,
            ':cost' => hr_toPesewas($in['cost'] ?? '0'), ':bond' => max(0, (int) ($in['bond_months'] ?? 0)), ':cert' => max(0, (int) ($in['certificate_months'] ?? 0)),
            ':st' => in_array($in['status'] ?? '', ['planned', 'done', 'cancelled'], true) ? $in['status'] : 'planned'];
        $id = (int) ($in['id'] ?? 0);
        if ($id) {
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_trainings SET title=:t, provider=:p, category=:c, start_date=:s, end_date=:e, location=:l, cost=:cost, bond_months=:bond, certificate_months=:cert, status=:st WHERE id=:id", $b);
        } else {
            $b[':by'] = hr_uid();
            $r = cdp_opsX("INSERT INTO cdb_hr_trainings (title, provider, category, start_date, end_date, location, cost, bond_months, certificate_months, status, created_by, created_at)
                           VALUES (:t,:p,:c,:s,:e,:l,:cost,:bond,:cert,:st,:by,NOW())", $b);
            $id = $r['id'];
        }
        foreach (array_filter(array_map('intval', (array) ($in['user_ids'] ?? []))) as $u) {
            cdp_opsX("INSERT IGNORE INTO cdb_hr_training_attendees (training_id, user_id, status, updated_at) VALUES (:t, :u, 'invited', NOW())", [':t' => $id, ':u' => $u]);
        }
        hr_audit('training', 'update', "Training {$title} saved", 'hr_training', $id);
        return ['ok' => $r['ok'], 'id' => $id, 'message' => 'Training saved.'];
    }

    /** Attendance result; a pass sets the certificate expiry and, for bonded courses, the bond end date. */
    function hr_trainingMark($trainingId, $userId, $status)
    {
        $t = cdp_opsOne("SELECT * FROM cdb_hr_trainings WHERE id = :id", [':id' => (int) $trainingId]);
        if (!$t || !in_array($status, ['invited', 'attended', 'absent', 'passed', 'failed'], true)) {
            return ['ok' => false, 'error' => 'Unknown training or result.'];
        }
        $base = $t->end_date ?: hr_today();
        $cert = $status === 'passed' && (int) $t->certificate_months > 0 ? date('Y-m-d', strtotime($base . ' +' . (int) $t->certificate_months . ' months')) : null;
        $bond = in_array($status, ['attended', 'passed'], true) && (int) $t->bond_months > 0 ? date('Y-m-d', strtotime($base . ' +' . (int) $t->bond_months . ' months')) : null;
        cdp_opsX("INSERT INTO cdb_hr_training_attendees (training_id, user_id, status, certificate_expiry, bond_end, updated_at) VALUES (:t, :u, :s, :c, :b, NOW())
                  ON DUPLICATE KEY UPDATE status = VALUES(status), certificate_expiry = VALUES(certificate_expiry), bond_end = VALUES(bond_end), updated_at = NOW()",
            [':t' => $t->id, ':u' => (int) $userId, ':s' => $status, ':c' => $cert, ':b' => $bond]);
        if ($cert) {
            cdp_opsX("INSERT INTO cdb_hr_documents (user_id, doc_type, title, issue_date, expiry_date, reminder_days, uploaded_by, created_at) VALUES (:u, 'certificate', :t, :i, :e, 30, :by, NOW())",
                [':u' => (int) $userId, ':t' => 'Certificate: ' . $t->title, ':i' => $base, ':e' => $cert, ':by' => hr_uid()]);
        }
        hr_audit('training', 'update', cdp_opsUserName($userId) . " {$status} — {$t->title}", 'hr_training', $t->id);
        return ['ok' => true, 'message' => 'Saved.'];
    }
}

// ---------------------------------------------------------------------------
// Discipline and grievance cases
// ---------------------------------------------------------------------------

if (!function_exists('hr_cases')) {

    function hr_cases(array $f = [])
    {
        $w = '1=1';
        $b = [];
        if (!empty($f['status'])) {
            $w .= $f['status'] === 'open' ? " AND c.status <> 'closed'" : ' AND c.status = :s';
            if ($f['status'] !== 'open') {
                $b[':s'] = $f['status'];
            }
        }
        if (!empty($f['user_id'])) {
            $w .= ' AND c.user_id = :u';
            $b[':u'] = (int) $f['user_id'];
        }
        $rows = cdp_opsQ("SELECT c.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, TRIM(CONCAT(COALESCE(a.fname,''),' ',COALESCE(a.lname,''))) assigned_name
                          FROM cdb_hr_cases c JOIN cdb_users u ON u.id = c.user_id LEFT JOIN cdb_users a ON a.id = c.assigned_to WHERE $w ORDER BY c.opened_at DESC LIMIT 300", $b);
        foreach ($rows as $r) {
            $r->notes = cdp_opsDecode($r->notes, []);
        }
        return $rows;
    }

    function hr_caseSave(array $in)
    {
        $id = (int) ($in['id'] ?? 0);
        $me = hr_uid();
        if (!$id) {
            $title = trim((string) ($in['title'] ?? ''));
            if ($title === '' || !(int) ($in['user_id'] ?? 0)) {
                return ['ok' => false, 'error' => 'Choose the employee and give the case a title.'];
            }
            $r = cdp_opsX("INSERT INTO cdb_hr_cases (user_id, kind, category, title, details, severity, status, assigned_to, notes, opened_by, opened_at) VALUES (:u, :k, :c, :t, :d, :s, 'open', :a, :n, :by, NOW())", [
                ':u' => (int) $in['user_id'], ':k' => ($in['kind'] ?? '') === 'grievance' ? 'grievance' : 'discipline', ':c' => mb_substr((string) ($in['category'] ?? ''), 0, 40) ?: null,
                ':t' => mb_substr($title, 0, 190), ':d' => mb_substr((string) ($in['details'] ?? ''), 0, 8000), ':s' => in_array($in['severity'] ?? '', ['low', 'medium', 'high'], true) ? $in['severity'] : 'medium',
                ':a' => (int) ($in['assigned_to'] ?? 0) ?: null, ':n' => cdp_opsJson([['at' => hr_now(), 'by' => cdp_opsUserName($me), 'text' => 'Case opened']]), ':by' => $me]);
            hr_audit('cases', 'create', 'Case opened for ' . cdp_opsUserName((int) $in['user_id']) . ": {$title}", 'hr_case', $r['id']);
            return ['ok' => $r['ok'], 'id' => $r['id'], 'message' => 'Case opened.'];
        }
        $c = cdp_opsOne("SELECT * FROM cdb_hr_cases WHERE id = :id", [':id' => $id]);
        if (!$c) {
            return ['ok' => false, 'error' => 'Case not found.'];
        }
        $notes = cdp_opsDecode($c->notes, []);
        $status = in_array($in['status'] ?? '', ['open', 'investigating', 'hearing', 'closed'], true) ? $in['status'] : $c->status;
        $text = trim((string) ($in['note'] ?? ''));
        if ($status !== $c->status) {
            $notes[] = ['at' => hr_now(), 'by' => cdp_opsUserName($me), 'text' => 'Status: ' . $c->status . ' → ' . $status];
        }
        if ($text !== '') {
            $notes[] = ['at' => hr_now(), 'by' => cdp_opsUserName($me), 'text' => mb_substr($text, 0, 2000)];
        }
        if ($status === 'closed' && trim((string) ($in['outcome'] ?? $c->outcome)) === '') {
            return ['ok' => false, 'errors' => ['outcome' => 'Record the outcome to close the case.']];
        }
        cdp_opsX("UPDATE cdb_hr_cases SET status = :s, outcome = :o, sanction = :sa, assigned_to = :a, notes = :n, closed_at = IF(:s = 'closed', COALESCE(closed_at, NOW()), NULL) WHERE id = :id", [
            ':s' => $status, ':o' => mb_substr((string) ($in['outcome'] ?? $c->outcome), 0, 190) ?: null, ':sa' => mb_substr((string) ($in['sanction'] ?? $c->sanction), 0, 40) ?: null,
            ':a' => (int) ($in['assigned_to'] ?? $c->assigned_to) ?: null, ':n' => cdp_opsJson($notes), ':id' => $id]);
        hr_audit('cases', 'update', "Case #{$id} updated ({$status})", 'hr_case', $id);
        return ['ok' => true, 'message' => 'Case updated.'];
    }
}

// ---------------------------------------------------------------------------
// Exits and final settlement
// ---------------------------------------------------------------------------

if (!function_exists('hr_exits')) {

    function hr_clearanceItems()
    {
        return ['handover' => 'Work handed over', 'assets' => 'Laptop, phone, keys and ID card returned', 'access' => 'System and building access removed (done on completion)',
            'loans' => 'Loans and advances cleared or recovered', 'documents' => 'Documents returned / signed', 'finance' => 'Expenses and floats settled', 'interview' => 'Exit interview held'];
    }

    function hr_exits($status = '')
    {
        $rows = cdp_opsQ("SELECT x.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.job_title, d.name department_name, e.employee_no
                          FROM cdb_hr_exits x JOIN cdb_users u ON u.id = x.user_id LEFT JOIN cdb_hr_employees e ON e.user_id = x.user_id LEFT JOIN cdb_departments d ON d.id = e.department_id
                          WHERE (:s = '' OR x.status = :s) ORDER BY x.created_at DESC LIMIT 200", [':s' => (string) $status]);
        foreach ($rows as $r) {
            $r->clearance = cdp_opsDecode($r->clearance, []);
            $r->interview = cdp_opsDecode($r->interview, []);
            $r->settlement = cdp_opsDecode($r->settlement, []);
        }
        return $rows;
    }

    function hr_exitStart(array $in)
    {
        $uid = (int) ($in['user_id'] ?? 0);
        $type = (string) ($in['exit_type'] ?? '');
        if (!$uid || !in_array($type, ['resignation', 'termination', 'retirement', 'end_of_contract', 'redundancy', 'death'], true)) {
            return ['ok' => false, 'error' => 'Choose the employee and the type of exit.'];
        }
        if ((int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_exits WHERE user_id = :u AND status NOT IN ('completed','cancelled')", [':u' => $uid]) > 0) {
            return ['ok' => false, 'error' => 'An exit is already in progress for this employee.'];
        }
        $notice = hr_date($in['notice_date'] ?? '') ?: hr_today();
        $last = hr_date($in['last_day'] ?? '') ?: date('Y-m-d', strtotime($notice . ' +' . (int) hr_setting('notice_days') . ' days'));
        $cl = [];
        foreach (hr_clearanceItems() as $k => $label) {
            $cl[$k] = ['label' => $label, 'done' => false, 'by' => null, 'at' => null];
        }
        $r = cdp_opsX("INSERT INTO cdb_hr_exits (user_id, exit_type, notice_date, last_day, reason, status, clearance, initiated_by, created_at, updated_at) VALUES (:u, :t, :n, :l, :r, 'clearance', :c, :by, NOW(), NOW())",
            [':u' => $uid, ':t' => $type, ':n' => $notice, ':l' => $last, ':r' => mb_substr((string) ($in['reason'] ?? ''), 0, 255), ':c' => cdp_opsJson($cl), ':by' => hr_uid()]);
        cdp_opsX("UPDATE cdb_hr_employees SET exit_date = :l, exit_reason = :r WHERE user_id = :u", [':l' => $last, ':r' => $type, ':u' => $uid]);
        hr_history($uid, 'exit', $notice, null, ['type' => $type, 'last_day' => $last], 'Exit started');
        hr_audit('exits', 'create', 'Exit started for ' . cdp_opsUserName($uid) . " ({$type}, last day {$last})", 'hr_exit', $r['id']);
        return ['ok' => $r['ok'], 'id' => $r['id'], 'message' => 'Exit started. Work through the clearance list.'];
    }

    function hr_exitUpdate($id, array $in)
    {
        $x = cdp_opsOne("SELECT * FROM cdb_hr_exits WHERE id = :id", [':id' => (int) $id]);
        if (!$x || in_array($x->status, ['completed', 'cancelled'], true)) {
            return ['ok' => false, 'error' => 'This exit is closed.'];
        }
        $cl = cdp_opsDecode($x->clearance, []);
        foreach ((array) ($in['clearance'] ?? []) as $k => $v) {
            if (isset($cl[$k])) {
                $done = in_array((string) $v, ['1', 'true', 'on'], true);
                if ($done !== (bool) $cl[$k]['done']) {
                    $cl[$k] = ['label' => $cl[$k]['label'], 'done' => $done, 'by' => $done ? cdp_opsUserName(hr_uid()) : null, 'at' => $done ? hr_now() : null];
                }
            }
        }
        $iv = cdp_opsDecode($x->interview, []);
        foreach (['reason_for_leaving', 'would_return', 'feedback', 'rating'] as $k) {
            if (isset($in['interview'][$k])) {
                $iv[$k] = mb_substr((string) $in['interview'][$k], 0, 2000);
            }
        }
        $last = hr_date($in['last_day'] ?? '') ?: $x->last_day;
        cdp_opsX("UPDATE cdb_hr_exits SET clearance = :c, interview = :i, last_day = :l, updated_at = NOW() WHERE id = :id", [':c' => cdp_opsJson($cl), ':i' => cdp_opsJson($iv), ':l' => $last, ':id' => $x->id]);
        if ($last !== $x->last_day) {
            cdp_opsX("UPDATE cdb_hr_employees SET exit_date = :l WHERE user_id = :u", [':l' => $last, ':u' => $x->user_id]);
        }
        hr_audit('exits', 'update', 'Exit #' . $x->id . ' updated', 'hr_exit', $x->id);
        return ['ok' => true, 'message' => 'Saved.'];
    }

    /** Computes (and stores) the final settlement. */
    function hr_exitSettlement($id)
    {
        $x = cdp_opsOne("SELECT * FROM cdb_hr_exits WHERE id = :id", [':id' => (int) $id]);
        $e = $x ? hr_employeeRow($x->user_id) : null;
        if (!$x || !$e) {
            return ['ok' => false, 'error' => 'Exit not found.'];
        }
        $annual = 0.0;
        foreach (hr_leaveBalances($x->user_id, (int) substr($x->last_day, 0, 4)) as $b) {
            if ($b['code'] === 'ANNUAL') {
                $annual = max(0, (float) $b['balance']);
            }
        }
        $basic = hr_basicOn($x->user_id, $x->last_day, $e)['basic_salary'];
        if ($e->salary_currency === 'USD') {
            $basic = hr_ratio($basic, hr_toPesewas(hr_setting('usd_rate')), 100);
        }
        $svc = $e->hire_date ? max(0, (int) ((strtotime($x->last_day) - strtotime($e->hire_date)) / 86400)) : 0;
        $loan = (int) cdp_opsVal("SELECT COALESCE(SUM(balance),0) FROM cdb_hr_loans WHERE user_id = :u AND status IN ('active','approved')", [':u' => $x->user_id]);
        $st = hr_settlement(['basic' => $basic, 'days_month' => (int) hr_setting('fixed_working_days') ?: 22, 'leave_days' => $annual, 'leave_pay' => hr_setting('leave_pay_on_exit') === '1',
            'service_days' => $svc, 'gratuity_days_per_year' => hr_setting('gratuity_days_per_year'), 'redundancy_weeks_per_year' => hr_setting('redundancy_weeks_per_year'),
            'exit_type' => $x->exit_type, 'loan_balance' => $loan, 'recover_loans' => hr_setting('recover_loans_on_exit') === '1']);
        $st['service_years'] = round($svc / 365, 2);
        $st['leave_days'] = $annual;
        $st['basic'] = $basic;
        $st['computed_at'] = hr_now();
        cdp_opsX("UPDATE cdb_hr_exits SET settlement = :s, status = 'settlement', updated_at = NOW() WHERE id = :id", [':s' => cdp_opsJson($st), ':id' => $x->id]);
        hr_audit('exits', 'compute', 'Final settlement computed for ' . $e->name . ': +' . hr_fromPesewas($st['earnings']) . ' / -' . hr_fromPesewas($st['deductions']), 'hr_exit', $x->id);
        return ['ok' => true, 'settlement' => $st, 'message' => 'Settlement computed.'];
    }

    /** Adds the settlement lines to a draft payroll run (the final payslip). */
    function hr_exitToRun($id, $runId)
    {
        $x = cdp_opsOne("SELECT * FROM cdb_hr_exits WHERE id = :id", [':id' => (int) $id]);
        $run = hr_run($runId);
        if (!$x || !$x->settlement) {
            return ['ok' => false, 'error' => 'Compute the settlement first.'];
        }
        if (!$run || !in_array($run->status, ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Choose a draft payroll run (the month of the last day).'];
        }
        cdp_opsX("DELETE FROM cdb_hr_run_inputs WHERE run_id = :r AND user_id = :u AND note = :n", [':r' => $run->id, ':u' => $x->user_id, ':n' => 'Final settlement #' . $x->id]);
        $st = cdp_opsDecode($x->settlement, []);
        foreach ((array) ($st['lines'] ?? []) as $l) {
            cdp_opsX("INSERT INTO cdb_hr_run_inputs (run_id, user_id, element_id, code, name, kind, category, amount, note, created_by, created_at) VALUES (:r, :u, NULL, :c, :n, :k, :cat, :a, :note, :by, NOW())",
                [':r' => $run->id, ':u' => $x->user_id, ':c' => $l[0], ':n' => $l[1], ':k' => $l[2], ':cat' => $l[2] === 'earning' ? 'other' : 'loan', ':a' => (int) $l[3], ':note' => 'Final settlement #' . $x->id, ':by' => hr_uid()]);
        }
        cdp_opsX("UPDATE cdb_hr_exits SET settlement_run_id = :r, updated_at = NOW() WHERE id = :id", [':r' => $run->id, ':id' => $x->id]);
        hr_runCompute($run->id);
        hr_audit('exits', 'update', 'Final settlement of ' . cdp_opsUserName($x->user_id) . " added to run {$run->ref}", 'hr_exit', $x->id);
        return ['ok' => true, 'message' => 'Added to ' . $run->ref . ' and recomputed.'];
    }

    /** Completes the exit: employee exited, loans closed, app access switched off. */
    function hr_exitComplete($id)
    {
        $x = cdp_opsOne("SELECT * FROM cdb_hr_exits WHERE id = :id", [':id' => (int) $id]);
        if (!$x || $x->status === 'completed') {
            return ['ok' => false, 'error' => 'Already completed.'];
        }
        if ((int) $x->initiated_by === hr_uid() && hr_setting('salary_two_person') === '1') {
            return ['ok' => false, 'error' => 'A second person completes the exit (you started it).'];
        }
        $cl = cdp_opsDecode($x->clearance, []);
        $open = array_filter($cl, function ($c, $k) { return empty($c['done']) && $k !== 'access'; }, ARRAY_FILTER_USE_BOTH);
        if ($open) {
            return ['ok' => false, 'error' => 'Finish the clearance list first: ' . implode(', ', array_map(function ($c) { return $c['label']; }, $open)) . '.'];
        }
        if (!$x->settlement) {
            return ['ok' => false, 'error' => 'Compute the final settlement first.'];
        }
        cdp_opsX("UPDATE cdb_hr_employees SET status = 'exited', exit_date = :l WHERE user_id = :u", [':l' => $x->last_day, ':u' => $x->user_id]);
        if (hr_setting('recover_loans_on_exit') === '1') {
            cdp_opsX("UPDATE cdb_hr_loans SET balance = 0, status = 'settled', settled_at = NOW() WHERE user_id = :u AND status IN ('active','approved')", [':u' => $x->user_id]);
        }
        if (hr_setting('deactivate_on_exit') === '1') {
            cdp_opsX("UPDATE cdb_users SET active = 0 WHERE id = :u AND userlevel NOT IN (9)", [':u' => $x->user_id]);
            $cl['access'] = ['label' => $cl['access']['label'] ?? 'Access removed', 'done' => true, 'by' => cdp_opsUserName(hr_uid()), 'at' => hr_now()];
        }
        cdp_opsX("UPDATE cdb_hr_exits SET status = 'completed', clearance = :c, approved_by = :by, completed_at = NOW(), updated_at = NOW() WHERE id = :id", [':c' => cdp_opsJson($cl), ':by' => hr_uid(), ':id' => $x->id]);
        hr_history($x->user_id, 'exit', $x->last_day, null, ['status' => 'exited'], 'Exit completed' . (hr_setting('deactivate_on_exit') === '1' ? '; app login switched off' : ''));
        hr_audit('exits', 'approve', 'Exit completed for ' . cdp_opsUserName($x->user_id) . (hr_setting('deactivate_on_exit') === '1' ? ' — login switched off' : ''), 'hr_exit', $x->id);
        return ['ok' => true, 'message' => 'Exit completed.' . (hr_setting('deactivate_on_exit') === '1' ? ' Their app login is switched off.' : '')];
    }

    function hr_exitCancel($id)
    {
        $x = cdp_opsOne("SELECT * FROM cdb_hr_exits WHERE id = :id", [':id' => (int) $id]);
        if (!$x || $x->status === 'completed') {
            return ['ok' => false, 'error' => 'Completed exits cannot be cancelled.'];
        }
        cdp_opsX("UPDATE cdb_hr_exits SET status = 'cancelled', updated_at = NOW() WHERE id = :id", [':id' => $x->id]);
        cdp_opsX("UPDATE cdb_hr_employees SET exit_date = NULL, exit_reason = NULL WHERE user_id = :u AND status <> 'exited'", [':u' => $x->user_id]);
        hr_audit('exits', 'update', 'Exit #' . $x->id . ' cancelled', 'hr_exit', $x->id);
        return ['ok' => true, 'message' => 'Exit cancelled.'];
    }
}

// ---------------------------------------------------------------------------
// Insights: payroll anomalies and attrition risk
// ---------------------------------------------------------------------------

if (!function_exists('hr_insights')) {

    function hr_insights()
    {
        $out = ['ghost' => [], 'duplicates' => [], 'jumps' => [], 'after_exit' => [], 'missing_ids' => [], 'risk' => []];
        // ghost workers: paid but no sign of work for 60 days (no hours, sign-ins, leave or app activity)
        $act = cdp_opsTableExists('cdb_activity_log');
        foreach (cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.employee_no, e.hire_date FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND (e.hire_date IS NULL OR e.hire_date < DATE_SUB(CURDATE(), INTERVAL 60 DAY))
                           AND NOT EXISTS (SELECT 1 FROM cdb_hr_timesheets t WHERE t.user_id = e.user_id AND t.work_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY))
                           AND NOT EXISTS (SELECT 1 FROM cdb_hr_attendance a WHERE a.user_id = e.user_id AND a.work_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY))
                           AND NOT EXISTS (SELECT 1 FROM cdb_hr_leave_requests l WHERE l.user_id = e.user_id AND l.end_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY))
                           " . ($act ? "AND NOT EXISTS (SELECT 1 FROM cdb_activity_log g WHERE g.user_id = e.user_id AND g.created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY))" : '')) as $r) {
            $out['ghost'][] = ['user_id' => (int) $r->user_id, 'name' => $r->name, 'employee_no' => $r->employee_no, 'detail' => 'No hours, sign-ins, leave or app activity in 60 days'];
        }
        // duplicate bank accounts / wallets across employees (compared decrypted, in memory only)
        $seen = [];
        foreach (cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.account_no_enc, e.momo_no_enc, e.bank_name, e.account_last4, e.momo_last4
                           FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE e.status <> 'exited'") as $r) {
            foreach (['bank' => $r->account_no_enc, 'momo' => $r->momo_no_enc] as $kind => $enc) {
                $v = $enc ? preg_replace('/\D+/', '', hr_decrypt($enc)) : '';
                if ($kind === 'momo' && strpos($v, '233') === 0) {
                    $v = '0' . substr($v, 3);
                }
                if ($v !== '') {
                    $seen[$kind . ':' . hash('sha256', $v)][] = ['user_id' => (int) $r->user_id, 'name' => $r->name, 'last4' => $kind === 'bank' ? $r->account_last4 : $r->momo_last4, 'kind' => $kind];
                }
            }
        }
        foreach ($seen as $list) {
            if (count($list) > 1) {
                $out['duplicates'][] = ['kind' => $list[0]['kind'], 'last4' => $list[0]['last4'], 'people' => array_map(function ($x) { return $x['name']; }, $list)];
            }
        }
        // sudden pay jumps: latest run vs the previous locked run
        $last = cdp_opsOne("SELECT id, period FROM cdb_hr_payroll_runs WHERE status <> 'reversed' ORDER BY period DESC, id DESC LIMIT 1");
        if ($last) {
            $prev = cdp_opsOne("SELECT id FROM cdb_hr_payroll_runs WHERE status = 'locked' AND period < :p ORDER BY period DESC LIMIT 1", [':p' => $last->period]);
            if ($prev) {
                $lim = max(2000, hr_pctToBp(hr_setting('variance_pct')) * 2);
                foreach (cdp_opsQ("SELECT s.user_id, s.employee_name, s.gross g1, p.gross g0 FROM cdb_hr_payslips s JOIN cdb_hr_payslips p ON p.user_id = s.user_id AND p.run_id = :pr
                                   WHERE s.run_id = :r AND p.gross > 0", [':r' => $last->id, ':pr' => $prev->id]) as $s) {
                    $d = (int) $s->g1 - (int) $s->g0;
                    if (abs($d) * 10000 > (int) $s->g0 * $lim) {
                        $out['jumps'][] = ['user_id' => (int) $s->user_id, 'name' => $s->employee_name, 'from' => hr_fromPesewas($s->g0), 'to' => hr_fromPesewas($s->g1), 'change_pct' => round($d * 100 / (int) $s->g0, 1), 'period' => $last->period];
                    }
                }
            }
        }
        // salary paid after the exit date
        foreach (cdp_opsQ("SELECT s.user_id, s.employee_name, r.period, e.exit_date, s.net FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id JOIN cdb_hr_employees e ON e.user_id = s.user_id
                           WHERE r.status <> 'reversed' AND e.exit_date IS NOT NULL AND r.period_start > e.exit_date AND s.net > 0 ORDER BY r.period DESC LIMIT 100") as $s) {
            $out['after_exit'][] = ['user_id' => (int) $s->user_id, 'name' => $s->employee_name, 'period' => $s->period, 'exit_date' => $s->exit_date, 'net' => hr_fromPesewas($s->net)];
        }
        foreach (cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.ghana_card_last4, e.ssnit_last4, e.ssnit_exempt FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND (e.ghana_card_last4 IS NULL OR (e.ssnit_last4 IS NULL AND e.ssnit_exempt = 0))") as $r) {
            $out['missing_ids'][] = ['user_id' => (int) $r->user_id, 'name' => $r->name, 'missing' => array_values(array_filter([$r->ghana_card_last4 ? null : 'Ghana Card', ($r->ssnit_last4 || $r->ssnit_exempt) ? null : 'SSNIT']))];
        }
        $out['risk'] = hr_attritionRisk();
        return $out;
    }

    /** Explainable attrition-risk score (0-100) per active employee. */
    function hr_attritionRisk()
    {
        $rows = [];
        foreach (cdp_opsQ(hr_employeeSql() . " WHERE e.status = 'active'") as $e) {
            $score = 0;
            $why = [];
            $tenureM = $e->hire_date ? (int) floor((time() - strtotime($e->hire_date)) / (30.4 * 86400)) : null;
            if ($tenureM !== null && $tenureM < 12) {
                $score += 15;
                $why[] = 'Less than a year in the job';
            }
            $lastRaise = cdp_opsVal("SELECT MAX(effective_date) FROM cdb_hr_history WHERE user_id = :u AND kind IN ('salary','promotion')", [':u' => $e->user_id], null);
            if ($tenureM !== null && $tenureM >= 18 && (!$lastRaise || $lastRaise < date('Y-m-d', strtotime('-18 months')))) {
                $score += 20;
                $why[] = 'No pay rise or promotion in 18 months';
            }
            $rating = cdp_opsVal("SELECT a.score FROM cdb_hr_appraisals a JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id WHERE a.user_id = :u AND a.status = 'final' ORDER BY c.period_end DESC LIMIT 1", [':u' => $e->user_id], null);
            if ($rating !== null && (float) $rating < 2.5) {
                $score += 20;
                $why[] = 'Low last appraisal (' . $rating . ')';
            } elseif ($rating !== null && (float) $rating >= 4.5 && (!$lastRaise || $lastRaise < date('Y-m-d', strtotime('-12 months')))) {
                $score += 15;
                $why[] = 'Top performer without a recent raise';
            }
            if ((int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_cases WHERE user_id = :u AND status <> 'closed'", [':u' => $e->user_id]) > 0) {
                $score += 15;
                $why[] = 'Open discipline / grievance case';
            }
            $sick = (float) cdp_opsVal("SELECT COALESCE(SUM(r.days),0) FROM cdb_hr_leave_requests r JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id WHERE r.user_id = :u AND t.code = 'SICK' AND r.status = 'approved' AND r.start_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)", [':u' => $e->user_id], 0);
            if ($sick >= 5) {
                $score += 10;
                $why[] = $sick . ' sick days in 90 days';
            }
            $denied = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_attendance WHERE user_id = :u AND status = 'denied' AND work_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)", [':u' => $e->user_id]);
            if ($denied >= 3) {
                $score += 10;
                $why[] = $denied . ' refused off-site sign-ins in 30 days';
            }
            if ($e->contract_end && $e->contract_end <= date('Y-m-d', strtotime('+60 days'))) {
                $score += 15;
                $why[] = 'Contract ends ' . $e->contract_end;
            }
            if ($score > 0) {
                $rows[] = ['user_id' => (int) $e->user_id, 'name' => $e->name, 'department' => $e->department_name, 'score' => min(100, $score), 'reasons' => $why];
            }
        }
        usort($rows, function ($a, $b) { return $b['score'] <=> $a['score']; });
        return array_slice($rows, 0, 25);
    }
}
