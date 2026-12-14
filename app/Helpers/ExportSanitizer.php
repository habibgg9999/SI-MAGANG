<?php

namespace App\Helpers;

class ExportSanitizer
{
    /**
     * Netralkan potensi CSV / Excel Formula Injection (DDE / Spreadsheet Formula)
     * tanpa merusak placeholder '-' atau nilai numerik biasa.
     */
    public static function cell(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        // Tangkap awalan karakter kontrol (\t, \r, \n, \v, \f) + formula (=, +, -, @) sebelum maupun sesudah whitespace
        if (preg_match('/^[\t\r\n\v\f]/', $value) === 1) {
            return "'" . $value;
        }

        $trimmed = ltrim($value, " \t\n\r\0\x0B\f");
        if ($trimmed === '' || $trimmed === '-') {
            return $value;
        }

        // Angka murni (tanpa awalan '+' atau '-' yang disalahgunakan untuk formula/telepon) tetap aman
        if (preg_match('/^\d+(\.\d+)?$/', $trimmed) === 1) {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r\n]/', $trimmed) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Sanitasi satu baris array sel CSV.
     *
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    public static function row(array $row): array
    {
        return array_map([self::class, 'cell'], $row);
    }
}
