<?php
/** templates_whatsapp.php: old-screen whatsapp templates are edited in Communications > Automations > Other triggers; kept for bookmarks. */
require_once 'loader.php';
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
if (sl_phoneView('MessageTemplates') !== '') { // on a phone: the template list and one template (the endpoint's own permission)
    $user = new User();
    $core = new Core();
    sl_gate(['view_tools', 'list_sms_templates', 'manage_whatsapp_templates']);
    require_once 'views/sl/data/msg_common.php';
    require_once 'views/sl/data/message_templates.php';
    sl_render('MessageTemplates', ['id' => 'templates', 'title' => 'Message templates', 'board' => 'MessageTemplates'], sl_messageTemplatesData($user, $core, 'whatsapp'));
    exit;
}
header('Location: comms_automations.php?tab=other&ch=whatsapp', true, 302);
exit;
