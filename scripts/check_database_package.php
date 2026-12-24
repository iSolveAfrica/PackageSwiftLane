<?php
/**
 * Every migrations/*.sql must be in both operator files of database/, or a server installed from them misses it.
 * Run: php scripts/check_database_package.php   (exit 1 and a list; fix with php scripts/build_database_package.php)
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$bad = 0;
foreach (['fresh_install_schema.sql', 'upgrade_existing_database.sql'] as $file) {
    $sql = (string) file_get_contents("$root/database/$file");
    $missing = array_filter(array_map(fn($f) => basename($f, '.sql'), glob("$root/migrations/*.sql")), fn($n) => !str_contains($sql, $n));
    if ($missing) echo "database/$file misses " . count($missing) . " migration(s):\n  " . implode("\n  ", $missing) . "\n";
    $bad += count($missing);
}
if ($bad) exit(1);
echo "Database package check passed: both files hold every migration.\n";
