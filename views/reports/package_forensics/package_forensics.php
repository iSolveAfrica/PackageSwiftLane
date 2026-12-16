<?php
// ============================================================================
// Package Input Forensic Audit — read-only. Data comes from
// helpers/package_forensics.php via package_forensics.php.
// ============================================================================
$userData = $user->cdp_getUserData();
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$pf_days = cdp_pfByDay($pf_records);
$pf_hidden = array_values(array_filter($pf_records, function ($r) { return strpos($r['flags'], 'HIDDEN') !== false; }));
$pf_qs = 'from=' . urlencode($pf_from) . '&to=' . urlencode($pf_to);
$pf_table = function (array $rows, array $cols) use ($e) {
    if (!$rows) {
        echo '<p class="text-muted mb-0">None found.</p>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-sm table-striped table-bordered mb-0"><thead><tr>';
    foreach ($cols as $label) {
        echo '<th>' . $e($label) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($cols as $k => $label) {
            echo '<td>' . $e($r[$k] ?? '') . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
};
$pf_recCols = [
    'number' => 'Number', 'type' => 'Type', 'entered_at' => 'Saved at', 'number_given' => 'Number handed out at',
    'entered_by' => 'Entered by', 'customer' => 'Customer', 'tracking' => 'Tracking no.', 'mode' => 'Mode',
    'status' => 'Status', 'agency' => 'Agency', 'office' => 'Office', 'weight' => 'Weight', 'total' => 'Total',
    'consolidated' => 'Consolidated', 'prints' => 'Prints', 'edits' => 'Edits', 'flags' => 'Problems', 'id' => 'ID',
];
?>
<!DOCTYPE html>
<html dir="<?php echo $direction_layout; ?>" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">
    <title>Package Forensic Audit | <?php echo $core->site_name ?></title>
    <?php include 'views/inc/head_scripts.php'; ?>
</head>

<body>
    <?php include 'views/inc/preloader.php'; ?>
    <div id="main-wrapper">
        <?php include 'views/inc/topbar.php'; ?>
        <?php include 'views/inc/left_sidebar.php'; ?>

        <div class="page-wrapper">
            <?php cdp_pageHeader('Package Forensic Audit', [
                'sub'     => $pf_from . ' to ' . $pf_to,
                'icon'    => 'mdi:magnify-scan',
                'actions' => '<a class="btn btn-primary btn-sm" href="package_forensics.php?' . $e($pf_qs) . '&export=csv">Download full report (CSV)</a>',
            ]); ?>

            <div class="container-fluid">

                <div class="card">
                    <div class="card-body">
                        <form method="get" class="form-row align-items-end">
                            <div class="col-md-3 form-group">
                                <label for="pf_from">From</label>
                                <input type="date" class="form-control" id="pf_from" name="from" value="<?php echo $e($pf_from); ?>">
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="pf_to">To</label>
                                <input type="date" class="form-control" id="pf_to" name="to" value="<?php echo $e($pf_to); ?>">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="pf_q">Look up a number (e.g. SAS079872)</label>
                                <input type="text" class="form-control" id="pf_q" name="q" value="<?php echo $e($pf_q); ?>" placeholder="SAS number, digits or tracking number">
                            </div>
                            <div class="col-md-2 form-group">
                                <button type="submit" class="btn btn-primary btn-block">Run audit</button>
                            </div>
                        </form>
                        <div class="row">
                            <div class="col-md-3"><h3 class="mb-0"><?php echo count($pf_records); ?></h3><small class="text-muted">records entered</small></div>
                            <div class="col-md-3"><h3 class="mb-0 text-danger"><?php echo count($pf_ghosts); ?></h3><small class="text-muted">numbers handed out but never saved</small></div>
                            <div class="col-md-3"><h3 class="mb-0 text-warning"><?php echo count($pf_attempts); ?></h3><small class="text-muted">refused / failed save attempts</small></div>
                            <div class="col-md-3"><h3 class="mb-0 text-warning"><?php echo count($pf_hidden); ?></h3><small class="text-muted">saved but hidden from the lists</small></div>
                        </div>
                        <?php if (!cdp_pfTableExists('cdb_activity_log')) { ?>
                            <div class="alert alert-warning mt-3 mb-0">The activity log table is missing, so who-did-what and refused saves cannot be shown. Records and ghost numbers are still complete.</div>
                        <?php } ?>
                        <?php if (cdp_pfDbOffset() !== 0) { ?>
                            <p class="text-muted mt-3 mb-0">The database clock differs from the system time zone by <?php echo round(cdp_pfDbOffset() / 3600, 2); ?> h; registry times have been converted to system time.</p>
                        <?php } ?>
                    </div>
                </div>

                <?php if ($pf_lookup) { ?>
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Everything about <?php echo $e($pf_lookup['query']); ?></h4>
                        <?php
                        $ghostHit = null;
                        foreach ($pf_ghosts as $g) { if ($pf_lookup['digits'] !== '' && $g['raw_no'] === $pf_lookup['digits']) { $ghostHit = $g; } }
                        if ($ghostHit) { ?>
                            <div class="alert alert-danger">
                                <b><?php echo $e($ghostHit['number']); ?></b> was handed out at <?php echo $e($ghostHit['given_at']); ?> but no record was ever saved with it (<?php echo $e($ghostHit['why']); ?>).
                                <?php if ($ghostHit['probably_now']) { ?>
                                    It was most probably saved as <b><?php echo $e($ghostHit['probably_now']); ?></b> (<?php echo $e($ghostHit['probably_type']); ?>, entered <?php echo $e($ghostHit['probably_at']); ?> by <?php echo $e($ghostHit['probably_by']); ?> for <?php echo $e($ghostHit['probably_for']); ?>; confidence: <?php echo $e($ghostHit['confidence']); ?>).
                                <?php } ?>
                            </div>
                        <?php } elseif (!$pf_lookup['records'] && $pf_lookup['registry']) { ?>
                            <?php $pf_to_who = ''; foreach ($pf_lookup['registry'] as $pf_rg) { if (!empty($pf_rg['issued_to'])) { $pf_to_who = $pf_rg['issued_to']; } } ?>
                            <div class="alert alert-danger">This number is <b>NOT SAVED in the system</b>. It was handed out<?php echo $pf_to_who !== '' ? ' to <b>' . $e($pf_to_who) . '</b>' : ''; ?> but has no record. Widen the date range to see what was saved in its place.</div>
                        <?php } ?>
                        <h5>Records</h5>
                        <?php $pf_table($pf_lookup['records'], ['number' => 'Number', 'type' => 'Type', 'at' => 'Saved at', 'by' => 'Entered by', 'customer' => 'Customer', 'status' => 'Status', 'id' => 'ID']); ?>
                        <h5 class="mt-3">Number registry</h5>
                        <?php $pf_table($pf_lookup['registry'], ['scope' => 'Kind', 'value' => 'Number', 'at' => 'Handed out at', 'issued_to' => 'Issued to']); ?>
                        <h5 class="mt-3">Activity log</h5>
                        <?php $pf_table($pf_lookup['log'], ['at' => 'When', 'user' => 'Who', 'action' => 'Action', 'what' => 'What', 'posted' => 'Number on the form', 'page' => 'Page']); ?>
                        <h5 class="mt-3">Shipment history</h5>
                        <?php $pf_table($pf_lookup['history'], ['at' => 'When', 'user' => 'Who', 'record' => 'Record', 'what' => 'What']); ?>
                        <h5 class="mt-3">Tracking numbers</h5>
                        <?php $pf_table($pf_lookup['tracking'], ['order_id' => 'Record ID', 'tracking' => 'Tracking no.']); ?>
                    </div>
                </div>
                <?php } ?>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">1. Numbers handed out but never saved (<?php echo count($pf_ghosts); ?>)</h4>
                        <p class="text-muted">These are the SAS numbers that can be on a box but are not in the system. The last columns show the record most probably saved in their place.</p>
                        <?php $pf_table($pf_ghosts, ['number' => 'Number on the box', 'scope' => 'Kind', 'given_at' => 'Handed out at', 'by' => 'Tried by', 'customer' => 'Customer on the form', 'why' => 'Why it has no record', 'probably_now' => 'Probably saved as', 'probably_by' => 'Saved by', 'probably_for' => 'Saved for', 'probably_at' => 'Saved at', 'confidence' => 'Confidence']); ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">2. Refused or failed save attempts (<?php echo count($pf_attempts); ?>)</h4>
                        <?php $pf_table($pf_attempts, ['at' => 'When', 'user' => 'Who', 'role' => 'Role', 'kind' => 'Result', 'number' => 'Number on the form', 'in_system' => 'Number in system now?', 'customer' => 'Customer', 'endpoint' => 'Screen', 'ip' => 'IP']); ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">3. Saved but hidden from the normal lists (<?php echo count($pf_hidden); ?>)</h4>
                        <?php $pf_table($pf_hidden, $pf_recCols); ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">4. Everything entered, by day (<?php echo count($pf_records); ?>)</h4>
                        <?php foreach ($pf_days as $day => $rows) {
                            $c = ['Shipment' => 0, 'Pickup' => 0, 'Package' => 0]; $byUser = [];
                            foreach ($rows as $r) { $c[$r['type']]++; $byUser[$r['entered_by']] = ($byUser[$r['entered_by']] ?? 0) + 1; }
                            arsort($byUser);
                            $who = []; foreach ($byUser as $u => $n) { $who[] = $u . ': ' . $n; } ?>
                            <h5 class="mt-4"><?php echo $e(date('l j M Y', strtotime($day))); ?> — <?php echo count($rows); ?> records
                                <small class="text-muted">(<?php echo $c['Shipment']; ?> shipments, <?php echo $c['Pickup']; ?> pickups, <?php echo $c['Package']; ?> packages)</small></h5>
                            <p class="text-muted mb-2">By staff: <?php echo $e(implode(' · ', $who)); ?></p>
                            <?php $pf_table($rows, $pf_recCols); ?>
                        <?php } ?>
                        <?php if (!$pf_days) { echo '<p class="text-muted mb-0">Nothing entered in this range.</p>'; } ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">5. Deletions and cancellations (<?php echo count($pf_removals); ?>)</h4>
                        <?php $pf_table($pf_removals, ['at' => 'When', 'user' => 'Who', 'record' => 'Record', 'what' => 'What', 'source' => 'Source']); ?>
                        <h4 class="card-title mt-4">6. Labels and documents printed for records that no longer exist (<?php echo count($pf_prints); ?>)</h4>
                        <?php $pf_table($pf_prints, ['at' => 'When', 'user' => 'Who', 'page' => 'Document', 'id' => 'Record ID']); ?>
                        <h4 class="card-title mt-4">7. Numbers stored on more than one record, all time (<?php echo count($pf_dupes); ?>)</h4>
                        <?php $pf_table($pf_dupes, ['number' => 'Number', 'type' => 'Type', 'count' => 'Records', 'ids' => 'IDs', 'first_at' => 'First', 'last_at' => 'Last']); ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">8. Package-input activity timeline (<?php echo count($pf_timeline); ?><?php echo count($pf_timeline) >= 2000 ? '+, first 2,000 shown — the CSV has all' : ''; ?>)</h4>
                        <?php $pf_table($pf_timeline, ['at' => 'When', 'user' => 'Who', 'role' => 'Role', 'action' => 'Action', 'what' => 'What', 'record' => 'Record', 'status' => 'Status', 'page' => 'Page', 'ip' => 'IP']); ?>
                    </div>
                </div>

            </div>

            <?php include 'views/inc/footer.php'; ?>
        </div>
    </div>
</body>

</html>
