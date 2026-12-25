<?php
/** The public site base comes from deployment configuration, including any subdirectory. */
function sl_publicBase(string $url): string
{
    $url = rtrim(trim($url), '/');
    if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
    $parts = parse_url($url);
    if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) return '';
    foreach (['user', 'pass', 'query', 'fragment'] as $key) {
        if (isset($parts[$key])) return '';
    }
    return $url;
}

function sl_publicPages($core): array
{
    $pages = ['track.php', 'terms.php'];
    if ((string) ($core->reg_allowed ?? '1') !== '0') $pages[] = 'sign-up.php';
    return $pages;
}
