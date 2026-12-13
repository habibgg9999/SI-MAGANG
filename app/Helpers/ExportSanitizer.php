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

        $trimmed = ltrim($value, ' ');
        if ($trimmed === '' || $trimmed === '-' || is_numeric($trimmed)) {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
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
