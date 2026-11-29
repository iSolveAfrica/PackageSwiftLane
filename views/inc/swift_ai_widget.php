<?php
/* Swift Lane AI chat bubble - shown on every customer page while the
   assistant is switched on (Tools > AI Assistant). Included by
   views/inc/footer.php. Behaviour: dataJs/swift_ai_widget.js. */
require_once __DIR__ . '/../../helpers/swift_ai.php';
if (isset($user) && $user instanceof User && swiftai_isCustomer($user) && swiftai_enabled() && swiftai_ensureTables()) :
    $swlAiConv   = swiftai_openConversation((int) $user->uid);
    $swlAiUnread = $swlAiConv ? (int) $swlAiConv->customer_unread : 0;
    $swlAiName   = swiftai_setting('assistant_name') ?: 'Swift Assistant';
?>
<div id="swl-ai" class="swl-ai" role="complementary" aria-label="Customer chat">
    <section class="swl-ai__panel" role="dialog" aria-label="<?php echo htmlspecialchars($swlAiName, ENT_QUOTES, 'UTF-8'); ?>">
        <header class="swl-ai__head">
            <span class="swl-ai__avatar"><iconify-icon icon="solar:chat-round-dots-bold"></iconify-icon></span>
            <div class="swl-ai__title">
                <div class="swl-ai__name"><?php echo htmlspecialchars($swlAiName, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="swl-ai__status">Replies instantly</div>
            </div>
            <button type="button" class="swl-ai__icon swl-ai__restart" title="Start a new chat" aria-label="Start a new chat">
                <iconify-icon icon="solar:restart-linear"></iconify-icon>
            </button>
            <button type="button" class="swl-ai__icon swl-ai__close" title="Close" aria-label="Close chat">
                <iconify-icon icon="solar:close-circle-linear"></iconify-icon>
            </button>
        </header>
        <div class="swl-ai__list" aria-live="polite"></div>
        <div class="swl-ai__chips">
            <button type="button" class="swl-ai__chip" data-q="Where are my packages?">Where are my packages?</button>
            <button type="button" class="swl-ai__chip" data-q="What is my warehouse address for online shopping?">My warehouse address</button>
            <button type="button" class="swl-ai__chip" data-q="Do I owe anything?">Do I owe anything?</button>
            <button type="button" class="swl-ai__chip" data-q="How long does shipping take?">How long does shipping take?</button>
            <button type="button" class="swl-ai__chip" data-q="__human">Talk to a person</button>
        </div>
        <footer class="swl-ai__foot">
            <textarea class="swl-ai__input" rows="1" maxlength="2000" placeholder="Type your message…" aria-label="Your message"></textarea>
            <button type="button" class="swl-ai__send" aria-label="Send">
                <iconify-icon icon="solar:plain-2-bold"></iconify-icon>
            </button>
        </footer>
        <div class="swl-ai__note">
            AI answers can be wrong; check anything important. <button type="button" class="swl-ai__human">Talk to a person</button>
        </div>
    </section>
    <button type="button" class="swl-ai__launch" aria-label="Chat with us">
        <iconify-icon icon="solar:chat-round-dots-bold" class="swl-ai__launch-open"></iconify-icon>
        <iconify-icon icon="solar:alt-arrow-down-linear" class="swl-ai__launch-close"></iconify-icon>
        <span class="swl-ai__launch-label">Chat with us</span>
        <span class="swl-ai__badge"<?php echo $swlAiUnread > 0 ? '' : ' hidden'; ?>><?php echo $swlAiUnread; ?></span>
    </button>
</div>
<script src="<?= cdp_asset('dataJs/swift_ai_widget.js') ?>"></script>
<?php endif; ?>
