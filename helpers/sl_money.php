<?php
/**
 * How money is written, everywhere: a comma between thousands and a point before the decimals ($1,831 and $25.21),
 * whatever separators the settings hold. Only the printed text; amounts and rates are never changed here.
 */
if (!function_exists('sl_moneyFmt')) {
    /** $symbol: a sign or a currency code (USD becomes $, GHS becomes GH₵; another code gets a space). $dec: decimals. */
    function sl_moneyFmt($amount, string $symbol = '$', int $dec = 2): string
    {
        $symbol = trim($symbol);
        $sign = ['USD' => '$', 'GHS' => 'GH₵', '₵' => 'GH₵'][strtoupper($symbol)] ?? $symbol;
        if (preg_match('/^[A-Za-z.]{2,}$/', $sign)) $sign .= ' ';
        $text = number_format(abs((float) $amount), $dec, '.', ',');
        return ((float) $amount < 0 && strpbrk($text, '123456789') !== false ? '-' : '') . $sign . $text;
    }
}
