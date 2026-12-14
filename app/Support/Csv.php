<?php

namespace App\Support;

/**
 * Writes CSV rows that are safe to open in a spreadsheet.
 *
 * Customer names, emails and survey answers come from shoppers. A cell that
 * starts with =, +, -, @, tab or carriage return is read as a formula by
 * Excel, Sheets and LibreOffice (e.g. =HYPERLINK(...)), so such text cells
 * get a leading apostrophe. Numbers, including negative ones, are left alone.
 */
final class Csv
{
    /** @param resource $handle */
    public static function put($handle, array $row): void
    {
        fputcsv($handle, array_map(self::cell(...), $row), escape: '\\');
    }

    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
