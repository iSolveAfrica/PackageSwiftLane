<?php
/**
 * Unsaved changes: include this in a phone form template (views/sl/phone/*.php) to keep a draft on the phone and ask before
 * leaving (dataJs/sl/phone/discard.js). While an administrator is viewing the account no draft is kept, only the question is asked.
 */
if (!empty($_SESSION['userid']) && empty($slDiscardOn)):
    $slDiscardOn = true;
    $slPhone['scripts'][] = 'dataJs/sl/phone/discard.js'; ?>
<?php if (empty($_SESSION['imp_original_userid'])): ?><span data-draft-user="<?= (int) $_SESSION['userid'] ?>" hidden></span><?php endif; ?>
<?php endif; ?>
