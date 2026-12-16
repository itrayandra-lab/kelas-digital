<?php

namespace App\Support;

use RuntimeException;

/**
 * Reads the HR employee list (Excel .xlsx or .csv) into rows keyed by column title, lower-cased:
 * "id karyawan", "nama", "email", "status", "perusahaan", "divisi". Other columns, such as phone numbers, are dropped.
 */
class EmployeeSheet
{
    public const COLUMNS = ['id karyawan' => 'code', 'nama' => 'name', 'email' => 'email', 'status' => 'status', 'perusahaan' => 'company', 'divisi' => 'division'];

    /** @return array<int, array{code:string, name:string, email:?string, status:?string, company:?string, division:?string}> */
    public static function read(string $path, string $extension): array
    {
        $grid = Spreadsheet::grid($path, $extension);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($grid) ?? []);
        $at = [];
        foreach (self::COLUMNS as $title => $key) {
            $i = array_search($title, $header, true);
            if ($i === false && $key !== 'status' && $key !== 'email') {
                throw new RuntimeException("Kolom \"{$title}\" tidak ditemukan di baris pertama file.");
            }
            $at[$key] = $i === false ? null : $i;
        }

        $rows = [];
        foreach ($grid as $cells) {
            $row = array_map(fn ($i) => $i === null ? null : (trim((string) ($cells[$i] ?? '')) ?: null), $at);
            if ($row['code'] && $row['name']) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
