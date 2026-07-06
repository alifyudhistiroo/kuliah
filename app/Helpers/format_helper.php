<?php

if (! function_exists('number_to_currency')) {
    /**
     * Format angka menjadi string mata uang.
     * Contoh: number_to_currency(1500000, 'IDR') -> "IDR 1.500.000"
     *
     * @param float|int $number
     * @param string    $currency
     * @return string
     */
    function number_to_currency($number, string $currency = 'IDR'): string
    {
        return $currency . ' ' . number_format((float) $number, 0, ',', '.');
    }
}
