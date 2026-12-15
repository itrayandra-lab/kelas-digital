<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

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
        $grid = strtolower($extension) === 'csv' ? self::csv($path) : self::xlsx($path);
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

    private static function csv(string $path): array
    {
        $grid = [];
        $file = fopen($path, 'r');
        $first = fgets($file);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($file);
        while (($cells = fgetcsv($file, 0, $separator)) !== false) {
            $grid[] = $cells;
        }
        fclose($file);
        if (isset($grid[0][0])) {
            $grid[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $grid[0][0]);
        }

        return $grid;
    }

    /** The first worksheet of an .xlsx file as rows of cell values; empty cells stay in their column. */
    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true || ($sheet = $zip->getFromName('xl/worksheets/sheet1.xml')) === false) {
            throw new RuntimeException('File Excel tidak bisa dibaca. Simpan ulang sebagai .xlsx atau .csv.');
        }
        $strings = [];
        if (($shared = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (simplexml_load_string($shared)->si as $si) {
                $strings[] = implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
            }
        }
        $zip->close();

        $grid = [];
        foreach (simplexml_load_string($sheet)->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $col = 0;
                foreach (str_split(preg_replace('/\d+/', '', (string) $c['r'])) as $letter) {
                    $col = $col * 26 + ord($letter) - 64;
                }
                $cells[$col - 1] = match ((string) $c['t']) {
                    's' => $strings[(int) $c->v] ?? '',
                    'inlineStr' => (string) $c->is->t,
                    default => (string) $c->v,
                };
            }
            $grid[] = $cells;
        }

        return $grid;
    }
}
