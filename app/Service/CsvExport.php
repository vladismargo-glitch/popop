<?php
namespace Service;

final class CsvExport
{
    public static function send(string $name, array $columns, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '.csv"');
        header('Cache-Control: no-store');
        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $columns, ',', '"', '');
        foreach ($rows as $row) {
            $safe = array_map(static function (mixed $value): mixed {
                return is_string($value) && preg_match('/\A(?:[\t\r\n]|[[:space:]]*[=+\-@])/u', $value)
                    ? "'" . $value : $value;
            }, $row);
            fputcsv($output, $safe, ',', '"', '');
        }
        fclose($output);
    }
}
