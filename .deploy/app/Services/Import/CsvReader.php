<?php

namespace App\Services\Import;

/**
 * Membaca CSV dari Excel/Google Sheets: BOM UTF-8, pemisah koma/titik koma/tab
 * (terdeteksi otomatis), dan teks Windows-1252 (diubah ke UTF-8).
 */
final class CsvReader
{
    /**
     * @param  array<string, array{header: string, required: bool, aliases: array<int, string>}>  $columns
     * @return array{fatal: ?string, rows: array<int, array{line: int, data: array<string, string>}>}
     */
    public static function read(string $path, array $columns, int $maxRows): array
    {
        $raw = @file_get_contents($path);

        if ($raw === false || trim($raw) === '') {
            return self::fail('File kosong atau tidak dapat dibaca.');
        }

        if (str_contains(substr($raw, 0, 4096), "\0")) {
            return self::fail('File tampaknya bukan CSV teks (berisi data biner). Di Excel, simpan sebagai "CSV UTF-8 (dibatasi koma)".');
        }

        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $parts = preg_split('/\R/u', ltrim($raw), 2);
        $firstLine = is_array($parts) ? (string) $parts[0] : '';
        $counts = [
            ';' => substr_count($firstLine, ';'),
            ',' => substr_count($firstLine, ','),
            "\t" => substr_count($firstLine, "\t"),
        ];
        arsort($counts);
        $delimiter = (string) array_key_first($counts);
        if ($counts[$delimiter] === 0) {
            $delimiter = ',';
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);

        $found = null; // kolom => indeks, terisi setelah baris header terbaca
        $rows = [];
        $line = 0;

        while (($record = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if (self::blank($record)) {
                continue;
            }

            if ($found === null) {
                $found = self::mapHeader($record, $columns);
                $missing = [];

                foreach ($columns as $key => $def) {
                    if ($def['required'] && ! isset($found[$key])) {
                        $missing[] = $def['header'];
                    }
                }

                if ($missing !== []) {
                    fclose($handle);

                    return self::fail('Kolom wajib tidak ditemukan: '.implode(', ', $missing)
                        .'. Gunakan template dari halaman ini. Kolom yang terbaca: '
                        .implode(', ', array_map(fn ($c) => trim((string) $c), $record)).'.');
                }

                continue;
            }

            if (count($rows) >= $maxRows) {
                fclose($handle);

                return self::fail("Maksimal {$maxRows} baris data per file. Pecah file menjadi beberapa bagian.");
            }

            $data = [];
            foreach ($columns as $key => $def) {
                $index = $found[$key] ?? null;
                $data[$key] = $index !== null ? trim((string) ($record[$index] ?? '')) : '';
            }

            $rows[] = ['line' => $line, 'data' => $data];
        }

        fclose($handle);

        if ($found === null) {
            return self::fail('File kosong atau tidak dapat dibaca.');
        }

        if ($rows === []) {
            return self::fail('File hanya berisi baris judul kolom, belum ada data.');
        }

        return ['fatal' => null, 'rows' => $rows];
    }

    /**
     * @param  array<int, string|null>  $record
     * @param  array<string, array{header: string, required: bool, aliases: array<int, string>}>  $columns
     * @return array<string, int>
     */
    private static function mapHeader(array $record, array $columns): array
    {
        $found = [];

        foreach ($record as $index => $cell) {
            $name = self::normalize((string) $cell);

            foreach ($columns as $key => $def) {
                if (isset($found[$key])) {
                    continue;
                }

                $names = array_map(
                    fn (string $n) => self::normalize($n),
                    array_merge([$key, $def['header']], $def['aliases']),
                );

                if (in_array($name, $names, true)) {
                    $found[$key] = $index;
                    break;
                }
            }
        }

        return $found;
    }

    private static function normalize(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[\s\-]+/u', '_', $header) ?? $header;

        return preg_replace('/[^a-z0-9_]/', '', $header) ?? $header;
    }

    /** @param array<int, string|null> $record */
    private static function blank(array $record): bool
    {
        foreach ($record as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /** @return array{fatal: string, rows: array<int, never>} */
    private static function fail(string $message): array
    {
        return ['fatal' => $message, 'rows' => []];
    }
}
