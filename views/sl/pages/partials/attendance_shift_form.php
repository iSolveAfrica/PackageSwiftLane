<?php
/** Shift add / edit form (Attendance › Shifts & rules). $sh: shift row or null; $csrf from the page. */
$dn = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
$wd = array_map('intval', explode(',', (string) ($sh['workdays'] ?? '1,2,3,4,5')));
?>
<form method="post" class="att-form"><?= $csrf ?><input type="hidden" name="op" value="shift_save"><input type="hidden" name="id" value="<?= (int) ($sh['id'] ?? 0) ?>">
  <label class="wide"><span>Name</span><input class="sl-in" name="name" required maxlength="80" value="<?= h($sh['name'] ?? '') ?>" placeholder="e.g. Warehouse early (6:00 – 14:00)"></label>
  <label><span>Starts</span><input class="sl-in" type="time" name="start_time" required value="<?= h(substr((string) ($sh['start_time'] ?? '08:00'), 0, 5)) ?>"></label>
  <label><span>Ends</span><input class="sl-in" type="time" name="end_time" required value="<?= h(substr((string) ($sh['end_time'] ?? '17:00'), 0, 5)) ?>"><small class="mut">Earlier than the start = ends next day.</small></label>
  <label><span>Unpaid break (min)</span><input class="sl-in" type="number" name="break_min" min="0" max="240" value="<?= (int) ($sh['break_min'] ?? 60) ?>"></label>
  <label><span>Late after (grace, min)</span><input class="sl-in" type="number" name="grace_late_min" min="0" max="240" value="<?= (int) ($sh['grace_late_min'] ?? 10) ?>"></label>
  <label><span>Early exit before (grace, min)</span><input class="sl-in" type="number" name="grace_early_min" min="0" max="240" value="<?= (int) ($sh['grace_early_min'] ?? 10) ?>"></label>
  <label><span>Half day below (% of hours)</span><input class="sl-in" type="number" name="half_day_pct" min="10" max="90" value="<?= (int) ($sh['half_day_pct'] ?? 50) ?>"></label>
  <fieldset class="att-dayset wide"><legend>Working days</legend><?php foreach ($dn as $k => $l): ?><label><input type="checkbox" name="workdays[]" value="<?= $k ?>"<?= in_array($k, $wd, true) ? ' checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></fieldset>
  <label class="att-switch wide"><input type="checkbox" name="is_default" value="1"<?= !empty($sh['is_default']) ? ' checked' : '' ?>><span>Default shift for staff without one</span></label>
  <div class="att-actions"><button class="sl-btn" type="submit">Save shift</button></div>
</form>
