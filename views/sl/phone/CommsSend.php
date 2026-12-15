<?php
/**
 * M-Compose for comms_send.php (view CommsSend), where compose_message.php and newsletter.php now redirect.
 * Reuses the M-Compose template; audience groups come from the send page's presets (counts are computed on send).
 * The drag-and-drop e-mail builder and the campaign editor stay on the computer page (the app bar's "more" opens it).
 */
$d['segments'] = $d['segments'] ?? ($d['presets'] ?? []);
$d['segment'] = (string) ($d['segment'] ?? ($_GET['segment'] ?? ''));
include __DIR__ . '/ComposeMessage.php';
