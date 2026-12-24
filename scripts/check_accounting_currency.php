<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../helpers/accounting_currency.php';
function currencyCheck(bool $condition): void
{
    if (!$condition) {
        throw new RuntimeException('Currency assertion failed.');
    }
}
currencyCheck(sl_accountingConvert(sl_accountingMinor('100.00'), '12.5000') === 125000);
currencyCheck(sl_accountingConvert(sl_accountingMinor('0.01'), '12.5000') === 13);
currencyCheck(sl_accountingConvert(sl_accountingMinor('100.00'), '14.0000') === 140000);
currencyCheck(sl_accountingConvert(0, '12.5000') === 0);
currencyCheck(sl_accountingMinor('1.5') === 150);
currencyCheck(sl_accountingDate('2024-02-29') === '2024-02-29');
foreach (['-1', '1.001', '1e3', 'NaN', '12,000', ''] as $amount) {
    try {
        sl_accountingMinor($amount);
    } catch (InvalidArgumentException $e) {
        continue;
    }
    throw new RuntimeException('Invalid amount accepted.');
}
foreach (['0', '-1', 'NaN', '12.12345'] as $rate) {
    try {
        sl_accountingConvert(100, $rate);
    } catch (InvalidArgumentException $e) {
        continue;
    }
    throw new RuntimeException('Invalid rate accepted.');
}
try {
    sl_accountingConvert(PHP_INT_MAX, '12.5000');
    throw new RuntimeException('Overflow accepted.');
} catch (InvalidArgumentException $e) {
}
try {
    sl_accountingDate('2025-02-29');
    throw new RuntimeException('Invalid date accepted.');
} catch (InvalidArgumentException $e) {
}
echo "Accounting conversion checks passed.\n";
