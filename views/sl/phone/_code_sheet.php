<?php
/** Pickup code sheet of Handover.php and TrackingUpdate.php (dataJs/sl/phone/ops_forms.js). Staff never see the code itself. */
$slCodeCan = cdp_pickupCodeCanUse($user);
sl_phoneSheet('code', 'Pickup code', '<div class="v2-shb" id="ops-code">' . ($slCodeCan
    ? '<p class="mx-note" data-oc-say role="status">Checking…</p><form class="e-form"><label class="mx-f"><small>Code the customer shows</small><input class="mx-in mono" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" placeholder="6 digits" style="font-size:22px;letter-spacing:.2em"></label><div class="mx-btns"><button type="submit" class="mx-btn">Check the code</button><button type="button" class="mx-btn sec" data-oc-send>Send a code to ' . h($d['owner']) . '</button></div></form>'
    : '<p class="mx-note">You cannot check pickup codes. Ask a colleague who can check the code for this parcel, then save again.</p><div class="mx-btns"><button type="button" class="mx-btn sec" data-sheet-close>Close</button></div>') . '</div>');
