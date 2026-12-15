<?php
/**
 * Accounting uses GHS. Operational source values use USD.
 * Rates are GHS per USD and must be resolved at entry time.
 */
function sl_accountingDate(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException('Enter a valid entry date.');
    }
    return $date;
}

function sl_accountingMinor(string $amount): int
{
    if (!preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/D', $amount, $match)) {
        throw new InvalidArgumentException('Enter a positive amount with at most two decimal places.');
    }
    return (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
}

function sl_accountingConvert(int $usdMinor, string $rate): int
{
    if (!preg_match('/^(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,4}))?$/D', $rate, $match)) {
        throw new InvalidArgumentException('The exchange rate must have at most four decimal places.');
    }
    $scaled = (int) $match[1] * 10000 + (int) str_pad($match[2] ?? '', 4, '0');
    if ($scaled <= 0 || $usdMinor < 0 || $usdMinor > intdiv(PHP_INT_MAX - 5000, $scaled)) {
        throw new InvalidArgumentException('The amount or exchange rate is outside the supported range.');
    }
    return intdiv($usdMinor * $scaled + 5000, 10000);
}

/**
 * Resolve the rate effective at the supplied instant from the existing audit
 * history. An unchanged rate remains effective until the next change.
 * No current-rate fallback is used for unknown historical dates.
 */
function sl_accountingRate(PDO $db, DateTimeImmutable $enteredAt): array
{
    $stamp = $enteredAt->format('Y-m-d H:i:s');
    $query = $db->prepare('SELECT id, new_rate AS rate, changed_at FROM cdb_exchange_rate_log
                          WHERE changed_at <= ? ORDER BY changed_at DESC, id DESC LIMIT 1');
    $query->execute([$stamp]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row || (float) $row['rate'] <= 0) {
        throw new DomainException('No recorded exchange rate is available for this entry date.');
    }
    sl_accountingConvert(0, (string) $row['rate']);
    return ['rate' => (string) $row['rate'], 'rate_id' => (int) $row['id'],
            'effective_at' => $row['changed_at'], 'entered_at' => $stamp,
            'source_currency' => 'USD', 'accounting_currency' => 'GHS'];
}
