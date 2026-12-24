<?php
/**
 * The fixed footer of a rider's stop: a round call button (WhatsApp when there is no number to call, nothing when neither)
 * and the one next action. The page prints it once, after </main>. phone-rider-flow.css has the rules (.ra-ofoot.job).
 */
if (!function_exists('sl_jobFoot')) {
    /** $main = one button or link, made by sl_jobAct(). */
    function sl_jobFoot(string $name, string $tel, string $wa, string $main): string
    {
        $who = explode(' ', trim($name))[0];
        $call = $tel !== '' ? '<a class="ra-call" href="' . h($tel) . '" aria-label="Call ' . h($who) . '"><i class="ic i-phone" aria-hidden="true"></i></a>'
            : ($wa !== '' ? '<a class="ra-call" href="' . h($wa) . '" target="_blank" rel="noopener" aria-label="WhatsApp ' . h($who) . '"><i class="ic i-whatsapp" aria-hidden="true"></i></a>' : '');
        return '<div class="mx-foot"><div class="ra-ofoot rs-bar2 job' . ($call === '' ? ' solo' : '') . '">' . $call . $main . '</div></div>';
    }

    /** $href '' makes a button. $attrs is trusted markup. */
    function sl_jobAct(string $icon, string $label, string $href = '', string $attrs = 'type="button"'): string
    {
        $in = '<i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i><span>' . h($label) . '</span>';
        return $href !== '' ? '<a class="mx-btn ra-acc" href="' . h($href) . '"' . ($attrs !== 'type="button"' ? ' ' . $attrs : '') . '>' . $in . '</a>' : '<button class="mx-btn ra-acc" ' . $attrs . '>' . $in . '</button>';
    }

    /** The next step of a delivery that waits for Accounts. */
    function sl_jobHold(string $key): string
    {
        return sl_jobAct('lock', 'See the hold', 'rider_hold.php?id=' . rawurlencode($key));
    }
}
