<?php
/**
 * Wrapper PDF - Compatible PHP 8.4
 * Usa vendor/spipu/html2pdf + tecnickcom/tcpdf (Composer).
 * Sustituye el uso de pdf/html2pdf.class.php + pdf/_tcpdf_5.0.002 (each/create_function).
 */

if (!defined('SWIFTLANE_PDF_LOADED')) {
    if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
        require_once dirname(__DIR__) . '/vendor/autoload.php';
    }
    define('SWIFTLANE_PDF_LOADED', true);
}

use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Security\SecurityInterface;

/** Render documents with local branding. No remote image or stylesheet requests. */
function swiftlane_pdf_engine(...$arguments): Html2Pdf
{
    $engine = new Html2Pdf(...$arguments);
    $engine->setSecurityService(new class implements SecurityInterface {
        public function checkValidPath(string $path): void
        {
            $assets = realpath(dirname(__DIR__) . '/assets');
            if ($assets && !str_contains($path, "\0") && !str_contains($path, '\\')
                && !str_starts_with($path, '//') && parse_url($path, PHP_URL_SCHEME) === null) {
                $local = realpath($path);
                if ($local && str_starts_with($local, $assets . DIRECTORY_SEPARATOR) && is_file($local)) {
                    return;
                }
            }
            throw new HtmlParsingException('PDF resource must be a local asset.');
        }
    });
    return $engine;
}

/**
 * Genera PDF desde HTML usando Spipu Html2Pdf (TCPDF 6.x). Compatible PHP 8.4.
 *
 * @param string $html      Contenido HTML
 * @param string $filename  Nombre sugerido para el archivo (solo informativo en options)
 * @param array  $options   orientation (P/L), format (LETTER/A4), lang, margins
 * @return string PDF binario (para Output('', 'S'))
 * @throws RuntimeException si falla la generación
 */
function swiftlane_render_html_to_pdf($html, $filename = '', array $options = [])
{
    $orientation = $options['orientation'] ?? 'P';
    $format      = $options['format'] ?? 'LETTER';
    $lang        = $options['lang'] ?? 'es';
    $unicode     = $options['unicode'] ?? true;
    $encoding    = $options['encoding'] ?? 'UTF-8';
    $margins     = $options['margins'] ?? [0, 0, 0, 0];

    try {
        $html2pdf = swiftlane_pdf_engine($orientation, $format, $lang, $unicode, $encoding, $margins, false);
        $html2pdf->writeHTML($html);
        return $html2pdf->output('', 'S');
    } catch (Html2PdfException $e) {
        throw new \RuntimeException('PDF could not be generated.', (int) $e->getCode(), $e);
    }
}
