<?php

namespace App\Support;

/** Writes one row of an admin CSV download, separated by ";" so Excel with Indonesian settings splits the columns. */
class Csv
{
    /** @param resource $out */
    public static function put($out, array $row): void
    {
        fputcsv($out, array_map(self::cell(...), $row), ';');
    }

    /**
     * Text that starts like a formula (a participant named "=HYPERLINK(...)") gets a leading ' so Excel shows it as text.
     * Phone numbers such as +62 812 stay as they are.
     */
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || preg_match('/^[+-][\d\s().-]*$/', $value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
