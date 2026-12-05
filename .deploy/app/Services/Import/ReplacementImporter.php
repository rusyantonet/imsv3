<?php

namespace App\Services\Import;

use App\Enums\ReplacementReason;
use App\Models\Device;
use App\Models\Replacement;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentProject;

class ReplacementImporter implements Importer
{
    public function key(): string
    {
        return 'replacements';
    }

    public function label(): string
    {
        return 'Riwayat Penggantian';
    }

    public function description(): string
    {
        return 'Menambah catatan riwayat penggantian perangkat. Hanya menambah riwayat: serial number pada data instalasi tidak diubah. Unit dan device harus sudah ada di Master.';
    }

    public function columns(): array
    {
        return [
            'unit_no' => ['header' => 'unit_no', 'required' => true, 'aliases' => ['unit', 'nomor_unit', 'no_unit', 'nomor'], 'help' => 'Nomor unit yang sudah ada di Master Unit'],
            'device' => ['header' => 'device', 'required' => true, 'aliases' => ['nama_device', 'perangkat'], 'help' => 'Nama device persis seperti di Master Device'],
            'date' => ['header' => 'tanggal', 'required' => true, 'aliases' => ['date', 'tanggal_penggantian'], 'help' => 'Tanggal penggantian, mis. 2026-11-30 atau 30-11-2026'],
            'reason' => ['header' => 'alasan', 'required' => true, 'aliases' => ['reason'], 'help' => 'rusak, hilang, upgrade, lainnya, atau sn diubah'],
            'old_sn' => ['header' => 'sn_lama', 'required' => false, 'aliases' => ['old_sn', 'serial_lama'], 'help' => 'Serial number lama (boleh kosong)'],
            'new_sn' => ['header' => 'sn_baru', 'required' => false, 'aliases' => ['new_sn', 'serial_baru'], 'help' => 'Serial number baru. Wajib untuk device yang memakai serial number'],
            'note' => ['header' => 'catatan', 'required' => false, 'aliases' => ['note', 'keterangan'], 'help' => 'Catatan, maksimal 2000 karakter'],
        ];
    }

    public function example(): array
    {
        return [
            ['DT-101', 'GPS Tracker', '2026-11-30', 'rusak', 'SN-12345', 'SN-67890', 'Contoh baris, hapus sebelum mengunggah'],
        ];
    }

    public function analyze(array $rows): array
    {
        $units = Unit::query()->get(['id', 'unit_no'])->keyBy(fn(Unit $u) => Values::key($u->unit_no));
        $devices = Device::query()->get(['id', 'name', 'need_sn'])->keyBy(fn(Device $d) => Values::key($d->name));

        $errors = [];
        $reported = [];
        $plan = [];
        $seen = [];
        $snIgnored = 0;

        $add = function (int $line, string $message) use (&$errors): void {
            $errors[] = ['line' => $line, 'message' => $message];
        };
        $addOnce = function (string $id, int $line, string $message) use (&$errors, &$reported): void {
            if (! isset($reported[$id])) {
                $reported[$id] = true;
                $errors[] = ['line' => $line, 'message' => $message];
            }
        };

        foreach ($rows as $row) {
            $line = $row['line'];
            $d = $row['data'];
            $valid = true;

            // ---- unit ----
            $unit = null;
            if ($d['unit_no'] === '') {
                $add($line, 'Nomor unit kosong.');
                $valid = false;
            } else {
                $unitKey = Values::key($d['unit_no']);
                $unit = $units->get($unitKey);

                if ($unit === null) {
                    $addOnce('u|' . $unitKey, $line, "Unit \"{$d['unit_no']}\" tidak ditemukan di project ini. Tambahkan dulu di Master Unit.");
                    $valid = false;
                }
            }

            // ---- device ----
            $device = null;
            if ($d['device'] === '') {
                $add($line, 'Nama device kosong.');
                $valid = false;
            } else {
                $deviceKey = Values::key($d['device']);
                $device = $devices->get($deviceKey);

                if ($device === null) {
                    $addOnce('d|' . $deviceKey, $line, "Device \"{$d['device']}\" tidak ditemukan di Master Device project ini. Periksa ejaannya.");
                    $valid = false;
                }
            }

            // ---- tanggal ----
            $date = Values::date($d['date']);
            if ($date === null) {
                $add($line, "Tanggal \"{$d['date']}\" tidak valid. Gunakan format 2026-11-30 atau 30-11-2026.");
                $valid = false;
            } elseif (Values::isFuture($date)) {
                $add($line, 'Tanggal penggantian tidak boleh di masa depan.');
                $valid = false;
            }

            // ---- alasan ----
            $reason = ReplacementReason::tryFrom(str_replace(' ', '_', Values::key($d['reason'])));
            if ($reason === null) {
                $add($line, "Alasan \"{$d['reason']}\" tidak dikenal. Gunakan: rusak, hilang, upgrade, lainnya, atau sn diubah.");
                $valid = false;
            }

            // ---- serial number dan catatan ----
            $old = $d['old_sn'];
            $new = $d['new_sn'];

            if (mb_strlen($old) > 200 || mb_strlen($new) > 200) {
                $add($line, 'Serial number lebih dari 200 karakter.');
                $valid = false;
            }

            if (mb_strlen($d['note']) > 2000) {
                $add($line, 'Catatan lebih dari 2000 karakter.');
                $valid = false;
            }

            if ($device !== null) {
                if ($device->need_sn) {
                    if ($new === '') {
                        $add($line, "Serial number baru wajib untuk device \"{$d['device']}\" (device ini memakai serial number).");
                        $valid = false;
                    }
                } else {
                    if ($old !== '' || $new !== '') {
                        $snIgnored++;
                    }
                    $old = '';
                    $new = '';
                }
            }

            if (! $valid || $unit === null || $device === null || $date === null || $reason === null) {
                continue;
            }

            // ---- duplikat di dalam file ----
            $signature = implode('|', [$unit->getKey(), $device->getKey(), $date, Values::key($old), Values::key($new)]);

            if (isset($seen[$signature])) {
                $add($line, "Catatan ini kembar dengan baris {$seen[$signature]} di file yang sama.");
                continue;
            }

            $seen[$signature] = $line;

            $plan[] = [
                'signature' => $signature,
                'line' => $line,
                'unit_id' => $unit->getKey(),
                'unit_no' => $unit->unit_no,
                'device_id' => $device->getKey(),
                'device_name' => $device->name,
                'date' => $date,
                'old_sn' => $old,
                'new_sn' => $new,
                'reason' => $reason->value,
                'note' => $d['note'] !== '' ? $d['note'] : null,
            ];
        }

        // ---- duplikat terhadap data yang sudah ada ----
        if ($plan !== []) {
            $existing = [];
            $unitIds = array_values(array_unique(array_column($plan, 'unit_id')));

            Replacement::query()
                ->whereIn('unit_id', $unitIds)
                ->get(['unit_id', 'device_id', 'replaced_at', 'old_sn', 'new_sn'])
                ->each(function (Replacement $r) use (&$existing): void {
                    $existing[implode('|', [
                        $r->unit_id,
                        $r->device_id,
                        $r->replaced_at?->format('Y-m-d'),
                        Values::key((string) $r->old_sn),
                        Values::key((string) $r->new_sn),
                    ])] = true;
                });

            foreach ($plan as $p) {
                if (isset($existing[$p['signature']])) {
                    $add($p['line'], "Catatan ini sudah tercatat sebelumnya (unit {$p['unit_no']}, {$p['device_name']}, {$p['date']}).");
                }
            }
        }

        $warnings = ['Import ini hanya menambah riwayat penggantian. Serial number pada data instalasi unit tidak diubah.'];

        if ($snIgnored > 0) {
            $warnings[] = "{$snIgnored} baris memuat serial number untuk device yang tidak memakai serial number. Serial number itu diabaikan.";
        }

        return [
            'errors' => $errors,
            'warnings' => $warnings,
            'summary' => [
                'Baris data' => count($rows),
                'Catatan yang akan ditambahkan' => count($plan),
            ],
            'plan' => $plan,
        ];
    }

    public function apply(array $plan, User $user): int
    {
        $projectId = app(CurrentProject::class)->id();

        foreach ($plan as $p) {
            $replacement = new Replacement([
                'project_id' => $projectId,
                'unit_id' => $p['unit_id'],
                'unit_no' => $p['unit_no'],
                'device_id' => $p['device_id'],
                'device_name' => $p['device_name'],
                'replaced_at' => $p['date'],
                'old_sn' => $p['old_sn'],
                'new_sn' => $p['new_sn'],
                'reason' => $p['reason'],
                'note' => $p['note'],
                'created_by' => $user->getKey(),
            ]);
            $replacement->save();
        }

        return count($plan);
    }

}
