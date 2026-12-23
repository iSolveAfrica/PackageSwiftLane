<?php
/**
 * Buttons and the "Group settings" panel of one team chat, for the phone and the tablet: sets $actions (call a colleague, group settings).
 * Uses $c, $members, $uid, $title, $ini and $d['people'] of views/sl/phone/InternalChat.php. Changes go to op=manage of ajax/internal_chat/chat_ajax.php.
 */
$actions = '';
if ($c['kind'] === 'direct' && $user->cdp_hasPermission('view_user_list')) { // a colleague's number, for people who may open the staff list
    foreach ($members as $m) if ((int) $m['user_id'] !== $uid) {
        $tel = preg_replace('/[^0-9+]/', '', (string) sl_scalar('SELECT phone FROM cdb_users WHERE id = :i', [':i' => (int) $m['user_id']], ''));
        if (strlen($tel) >= 7) $actions .= sl_phoneIcon('phone', 'Call ' . $title, 'tel:' . $tel);
    }
}
if ($c['kind'] === 'group') {
    $owner = (int) $c['owner_id'] === $uid;
    $in = array_map(fn($m) => (int) $m['user_id'], $members);
    $H = '<div class="v2-shb" data-ic-group>';
    if ($owner) $H .= '<form class="na-stack" data-ic-rename><label class="mx-f"><small>Group name</small><input class="na-sel" name="title" maxlength="120" required value="' . h($c['title']) . '"></label><button type="submit" class="mx-btn sec">Save the name</button></form>';
    $H .= '<div class="mx-sec"><h2>' . count($members) . ' member' . (count($members) === 1 ? '' : 's') . '</h2></div><section class="mx-card mx-list">';
    foreach ($members as $m) {
        $nm = trim($m['fname'] . ' ' . $m['lname']) ?: 'Colleague';
        $own = (int) $m['user_id'] === (int) $c['owner_id'];
        $H .= '<div class="mx-row"><span class="mx-ava">' . h($ini($nm)) . '</span><span class="mx-rm"><b>' . h($nm) . '</b><small>' . ($own ? 'Owner of the group' : 'Member') . '</small></span>';
        if ($owner && !$own) $H .= '<button type="button" class="mx-ib" data-ic-manage="transfer" data-target="' . (int) $m['user_id'] . '" aria-label="Make ' . h($nm) . ' the owner" data-sl-yes="Make owner" data-sl-soft data-sl-confirm="Make ' . h($nm) . ' the owner? You can no longer change this group."><i class="ic i-star" aria-hidden="true"></i></button><button type="button" class="mx-ib" data-ic-manage="remove" data-target="' . (int) $m['user_id'] . '" aria-label="Remove ' . h($nm) . '" data-sl-yes="Remove from the group" data-sl-confirm="Remove ' . h($nm) . '? They no longer see this group or its messages."><i class="ic i-x" aria-hidden="true"></i></button>';
        $H .= '</div>';
    }
    $H .= '</section>';
    if ($owner) {
        $more = array_filter($d['people'] ?? [], fn($u) => !in_array((int) $u['id'], $in, true));
        if ($more) {
            $H .= '<form class="na-stack" data-ic-add><label class="mx-f"><small>Add a colleague</small><select class="na-sel" name="target">';
            foreach ($more as $u) $H .= '<option value="' . (int) $u['id'] . '">' . h(trim($u['fname'] . ' ' . $u['lname']) ?: 'User ' . $u['id']) . '</option>';
            $H .= '</select></label><button type="submit" class="mx-btn sec">Add to the group</button></form>';
        }
        $H .= $c['archived'] ? '<button type="button" class="mx-btn" data-ic-manage="reopen">Open the group again</button>'
            : '<button type="button" class="mx-btn bad" data-ic-manage="archive" data-sl-yes="Close the group" data-sl-confirm="Close this group? Nobody can write in it until you open it again. The messages stay.">Close the group</button>';
    } else {
        $H .= '<button type="button" class="mx-btn bad" data-ic-manage="leave" data-sl-yes="Leave the group" data-sl-confirm="Leave this group? You no longer see its messages.">Leave the group</button>';
    }
    sl_phoneSheet('ic-group', 'Group settings', $H . '</div>');
    $actions .= '<button type="button" class="mx-ib" data-sheet="ic-group" aria-haspopup="dialog" aria-label="Group settings"><i class="ic i-users" aria-hidden="true"></i></button>';
}
