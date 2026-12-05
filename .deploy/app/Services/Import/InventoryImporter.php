<?php

namespace App\Services\Import;

use App\Models\Inventory;
use App\Models\User;
use App\Support\CurrentProject;

class InventoryImporter implements Importer
{
    public function __construct(private string $type)
    {
        abort_unless(in_array($type, Inventory::TYPES, true), 404);
    }

    public function key(): string
    {
        return $this->type;
    }

    public function label(): string
    {
        return $this->type === 'tools' ? 'Tools' : 'Consumables';
    }

    public function description(): string
    {
        return 'Menambahkan data ' . $this->label()
            . '. Nama yang sudah terdaftar tidak dapat diimpor ulang. '
            . 'Gunakan satuan ea atau set dan status bagus, rusak, hilang, atau lainnya.';
    }

    public function columns(): array
    {
        return [
            'name' => [
                'header' => 'Nama',
                'required' => true,
                'aliases' => ['name', 'nama'],
                'help' => 'Nama inventaris, maksimal 150 karakter.',
            ],
            'quantity' => [
                'header' => 'Jumlah',
                'required' => true,
                'aliases' => ['quantity', 'jumlah', 'qty'],
                'help' => 'Bilangan bulat minimal 0. Contoh: 5',
            ],
            'unit' => [
                'header' => 'Satuan',
                'required' => true,
                'aliases' => ['unit', 'satuan'],
                'help' => 'Gunakan ea atau set.',
            ],
            'status' => [
                'header' => 'Status',
                'required' => true,
                'aliases' => ['status'],
                'help' => 'bagus, rusak, hilang, atau lainnya.',
            ],
            'remarks' => [
                'header' => 'Keterangan',
                'required' => false,
                'aliases' => ['remarks', 'keterangan', 'catatan'],
                'help' => 'Keterangan tambahan, maksimal 2000 karakter.',
            ],
        ];
    }

    public function example(): array
    {
        $name = $this->type === 'tools'
            ? 'Combination Wrench 14 mm'
            : 'Grease Cartridge';

        return [
            [
                $name,
                '5',
                'ea',
                'bagus',
                'Contoh baris, hapus sebelum mengunggah',
            ],
        ];
    }

    public function analyze(array $rows): array
    {
        $existing = [];

        foreach (
            Inventory::query()
                ->where('type', $this->type)
                ->pluck('name') as $name
        ) {
            $existing[Values::key((string) $name)] = true;
        }

        $errors = [];
        $plan = [];
        $seen = [];

        foreach ($rows as $row) {
            $line = $row['line'];
            $data = $row['data'];
            $valid = true;

            $name = trim($data['name']);
            $quantityRaw = trim($data['quantity']);
            $unit = Values::key($data['unit']);
            $status = Values::key($data['status']);
            $remarks = trim($data['remarks']);

            if ($name === '') {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Nama inventaris kosong.',
                ];
                continue;
            }

            if (mb_strlen($name) > 150) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Nama inventaris lebih dari 150 karakter.',
                ];
                $valid = false;
            }

            $key = Values::key($name);

            if (isset($seen[$key])) {
                $errors[] = [
                    'line' => $line,
                    'message' => "Nama \"{$name}\" kembar dengan baris {$seen[$key]} di file ini.",
                ];
                $valid = false;
            } else {
                $seen[$key] = $line;
            }

            if (isset($existing[$key])) {
                $errors[] = [
                    'line' => $line,
                    'message' => "Nama \"{$name}\" sudah terdaftar di project ini.",
                ];
                $valid = false;
            }

            if (
                $quantityRaw === ''
                || ! ctype_digit($quantityRaw)
                || (float) $quantityRaw > 4294967295
            ) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Jumlah harus berupa bilangan bulat antara 0 dan 4294967295.',
                ];
                $valid = false;
            }

            if (! in_array($unit, Inventory::UNITS, true)) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Satuan tidak valid. Gunakan ea atau set.',
                ];
                $valid = false;
            }

            if (! in_array($status, Inventory::STATUSES, true)) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Status tidak valid. Gunakan bagus, rusak, hilang, atau lainnya.',
                ];
                $valid = false;
            }

            if (mb_strlen($remarks) > 2000) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Keterangan lebih dari 2000 karakter.',
                ];
                $valid = false;
            }

            if (! $valid) {
                continue;
            }

            $plan[] = [
                'name' => $name,
                'quantity' => (int) $quantityRaw,
                'unit' => $unit,
                'status' => $status,
                'remarks' => $remarks !== '' ? $remarks : null,
            ];
        }

        return [
            'errors' => $errors,
            'warnings' => [],
            'summary' => [
                'Baris data' => count($rows),
                $this->label() . ' yang akan ditambahkan' => count($plan),
            ],
            'plan' => $plan,
        ];
    }

    public function apply(array $plan, User $user): int
    {
        $projectId = app(CurrentProject::class)->id();

        foreach ($plan as $item) {
            Inventory::create([
                'project_id' => $projectId,
                'type' => $this->type,
                'name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit' => $item['unit'],
                'status' => $item['status'],
                'remarks' => $item['remarks'],
            ]);
        }

        return count($plan);
    }
}
