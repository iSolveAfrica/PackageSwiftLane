<?php if (!$d['ready']): ?>
<div class="dvx-note" role="note">Evidence storage is not installed. Apply migration <code>2026_11_29_dev_evidence.sql</code> to enable recording and revision history.</div>
<?php else: ?>
<details class="dvx-card" id="record-evidence"><summary class="dvx-ct">Record evidence or revise an assessment</summary>
<p class="dvx-cs">Reuse a record ID to revise it. Every revision retains its author and timestamp. Use separate IDs for separate test runs, deployments and remediation events. Do not include credentials or personal data.</p>
<form class="dvx-evidence-form" data-sl-form data-sl-reload action="ajax/sl/dev_evidence_ajax.php" method="post">
<label>Evidence type<select name="kind" data-evidence-kind><?php foreach (sl_engKinds() as $key=>$title): if (($key==='control')!==$d['security']) continue; ?><option value="<?= h($key) ?>"><?= h($title) ?></option><?php endforeach; ?></select></label>
<label>Record ID<input name="record_key" required maxlength="100" placeholder="<?= $d['security']?'A.8.8':'repository/test/run-123' ?>" <?= $d['security']?'list="iso-controls"':'' ?>></label>
<?php if ($d['security']): ?><datalist id="iso-controls"><?php foreach (sl_engControls() as $id=>$title): ?><option value="<?= h($id) ?>"><?= h($title) ?></option><?php endforeach; ?></datalist><?php endif; ?>
<label>Title<input name="title" required maxlength="190"></label><label>Accountable owner<input name="owner" required maxlength="120"></label>
<label>Status<select name="status"><option value="open">Open</option><option value="in_progress">In progress</option><option value="verified">Verified by reviewer</option><option value="failed">Failed / gap</option><?php if ($d['security']): ?><option value="not_applicable">Not applicable (justify in notes)</option><?php endif; ?></select></label>
<label>Severity<select name="severity"><option>low</option><option>medium</option><option>high</option><option>critical</option></select></label>
<label>Observed at (<?= h(date_default_timezone_get()) ?>)<input type="datetime-local" name="observed_at" required value="<?= h(date('Y-m-d\TH:i')) ?>"></label><label>Next review<input type="date" name="review_on" <?= $d['security']?'required':'' ?>></label>
<label class="wide">Evidence link<input type="url" name="evidence_url" required maxlength="1000" placeholder="https://…"></label>
<label data-evidence-for="healing refactor deployment" hidden>Category<select name="category" data-evidence-category disabled></select></label>
<?php foreach (['passes'=>['test','Passed tests'],'failures'=>['test','Failed tests'],'duration_s'=>['test','Average test duration (seconds)'],'count'=>['healing','Bugs fixed'],'lines'=>['refactor','Lines changed'],'lead_seconds'=>['deployment','Commit to production (seconds)'],'recovery_seconds'=>['deployment','Failed deployment to recovery (seconds)']] as $name=>[$kind,$label]): ?>
<label data-evidence-for="<?= h($kind) ?>" hidden><?= h($label) ?><input type="number" name="<?= h($name) ?>" min="0" max="1000000000" step="<?= in_array($name,['passes','failures','count','lines'])?'1':'any' ?>" disabled></label>
<?php endforeach; ?>
<label class="wide">Evidence, scope and review notes<textarea name="notes" required maxlength="12000" placeholder="Describe the observed result, source, scope, reviewer, and any limitations."></textarea></label>
<div class="wide"><button class="dvx-btn" type="submit">Save evidence revision</button></div>
</form></details>
<?php endif; ?>
