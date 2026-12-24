<?php
/** Shared by the signed-out tablet screens: the picture beside the form, the bar above it and the common fields. Pictures and captions come from the sign-in settings. */
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/rider.css')) . '">';
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$slPhone['scripts'][] = 'dataJs/sl/auth.js';
if (!function_exists('so_pic')) {
    function so_ic(string $i, string $c = ''): string { return '<i class="ic i-' . $i . ($c !== '' ? ' ' . $c : '') . '" aria-hidden="true"></i>'; }

    /** [style attribute, small caption, big caption] for a sign-in page. */
    function so_pic(string $page): array
    {
        global $core;
        $p = sl_loginPictures($page);
        $s = $p['show'] ? ($p['slides'][0] ?? null) : null;
        $c = $s && $p['captions'] ? $s : null;
        return [$s && $s['url'] !== '' ? ' style="background-image:url(' . h($s['url']) . ')"' : '', (string) ($c['title'] ?? ''), $c && $c['sub'] !== '' ? $c['sub'] : 'Welcome to ' . (trim((string) ($core->site_name ?? '')) ?: 'Swift Lane')];
    }

    function so_logo(): string { return '<span class="so-l">' . sl_brandLogo('auto', 40) . '</span>'; }

    function so_dark(): string { return '<button type="button" class="mx-ib so-ib" data-v2-theme aria-label="Dark colours" aria-checked="false" role="switch">' . so_ic('moon') . '</button>'; }

    function so_hero(string $page): string
    {
        [$bg, $a, $b] = so_pic($page);
        return '<div class="mx-auth-hero so-p"' . $bg . '>' . so_logo() . '<div>' . ($a !== '' ? '<small>' . h($a) . '</small>' : '') . '<p class="mx-hl">' . h($b) . '</p></div></div>';
    }

    function so_bar(string $back): string { return '<div class="rowx"><a class="mx-ib so-ib" href="' . h($back) . '" aria-label="Back">' . so_ic('left') . '</a><span class="push"></span>' . so_dark() . '</div>'; }

    function so_say(string $text, string $kind = 'bad'): string { return $text === '' ? '' : '<div class="note ' . $kind . '" role="' . ($kind === 'bad' ? 'alert' : 'status') . '">' . so_ic(['bad' => 'alert', 'ok' => 'check'][$kind] ?? 'info') . '<span>' . h($text) . '</span></div>'; }

    function so_csrf(): string { return '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">'; }

    function so_pw(string $id, string $label, string $attrs): string
    {
        return '<div class="fld"><label for="' . $id . '">' . h($label) . '</label><span class="so-pw"><input id="' . $id . '" name="' . $id . '" type="password" required ' . $attrs . '><button type="button" class="mx-ib" data-sl-peek="#' . $id . '" aria-label="Show password" aria-pressed="false">' . so_ic('eye') . '</button></span></div>';
    }

    function so_rules(): string
    {
        $o = '';
        foreach ([['len', '8 characters or more'], ['case', 'A capital and a small letter'], ['num', 'A number'], ['sym', 'A sign, like ! or #']] as [$k, $l]) $o .= '<span data-sl-rule="' . $k . '"><i class="ic ic-sm i-x" aria-hidden="true"></i>' . $l . '</span>';
        return '<div class="so-ru">' . $o . '</div>';
    }

    function so_switch(string $input, string $label, bool $on): string
    {
        return '<span class="rowx so-sw"><button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" data-input="#' . $input . '"></button><span>' . h($label) . '</span></span>';
    }

    /** Six boxes and the resend row; posts to auth-otp.php. */
    function so_code(array $d, string $flow, string $button): string
    {
        $end = (int) ($d['countdownEnd'] ?? 0);
        $exp = $end > 0 ? $end + 240 : 0; // a code lives 5 minutes, the countdown ends after 1
        $act = 'auth-otp.php?flow=' . h($flow);
        return '<form method="post" action="' . $act . '" id="otp-form" class="so-fm">' . so_csrf() . '<div class="so-x"><div data-sl-otp="#otp_code" aria-hidden="true">' . str_repeat('<span></span>', 6) . '</div><input id="otp_code" name="otp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required aria-label="6-digit code"></div><button class="tbtn pri wide" type="submit">' . h($button) . '</button></form>'
            . '<form method="post" action="' . $act . '" class="rowx wrapx">' . so_csrf() . '<button type="submit" name="resend" value="1" id="resendBtn" class="tbtn"' . (!empty($d['canResend']) ? '' : ' disabled') . '>' . so_ic('refresh') . 'Send a new code</button><b data-sl-countdown="' . $end . '" data-sl-countdown-btn="#resendBtn" hidden></b>'
            . ($exp > 0 ? '<small class="push">Works for <span data-mx-countdown="' . h(date('c', $exp)) . '" data-done="0 s, send a new one">' . max(0, $exp - time()) . ' s</span></small>' : '') . '</form>';
    }
}
