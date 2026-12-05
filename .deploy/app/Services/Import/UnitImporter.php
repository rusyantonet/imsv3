<?php

namespace App\Services\Import;

use App\Models\Installation;
use App\Models\Replacement;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentProject;

class UnitImporter implements Importer
{
    public function key(): string
    {
        return 'units';
    }

    public function label(): string
    {
        return 'Master Unit';
    }

    public function description(): string
    {
        return 'Menambah unit baru ke Master Unit. Gunakan header Nomor Unit, Tipe, Catatan, dan Aktif. Unit yang nomornya sudah ada ditolak (data lama tidak ditimpa).';
    }

    public function columns(): array
    {
        return [
            'unit_no' => [
                'header' => 'Nomor Unit',
                'required' => true,
                'aliases' => ['unit_no', 'unit', 'nomor_unit', 'no_unit', 'nomor'],
                'help' => 'Nomor unit, maksimal 100 karakter. Contoh: DT-101',
            ],
            'type' => [
                'header' => 'Tipe',
                'required' => false,
                'aliases' => ['type', 'jenis'],
                'help' => 'Tipe kendaraan. Contoh: Dump Truck',
            ],
            'notes' => [
                'header' => 'Catatan',
                'required' => false,
                'aliases' => ['notes', 'keterangan'],
                'help' => 'Catatan, maksimal 2000 karakter',
            ],
            'active' => [
                'header' => 'Aktif',
                'required' => false,
                'aliases' => ['active', 'status'],
                'help' => 'ya atau tidak. Kosong berarti ya',
            ],
        ];
    }

    public function example(): array
    {
        return [
            ['DT-101', 'Dump Truck', 'Contoh baris, hapus sebelum mengunggah', 'ya'],
        ];
    }

    public function analyze(array $rows): array
    {
        $existing = [];

        foreach (Unit::query()->pluck('unit_no') as $name) {
            $existing[Values::key((string) $name)] = true;
        }

        $errors = [];
        $plan = [];
        $seen = [];

        foreach ($rows as $row) {
            $line = $row['line'];
            $d = $row['data'];
            $ok = true;

            $name = $d['unit_no'];

            if ($name === '') {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Nomor unit kosong.',
                ];
                continue;
            }

            if (mb_strlen($name) > 100) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Nomor unit lebih dari 100 karakter.',
                ];
                $ok = false;
            }

            $key = Values::key($name);

            if (isset($seen[$key])) {
                $errors[] = [
                    'line' => $line,
                    'message' => "Nomor unit \"{$name}\" kembar dengan baris {$seen[$key]} di file ini.",
                ];
                $ok = false;
            } else {
                $seen[$key] = $line;
            }

            if (isset($existing[$key])) {
                $errors[] = [
                    'line' => $line,
                    'message' => "Unit \"{$name}\" sudah ada di project ini.",
                ];
                $ok = false;
            }

            if (mb_strlen($d['type']) > 100) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Tipe lebih dari 100 karakter.',
                ];
                $ok = false;
            }

            if (mb_strlen($d['notes']) > 2000) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Catatan lebih dari 2000 karakter.',
                ];
                $ok = false;
            }

            $active = Values::boolean($d['active']);

            if ($active === null) {
                $errors[] = [
                    'line' => $line,
                    'message' => 'Kolom aktif harus "ya" atau "tidak" (atau kosong).',
                ];
                $ok = false;
            }

            if ($ok) {
                $plan[] = [
                    'unit_no' => $name,
                    'type' => $d['type'],
                    'notes' => $d['notes'] !== '' ? $d['notes'] : null,
                    'active' => $active,
                ];
            }
        }

        return [
            'errors' => $errors,
            'warnings' => [],
            'summary' => [
                'Baris data' => count($rows),
                'Unit yang akan ditambahkan' => count($plan),
            ],
            'plan' => $plan,
        ];
    }

    public function apply(array $plan, User $user): int
    {
        $projectId = app(CurrentProject::class)->id();

        foreach ($plan as $p) {
            $unit = new Unit([
                'project_id' => $projectId,
                'unit_no' => $p['unit_no'],
                'type' => $p['type'],
                'notes' => $p['notes'],
                'active' => $p['active'],
            ]);

            $unit->save();
        }

        return count($plan);
    }

}
