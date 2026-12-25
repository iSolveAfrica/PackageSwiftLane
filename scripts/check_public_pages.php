<?php
/** Local rendering and metadata checks. No database, browser or external services. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__));
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_seo.php';
require_once CDP_ROOT . '/helpers/pdf.php';

function checkPage(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

checkPage(sl_publicBase('https://example.com/swift/') === 'https://example.com/swift', 'Subdirectory lost');
foreach (['', '//example.com', 'ftp://example.com', 'https://example.com/?ref=1', 'https://example.com/#a'] as $invalid) {
    checkPage(sl_publicBase($invalid) === '', 'Expected an empty canonical base');
}
checkPage(sl_publicPages((object) ['reg_allowed' => 0]) === ['track.php', 'terms.php'], 'Closed registration listed');
checkPage(sl_publicPages((object) ['reg_allowed' => 1]) === ['track.php', 'terms.php', 'sign-up.php'], 'Missing signup');
$_GET = ['q' => 'shop', 'filter' => 'all'];
$pager = sl_pager(10, 12, 120, 'parcels');
checkPage(substr_count($pager, 'aria-current="page"') === 1 && str_contains($pager, 'aria-label="Page 6"')
    && str_contains($pager, 'q=shop&amp;filter=all&amp;page=9') && !str_contains($pager, 'Next page'), 'Pager lost context');

chdir(CDP_ROOT);
$pdf = swiftlane_render_html_to_pdf('<page><img src="assets/swiftlane/brand/swift-mark.png" width="50" />'
    . '<barcode type="C128" value="SL-100001" style="width:50mm;height:12mm" /></page>');
checkPage(str_starts_with($pdf, '%PDF-') && str_contains($pdf, '%%EOF'), 'Local PDF rendering failed');
$policy = swiftlane_pdf_engine()->getSecurityService();
foreach (['https://example.com/logo.png', 'composer.json'] as $path) {
    try {
        $policy->checkValidPath($path);
        throw new RuntimeException('Expected an asset path rejection');
    } catch (Spipu\Html2Pdf\Exception\HtmlParsingException $expected) {
        // Direct policy check only. No network request.
    }
}
echo "Public metadata, pager and local PDF checks passed.\n";
