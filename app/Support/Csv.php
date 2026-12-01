<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV export rules: UTF-8 BOM, header row, CRLF, formula-injection escaping (= + - @). */
final class Csv
{
    /**
     * @param array<string, callable(array): mixed> $columns header => value getter
     * @param iterable<array> $rows
     */
    public static function download(string $entity, array $columns, iterable $rows): StreamedResponse
    {
        $filename = $entity.'-'.str_replace('-', '', Dates::today()).'.csv';

        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, self::line(array_keys($columns)));
            foreach ($rows as $row) {
                fwrite($out, self::line(array_map(fn ($get) => $get($row), array_values($columns))));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public static function cell(mixed $value): string
    {
        $text = $value === null ? '' : (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $text = "'".$text;
        }

        return preg_match('/[",\r\n]/', $text) ? '"'.str_replace('"', '""', $text).'"' : $text;
    }

    private static function line(array $cells): string
    {
        return implode(',', array_map([self::class, 'cell'], $cells))."\r\n";
    }
}
