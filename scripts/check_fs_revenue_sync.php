<?php
/** Isolated fixture tables in a disposable MySQL database. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('SL_SYNC_TEST_DB') !== 'sync_test') {
    exit("Set SL_SYNC_TEST_DB=sync_test and SL_SYNC_TEST_HOST for a disposable MySQL database.\n");
}
define('CDP_DB_HOST', getenv('SL_SYNC_TEST_HOST') ?: '127.0.0.1');
define('CDP_DB_NAME', 'sync_test');
define('CDP_DB_USER', getenv('SL_SYNC_TEST_USER') ?: 'root');
define('CDP_DB_PASS', getenv('SL_SYNC_TEST_PASSWORD') ?: '');
require_once __DIR__ . '/../lib/Conexion.php';
require_once __DIR__ . '/../helpers/querys.php';
require_once __DIR__ . '/../helpers/autoload_lang.php';
$pdo = (new Conexion())->dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if ((int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn() !== 0) {
    throw new RuntimeException('Use an empty sync_test database.');
}
$fields = ['tax_value','tax_discount','tax_insurance_value','total_insured_value','tax_custom_tariffis_value',
    'value_weight','declared_value','total_weight','sub_total','total_tax_insurance','total_tax_custom_tariffis',
    'total_tax','total_declared_value','total_fixed_value','total_tax_discount','total_reexp','total_order'];
$columns = implode(',', array_map(fn($name) => "$name DECIMAL(14,2) DEFAULT 0", $fields));
$pdo->exec("CREATE TABLE cdb_add_order (order_id INT PRIMARY KEY, order_prefix VARCHAR(20), order_no VARCHAR(20), sender_id INT, $columns)");
$pdo->exec('CREATE TABLE cdb_consolidate_detail (detail_id INT PRIMARY KEY, consolidate_id INT, order_id INT, order_prefix VARCHAR(20), order_no VARCHAR(20), weight DECIMAL(14,2))');
$pdo->exec('CREATE TABLE cdb_package_tracking_number (order_id INT, tracking_number VARCHAR(100))');
$pdo->exec('CREATE TABLE cdb_users (id INT PRIMARY KEY, fname VARCHAR(50), lname VARCHAR(50), locker VARCHAR(50))');
$pdo->exec('CREATE TABLE cdb_consolidate_customer_billing (consolidate_id INT, sender_id INT, amount_usd DECIMAL(14,2), amount_ghs DECIMAL(14,2), handling_ghs DECIMAL(14,2), exchange_rate DECIMAL(12,4), paid_ghs DECIMAL(14,2), discount_ghs DECIMAL(14,2), PRIMARY KEY(consolidate_id,sender_id))');
$pdo->exec('CREATE TABLE cdb_consolidate_billing_notes (id INT AUTO_INCREMENT PRIMARY KEY, consolidate_id INT, sender_id INT, note TEXT, created_by INT, created_at DATETIME)');
$pdo->exec("INSERT INTO cdb_users VALUES (5,'Test','Customer','T5')");
$pdo->exec("INSERT INTO cdb_add_order (order_id,order_prefix,order_no,sender_id,total_order) VALUES (1,'SL','1',5,100),(2,'SL','2',5,50),(3,'SL','3',5,20)");
$pdo->exec("INSERT INTO cdb_consolidate_detail VALUES (1,8,1,'SL','1',1),(2,8,2,'SL','2',1),(3,9,3,'SL','3',1)");
$pdo->exec('INSERT INTO cdb_consolidate_customer_billing VALUES (8,5,150,1550,50,10,700,25)');
function syncCheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$data = array_fill_keys($fields, 0);
$data['order_id'] = 1;
$data['total_order'] = 200;
// Prime the actual request cache to catch stale aggregate reads.
cdp_getConsolidationFinancialRows(8);
cdp_updateCourierShipmentTotals($data);
$bill = $pdo->query('SELECT * FROM cdb_consolidate_customer_billing')->fetch(PDO::FETCH_ASSOC);
syncCheck((float)$bill['amount_usd'] === 250.0 && (float)$bill['amount_ghs'] === 2600.0, 'Bill did not synchronize');
syncCheck((float)$bill['paid_ghs'] === 700.0 && (float)$bill['discount_ghs'] === 25.0, 'Payment or discount changed');
syncCheck((float)$bill['exchange_rate'] === 10.0, 'Recorded bill rate changed');
cdp_updateCourierShipmentTotals($data);
syncCheck((int)$pdo->query('SELECT COUNT(*) FROM cdb_consolidate_billing_notes')->fetchColumn() === 1, 'Retry duplicated audit');
$data['total_order'] = 0;
cdp_updateCourierShipmentTotals($data);
syncCheck((float)$pdo->query('SELECT amount_ghs FROM cdb_consolidate_customer_billing')->fetchColumn() === 550.0, 'Downward adjustment failed');
$reduced = $pdo->query('SELECT * FROM cdb_consolidate_customer_billing')->fetch(PDO::FETCH_ASSOC);
syncCheck((float)$reduced['paid_ghs'] - max(0, (float)$reduced['amount_ghs'] - (float)$reduced['discount_ghs']) === 175.0, 'Overpayment credit incorrect');
$pdo->beginTransaction();
$data['total_order'] = 80;
cdp_updateCourierShipmentTotals($data);
$pdo->rollBack();
syncCheck((float)$pdo->query('SELECT amount_ghs FROM cdb_consolidate_customer_billing')->fetchColumn() === 550.0, 'Caller rollback did not restore bill');
$data['order_id'] = 3;
$data['total_order'] = 80;
cdp_updateCourierShipmentTotals($data);
syncCheck((int)$pdo->query('SELECT COUNT(*) FROM cdb_consolidate_customer_billing')->fetchColumn() === 1, 'Unbilled customer was billed automatically');
$pdo->exec('UPDATE cdb_consolidate_customer_billing SET exchange_rate=0');
$data['order_id'] = 1;
try {
    cdp_updateCourierShipmentTotals($data);
    throw new RuntimeException('Missing bill rate accepted');
} catch (DomainException $e) {
}
syncCheck((float)$pdo->query('SELECT total_order FROM cdb_add_order WHERE order_id=1')->fetchColumn() === 0.0, 'Failed sync persisted shipment total');
echo "Financial sheet synchronization passed: repricing, cached reads, fees, paid/discount preservation, retry, unbilled rows and rollback.\n";
