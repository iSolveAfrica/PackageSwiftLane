<?php
/** The writing bar of one team chat with its poll and look-up panels, for the phone and the tablet. $c, $readonly as in InternalChat.php. */
?>
<?php if (!$readonly):
if ($c['kind'] !== 'direct') sl_phoneSheet('ic-poll', 'New poll', '<form class="v2-shb" data-ic-poll-form><label class="mx-f"><small>Question or decision</small><input class="na-sel" name="question" maxlength="300" required></label>'
    . implode('', array_map(fn($i) => '<label class="mx-f"><small>Choice ' . $i . ($i > 2 ? ' (if you need it)' : '') . '</small><input class="na-sel" name="options[]" maxlength="120"' . ($i < 3 ? ' required' : '') . '></label>', [1, 2, 3, 4]))
    . '<label class="na-chk"><input type="checkbox" name="multi" value="1"> People can pick more than one</label><button type="submit" class="mx-btn">Post the poll</button></form>');
sl_phoneSheet('ic-look', 'Look up', '<form class="v2-shb" data-ic-look-form><label class="mx-f"><small>Locker ID, tracking number, phone or email</small><input class="na-sel" name="q" required autocomplete="off" autocapitalize="characters"></label><button type="submit" class="mx-btn">Look it up</button></form>');
?>
<div class="mx-foot" data-ic-foot>
<div class="na-tools" role="toolbar" aria-label="Message tools">
<button type="button" data-ic-attach="video"><i class="ic ic-sm i-image" aria-hidden="true"></i>Video</button>
<button type="button" data-ic-attach="audio"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Audio</button>
<button type="button" class="na-rec" data-ic-record><i class="ic ic-sm i-activity" aria-hidden="true"></i><span>Voice note</span></button>
<button type="button" data-ic-lookup data-sheet="ic-look" aria-haspopup="dialog"><i class="ic ic-sm i-search" aria-hidden="true"></i>Look up</button>
<?php if ($c['kind'] !== 'direct'): ?><button type="button" data-sheet="ic-poll" aria-haspopup="dialog"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Poll</button><?php endif; ?>
<button type="button" class="na-ai" data-ic-ai="suggest"><i class="ic ic-sm i-ai" aria-hidden="true"></i>Suggest reply</button>
<button type="button" class="na-ai" data-ic-ai="refine"><i class="ic ic-sm i-wand" aria-hidden="true"></i>Improve with Mr. GEE</button>
</div>
<div class="na-prev" data-ic-preview hidden></div>
<form class="mx-comp" data-ic-compose>
<input type="file" data-ic-file-audio accept="audio/*" hidden><input type="file" data-ic-file-video accept="video/mp4,video/webm,video/quicktime" hidden>
<button type="button" class="mx-ib" aria-label="Attach" data-ic-attach="audio"><i class="ic i-paperclip" aria-hidden="true"></i></button>
<textarea name="body" rows="1" maxlength="8000" placeholder="Write a message…" aria-label="Message" data-ic-body></textarea>
<button type="submit" class="mx-send" aria-label="Send" data-ic-send><i class="ic i-send" aria-hidden="true"></i></button>
</form>
</div>
<?php else: ?>
<div class="mx-foot"><p class="mx-note" style="padding:10px 16px;margin:0"><?= $c['archived'] ? 'This group is archived. Nobody can post until the owner reopens it.' : 'Only admins post here. You get every announcement by message, WhatsApp or email as set in your chat notifications.' ?></p></div>
<?php endif; ?>
