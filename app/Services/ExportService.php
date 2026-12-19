<?php
namespace App\Services;

/** CSV (with BOM, for Excel) and SpreadsheetML downloads. */
final class ExportService
{
    /** Stops spreadsheet programs treating user text as a formula. */
    private static function safe(mixed $v): string
    {
        $v = (string) ($v ?? '');
        return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric($v) ? "'" . $v : $v;
    }

    private static function headers(string $type, string $filename): void
    {
        header("Content-Type: $type; charset=UTF-8");
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) . '"');
        header('Cache-Control: no-store');
    }

    /** @param iterable<array> $rows */
    public static function csv(string $filename, array $header, iterable $rows): never
    {
        self::headers('text/csv', $filename);
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(self::safe(...), array_values($row)), ',', '"', '');
        }
        exit;
    }

    public static function excel(string $filename, array $header, array $rows): never
    {
        self::headers('application/vnd.ms-excel', $filename);
        echo '<?xml version="1.0" encoding="UTF-8"?><?mso-application progid="Excel.Sheet"?>';
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Report"><Table>';
        foreach ([$header, ...$rows] as $row) {
            echo '<Row>';
            foreach ($row as $cell) {
                $type = is_int($cell) || is_float($cell) ? 'Number' : 'String';
                echo '<Cell><Data ss:Type="' . $type . '">' . htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</Data></Cell>';
            }
            echo '</Row>';
        }
        echo '</Table></Worksheet></Workbook>';
        exit;
    }
}
