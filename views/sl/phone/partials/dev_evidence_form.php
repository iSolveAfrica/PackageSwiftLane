<?php
/**
 * Phone version of views/sl/pages/partials/dev_evidence_form.php: record evidence or revise an assessment.
 * Same endpoint and field names (ajax/sl/dev_evidence_ajax.php, sl_engValidate). Needs $d['ready'], $d['security'].
 * The "Assess" buttons of the security screen prefill record_key and title (data-control-record / data-control-title).
 */
if (empty($d['ready'])): ?>
<div class="mx-ban warn" id="record-evidence"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Evidence storage is not installed. Apply migration 2026_11_29_dev_evidence.sql to enable recording and revision history.</span></div>
<?php else: $sec = !empty($d['security']); ?>
<details class="mx-card" id="record-evidence">
<summary class="mx-row" style="list-style:none;cursor:pointer"><span class="mx-li"><i class="ic i-plus" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $sec ? 'Record assessment' : 'Record evidence' ?></b><small>Reuse a record ID to revise it. Every revision keeps its author and time.</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary>
<form class="mx-form" data-sl-form data-sl-reload action="ajax/sl/dev_evidence_ajax.php" method="post" id="ph-evidence">
<label class="mx-f"><small>Evidence type</small><select class="mx-in" name="kind" data-evidence-kind><?php foreach (sl_engKinds() as $key => $title): if (($key === 'control') !== $sec) continue; ?><option value="<?= h($key) ?>"><?= h($title) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Record ID</small><input class="mx-in mono" name="record_key" required maxlength="100" placeholder="<?= $sec ? 'A.8.8' : 'repository/test/run-123' ?>"<?= $sec ? ' list="iso-controls"' : '' ?>></label>
<?php if ($sec): ?><datalist id="iso-controls"><?php foreach (sl_engControls() as $id => $title): ?><option value="<?= h($id) ?>"><?= h($title) ?></option><?php endforeach; ?></datalist><?php endif; ?>
<label class="mx-f"><small>Title</small><input class="mx-in" name="title" required maxlength="190"></label>
<label class="mx-f"><small>Accountable owner</small><input class="mx-in" name="owner" required maxlength="120"></label>
<div class="mx-two">
<label class="mx-f"><small>Status</small><select class="mx-in" name="status"><option value="open">Open</option><option value="in_progress">In progress</option><option value="verified">Verified by reviewer</option><option value="failed">Failed / gap</option><?php if ($sec): ?><option value="not_applicable">Not applicable (justify in notes)</option><?php endif; ?></select></label>
<label class="mx-f"><small>Severity</small><select class="mx-in" name="severity"><option>low</option><option>medium</option><option>high</option><option>critical</option></select></label>
</div>
<div class="mx-two">
<label class="mx-f"><small>Observed at (<?= h(date_default_timezone_get()) ?>)</small><input class="mx-in" type="datetime-local" name="observed_at" required value="<?= h(date('Y-m-d\TH:i')) ?>"></label>
<label class="mx-f"><small>Next review</small><input class="mx-in" type="date" name="review_on"<?= $sec ? ' required' : '' ?>></label>
</div>
<label class="mx-f"><small>Evidence link</small><input class="mx-in" type="url" name="evidence_url" required maxlength="1000" placeholder="https://…" inputmode="url"></label>
<label class="mx-f" data-evidence-for="healing refactor deployment" hidden><small>Category</small><select class="mx-in" name="category" data-evidence-category disabled></select></label>
<?php foreach (['passes' => ['test', 'Passed tests'], 'failures' => ['test', 'Failed tests'], 'duration_s' => ['test', 'Average test duration (seconds)'], 'count' => ['healing', 'Bugs fixed'], 'lines' => ['refactor', 'Lines changed'], 'lead_seconds' => ['deployment', 'Commit to production (seconds)'], 'recovery_seconds' => ['deployment', 'Failed deployment to recovery (seconds)']] as $name => [$kind, $label]): ?>
<label class="mx-f" data-evidence-for="<?= h($kind) ?>" hidden><small><?= h($label) ?></small><input class="mx-in" type="number" name="<?= h($name) ?>" min="0" max="1000000000" step="<?= in_array($name, ['passes', 'failures', 'count', 'lines'], true) ? '1' : 'any' ?>" inputmode="numeric" disabled></label>
<?php endforeach; ?>
<label class="mx-f"><small>Evidence, scope and review notes</small><textarea class="mx-in" name="notes" required maxlength="12000" placeholder="Describe the observed result, source, scope, reviewer, and any limitations."></textarea></label>
<button class="mx-btn" type="submit">Save evidence revision</button>
</form>
</details>
<script>
(function () {
  var form = document.getElementById('ph-evidence'), kind = form.querySelector('[data-evidence-kind]');
  var categories = { healing: { auto: 'Automated fix', manual: 'Manual fix' }, refactor: { legacy: 'Legacy code removed', modularized: 'Components modularized', upgraded: 'Stack upgraded' }, deployment: { production: 'Production', staging: 'Staging', development: 'Development' } };
  function fields() {
    form.querySelectorAll('[data-evidence-for]').forEach(function (label) {
      var show = label.getAttribute('data-evidence-for').split(' ').indexOf(kind.value) >= 0;
      label.hidden = !show; label.querySelectorAll('input,select').forEach(function (input) { input.disabled = !show; });
    });
    var select = form.querySelector('[data-evidence-category]'); select.replaceChildren();
    Object.keys(categories[kind.value] || {}).forEach(function (k) { select.add(new Option(categories[kind.value][k], k)); });
  }
  kind.addEventListener('change', fields); fields();
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-control-record]'); if (!button) return;
    event.preventDefault();
    form.elements.record_key.value = button.getAttribute('data-control-record');
    form.elements.title.value = button.getAttribute('data-control-title');
    document.getElementById('record-evidence').open = true;
    form.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' });
    form.elements.owner.focus();
  });
})();
</script>
<?php endif; ?>
