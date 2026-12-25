<?php
require_once __DIR__ . '/loader.php';
require_once CDP_ROOT . '/helpers/sl_seo.php';

$base = sl_publicBase(defined('CDP_APP_URL') ? CDP_APP_URL : '');
if ($base === '') {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Sitemap temporarily unavailable.');
}
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach (sl_publicPages(new Core()) as $page): ?>
  <url><loc><?= htmlspecialchars($base . '/' . $page, ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></loc></url>
<?php endforeach; ?>
</urlset>
