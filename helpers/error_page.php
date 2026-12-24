<?php
/**
 * The page a person sees when something breaks: what happened, what to do next and a
 * reference to quote. Loaded by loader.php before the database, so nothing here may use
 * the database, the session, Core or another helper.
 */

if (!function_exists('cdp_errorPage')) {
    /** Web address of the application root ("/" or "/folder/"), whatever script is running. */
    function cdp_errorRoot(): string
    {
        if (defined('SL_PWA_ROOT_URL') && defined('SL_PWA_ROLE')) {
            return SL_PWA_ROOT_URL . 'apps/' . SL_PWA_ROLE . '/app.php/'; // stay inside the installed app
        }
        return (string) preg_replace('#/(?:(?:ajax|views|apps|webhooks|api)/.*|[^/]*)$#', '/', str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/')), 1);
    }

    /** True when the caller expects data, not a page. */
    function cdp_errorWantsJson(): bool
    {
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || strpos($path, '/ajax/') !== false || strpos($path, '/api/') !== false
            || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') === 0;
    }

    /**
     * Print the answer. $links: label => page below the root. Prints nothing when part of
     * the real answer (a PDF, an export, half a page) was already sent.
     */
    function cdp_errorPage(int $code, string $title, string $text, array $links = [], string $ref = '', string $detail = ''): void
    {
        if (headers_sent()) {
            return;
        }
        // Drop what the page had prepared. The outermost buffer of an installed app stays: it adds the app's base address.
        while (ob_get_level() > (defined('SL_PWA_ROLE') ? 1 : 0) && @ob_end_clean()) {
        }
        if (ob_get_level() > 0) {
            @ob_clean();
        }
        foreach (['Content-Disposition', 'Content-Length', 'Content-Encoding', 'Location'] as $h) {
            header_remove($h);
        }
        http_response_code($code);
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        if ($code === 503) {
            header('Retry-After: 60');
        }
        if (cdp_errorWantsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            $m = $title . '. ' . $text . ($ref !== '' ? ' Reference: ' . $ref : '');
            echo json_encode(['success' => false, 'status' => 'error', 'message' => $m, 'error' => $m] + ($ref !== '' ? ['reference' => $ref] : []) + ($detail !== '' ? ['detail' => $detail] : []), JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $root = cdp_errorRoot();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>' . $e($title) . ' | Swift Lane</title><style>:root{color-scheme:light dark}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font:16px/1.5 system-ui,sans-serif;background:Canvas;color:CanvasText}'
            . 'main{max-width:440px;padding:24px}h1{font-size:24px;line-height:1.25;margin:0 0 8px}p{margin:0 0 16px}a{display:inline-block;margin:0 16px 8px 0;padding:10px 0;color:inherit;font-weight:600}code{font-size:15px;user-select:all}pre{white-space:pre-wrap;font-size:12px}</style></head>'
            . '<body><main><h1>' . $e($title) . '</h1><p>' . $e($text) . '</p>' . ($ref !== '' ? '<p>Reference: <code>' . $e($ref) . '</code></p>' : '') . '<nav>';
        foreach ($links as $label => $to) {
            echo '<a href="' . $e($root . $to) . '">' . $e($label) . '</a>';
        }
        echo '</nav>' . ($detail !== '' ? '<pre>' . $e($detail) . '</pre>' : '') . '</main></body></html>';
    }

    /** Log an unexpected error under a short random reference and show the page. */
    function cdp_errorReport(string $what, string $file, int $line, string $trace = ''): void
    {
        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log("[$ref] $what in $file:$line" . ' (' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') . ')' . ($trace !== '' ? "\n" . $trace : ''));
        $dev = defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS ? "$what\n$file:$line" : '';
        cdp_errorPage(500, 'Something went wrong on our side', 'Go back and try again. If it happens again, contact us and give this reference.', ['Go to the start page' => 'index.php'], $ref, $dev);
    }

    function cdp_errorUncaught(Throwable $t): void
    {
        cdp_errorReport('Uncaught ' . get_class($t) . ': ' . $t->getMessage(), $t->getFile(), $t->getLine(), $t->getTraceAsString());
    }

    /** Errors no handler can catch: out of memory, time limit, a broken include. */
    function cdp_errorShutdown(): void
    {
        $l = error_get_last();
        if (!$l || !in_array($l['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)
            || strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false) {
            return;
        }
        cdp_errorReport($l['message'], $l['file'], $l['line']);
    }
}
