<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/** The first sheet of an Excel (.xlsx) or .csv file as rows of cell values, read without extra libraries. */
class Spreadsheet
{
    public static function grid(string $path, string $extension): array
    {
        // Anything that is not .xlsx (.csv, or a CSV saved as .txt) is read as text.
        return strtolower($extension) === 'xlsx' ? self::xlsx($path) : self::csv($path);
    }

    private static function csv(string $path): array
    {
        $grid = [];
        $file = fopen($path, 'r');
        $first = fgets($file);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        // Skip Excel's UTF-8 mark before parsing, so a quoted first cell still reads as a quoted cell.
        rewind($file);
        if (fread($file, 3) !== "\xEF\xBB\xBF") {
            rewind($file);
        }
        while (($cells = fgetcsv($file, 0, $separator)) !== false) {
            $grid[] = $cells;
        }
        fclose($file);

        return $grid;
    }

    /** The first worksheet of an .xlsx file as rows of cell values; empty cells stay in their column. */
    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        // A 10 MB upload can unpack to gigabytes (zip bomb); real sheets stay far below 30 MB of XML.
        $tooBig = fn (string $name) => ($zip->statName($name)['size'] ?? 0) > 30 * 1024 * 1024;
        if ($zip->open($path) !== true || $tooBig('xl/worksheets/sheet1.xml') || $tooBig('xl/sharedStrings.xml') || ($sheet = $zip->getFromName('xl/worksheets/sheet1.xml')) === false) {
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
