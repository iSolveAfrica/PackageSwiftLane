<?php
/**
 * The "New ticket" panel (id cs-new) of the support desk, for the phone and the tablet. $d = sl_csInboxData(); $csNewTo = where a new
 * ticket opens, with {id}. Posts to ajax/support/desk_ajax.php action=create through dataJs/sl/cs_common.js.
 */
$opt = function ($list, $sel) { $o = ''; foreach ($list as $k => $l) $o .= '<option value="' . h($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . h($l) . '</option>'; return $o; };
$chan = $d['channels']; unset($chan['web']);
$teams = ['0' => 'Default team']; foreach ($d['teams'] as $t) $teams[(string) $t['id']] = $t['name'];
$f = fn($l, $in) => '<label class="pd-f"><small>' . h($l) . '</small>' . $in . '</label>';
sl_phoneSheet('cs-new', 'New ticket', '<form class="v2-shb" data-cs-form="create" data-cs-redirect="' . h($csNewTo ?? 'support_ticket.php?id={id}') . '" autocomplete="off"><p class="pd-note">For a phone call, a visit or a staff request. Chats and web requests open tickets by themselves.</p>'
    . $f('Customer', '<input class="pd-in" type="search" placeholder="Name, e-mail, phone or locker" data-cs-custq="cs-new-list" data-cs-target="#cs-new-cust"><input type="hidden" name="customer_id" id="cs-new-cust" value="0">') . '<div id="cs-new-list" class="pd-picks"></div>'
    . '<label class="pd-chk"><input type="checkbox" name="is_internal" value="1"> Staff request, no customer</label>'
    . $f('How did it come in?', '<select class="pd-in" name="channel">' . $opt($chan, 'phone') . '</select>')
    . $f('Subject', '<input class="pd-in" name="subject" maxlength="190" required>')
    . $f('Topic', '<select class="pd-in" name="category">' . $opt($d['categories'], '') . '</select>')
    . $f('Priority', '<select class="pd-in" name="priority">' . $opt($d['priorities'], 'normal') . '</select>')
    . $f('Team', '<select class="pd-in" name="team_id">' . $opt($teams, '0') . '</select>')
    . $f('Details, only staff see this', '<textarea class="pd-in" name="description" rows="3"></textarea>')
    . '<label class="pd-chk"><input type="checkbox" name="notify_customer" value="1"> Send the customer the ticket number</label><button type="submit" class="mx-btn">Create ticket</button></form>');
