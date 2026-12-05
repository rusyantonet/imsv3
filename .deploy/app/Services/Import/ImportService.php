<?php

namespace App\Services\Import;

use App\Models\User;
use App\Support\CurrentProject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ImportService
{
    public const DISK = 'local'; // privat: storage/app/private
    public const MAX_ROWS = 2000;

    /** @return array<string, Importer> */
    public function importers(): array
    {
        $map = [];

        foreach (
            [
                new UnitImporter(),
                new InstallationImporter(),
                new ReplacementImporter(),
                new InventoryImporter('tools'),
                new InventoryImporter('consumables'),
            ] as $importer
        ) {
            $map[$importer->key()] = $importer;
        }

        return $map;
    }

    public function importer(string $type): Importer
    {
        $all = $this->importers();
        abort_unless(isset($all[$type]), 404);

        return $all[$type];
    }

    /** Beri ruang waktu/memori untuk file besar (diabaikan diam-diam bila hosting melarang). */
    public static function raiseLimits(): void
    {
        @set_time_limit(300);

        $limit = (string) ini_get('memory_limit');
        if ($limit === '' || $limit === '-1') {
            return;
        }

        $number = (int) $limit;
        $bytes = match (strtolower(substr($limit, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };

        if ($bytes < 256 * 1024 * 1024) {
            @ini_set('memory_limit', '256M');
        }
    }

    /**
     * Baca dan periksa file tanpa menyimpan apa pun.
     *
     * @return array{fatal: ?string, rows_total: int, errors: array<int, array{line: int, message: string}>, warnings: array<int, string>, summary: array<string, int>, sample: array<int, array<string, string>>, plan: array<int, mixed>}
     */
    public function analyzeFile(string $type, string $path): array
    {
        $importer = $this->importer($type);
        $columns = $importer->columns();

        $read = CsvReader::read($path, $columns, self::MAX_ROWS);

        if ($read['fatal'] !== null) {
            return [
                'fatal' => $read['fatal'],
                'rows_total' => 0,
                'errors' => [],
                'warnings' => [],
                'summary' => [],
                'sample' => [],
                'plan' => [],
            ];
        }

        $analysis = $importer->analyze($read['rows']);

        $sample = [];
        foreach (array_slice($read['rows'], 0, 5) as $row) {
            $item = ['Baris' => (string) $row['line']];

            foreach ($columns as $key => $def) {
                $item[$def['header']] = $row['data'][$key];
            }

            $sample[] = $item;
        }

        return [
            'fatal' => null,
            'rows_total' => count($read['rows']),
            'errors' => $analysis['errors'],
            'warnings' => $analysis['warnings'],
            'summary' => $analysis['summary'],
            'sample' => $sample,
            'plan' => $analysis['plan'],
        ];
    }

    /**
     * Simpan semua data dalam satu transaksi (semua berhasil atau tidak ada yang tersimpan).
     * Pemeriksaan diulang agar sesuai kondisi data saat ini.
     *
     * 
     */
    /**
     * Simpan semua data dalam satu transaksi (semua berhasil atau tidak ada yang tersimpan).
     * Pemeriksaan diulang agar sesuai kondisi data saat ini.
     *
     * 
     */
    public function commit(string $type, string $path, User $user): array
    {
        $analysis = $this->analyzeFile($type, $path);

        if ($analysis['fatal'] !== null || $analysis['errors'] !== []) {
            return [
                'ok' => false,
                'error' => null,
                'created_count' => 0,
            ];
        }

        $importer = $this->importer($type);

        try {
            $count = DB::transaction(function () use ($importer, $analysis, $user) {
                return $importer->apply($analysis['plan'], $user);
            });
        } catch (QueryException $e) {
            report($e);

            return [
                'ok' => false,
                'error' => 'Data bentrok saat disimpan (mungkin ada yang berubah sejak pemeriksaan). Tidak ada yang tersimpan. Periksa ulang file.',
                'created_count' => 0,
            ];
        }

        return [
            'ok' => true,
            'error' => null,
            'created_count' => $count,
        ];
    }
}
