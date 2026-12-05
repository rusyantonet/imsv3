<?php

namespace App\Services\Import;

use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Unit;
use App\Models\User;
use App\Support\CurrentProject;

class InstallationImporter implements Importer
{
    public function key(): string
    {
        return 'installations';
    }

    public function label(): string
    {
        return 'Data Instalasi';
    }

    public function description(): string
    {
        return 'Menambah data instalasi dengan satu baris CSV untuk satu unit. Kolom perangkat dibuat otomatis berdasarkan Master Device aktif. Unit yang sudah memiliki instalasi ditolak.';
    }

    /**
     * Mengambil Master Device yang aktif.
     * Urutan mengikuti kolom sort pada Master Device.
     */
    private function activeDevices()
    {
        return Device::query()
            ->where('active', true)
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['id', 'name', 'need_sn', 'need_photo']);
    }

    /**
     * Membuat key internal yang stabil berdasarkan UUID device.
     * Nama device tidak digunakan sebagai key internal agar aman
     * terhadap spasi dan karakter khusus.
     */
    private function deviceColumnKey(Device $device, string $field): string
    {
        $id = str_replace('-', '', (string) $device->getKey());

        return "device_{$id}_{$field}";
    }

    public function columns(): array
    {
        $columns = [
            'unit_no' => [
                'header' => 'Nomor Unit',
                'required' => true,
                'aliases' => ['unit_no', 'unit', 'nomor_unit', 'no_unit', 'nomor'],
                'help' => 'Nomor unit yang sudah terdaftar di Master Unit.',
            ],
            'type' => [
                'header' => 'Tipe Unit',
                'required' => false,
                'aliases' => ['type', 'tipe', 'jenis'],
                'help' => 'Referensi validasi terhadap tipe di Master Unit.',
            ],
            'unit_notes' => [
                'header' => 'Catatan Unit',
                'required' => false,
                'aliases' => ['unit_notes', 'catatan', 'notes', 'keterangan'],
                'help' => 'Referensi validasi terhadap catatan di Master Unit.',
            ],
            'date' => [
                'header' => 'Tanggal Instalasi',
                'required' => true,
                'aliases' => ['date', 'tanggal', 'tanggal_instalasi', 'installed_at'],
                'help' => 'Contoh: 2026-11-30 atau 30-11-2026.',
            ],
            'remarks' => [
                'header' => 'Remarks',
                'required' => false,
                'aliases' => ['remark', 'remarks', 'catatan_instalasi'],
                'help' => 'Catatan instalasi, maksimal 2000 karakter.',
            ],
        ];

        foreach ($this->activeDevices() as $device) {
            $columns[$this->deviceColumnKey($device, 'status')] = [
                'header' => "{$device->name} - Status",
                'required' => false,
                'aliases' => [
                    "{$device->name}_status",
                    "{$device->name} status",
                ],
                'help' => 'terpasang, pending, tidak diperlukan, atau kosong jika belum dicatat.',
            ];

            $columns[$this->deviceColumnKey($device, 'sn')] = [
                'header' => "{$device->name} - SN",
                'required' => false,
                'aliases' => [
                    "{$device->name}_sn",
                    "{$device->name} serial_number",
                    "{$device->name} serial",
                ],
                'help' => 'Serial number perangkat. Wajib jika perangkat ber-SN berstatus terpasang.',
            ];
        }

        return $columns;
    }

    public function example(): array
    {
        $example = [
            'DT-101',
            'Dump Truck',
            '',
            '2026-11-30',
            'Contoh baris, sesuaikan dengan data aktual.',
        ];

        foreach ($this->activeDevices() as $device) {
            // Status dan SN sengaja dikosongkan agar tidak
            // menjadi data instalasi jika contoh langsung diunggah.
            $example[] = '';
            $example[] = '';
        }

        return [$example];
    }

    private function status(string $value): ?string
    {
        return match (str_replace('_', ' ', Values::key($value))) {
            'terpasang', 'installed', 'pasang' => InstallationItem::STATUS_INSTALLED,
            'pending', 'tertunda' => InstallationItem::STATUS_PENDING,
            'tidak diperlukan', 'not required' => InstallationItem::STATUS_NOT_REQUIRED,
            default => null,
        };
    }

    public function analyze(array $rows): array
    {
        $units = Unit::query()
            ->get(['id', 'unit_no', 'type', 'notes', 'active'])
            ->keyBy(fn(Unit $unit) => Values::key($unit->unit_no));

        $devices = $this->activeDevices();

        $hasInstallation = Installation::query()
            ->pluck('unit_id')
            ->flip();

        $errors = [];
        $warnings = [];
        $plan = [];
        $seenUnits = [];

        $counts = [
            InstallationItem::STATUS_INSTALLED => 0,
            InstallationItem::STATUS_PENDING => 0,
            InstallationItem::STATUS_NOT_REQUIRED => 0,
        ];

        $photoMissing = 0;
        $snIgnored = 0;

        $add = function (int $line, string $message) use (&$errors): void {
            $errors[] = [
                'line' => $line,
                'message' => $message,
            ];
        };

        foreach ($rows as $row) {
            $line = $row['line'];
            $d = $row['data'];
            $valid = true;

            // -------------------------------------------------
            // UNIT
            // -------------------------------------------------

            $unitName = $d['unit_no'];
            $unit = null;

            if ($unitName === '') {
                $add($line, 'Nomor unit kosong.');
                $valid = false;
            } else {
                $unitKey = Values::key($unitName);

                if (isset($seenUnits[$unitKey])) {
                    $add(
                        $line,
                        "Nomor unit \"{$unitName}\" duplikat dengan baris {$seenUnits[$unitKey]} di file ini. Satu unit hanya boleh satu baris."
                    );
                    $valid = false;
                } else {
                    $seenUnits[$unitKey] = $line;
                }

                $unit = $units->get($unitKey);

                if ($unit === null) {
                    $add(
                        $line,
                        "Unit \"{$unitName}\" tidak ditemukan di project ini. Tambahkan dulu di Master Unit."
                    );
                    $valid = false;
                } elseif (! $unit->active) {
                    $add($line, "Unit \"{$unitName}\" nonaktif.");
                    $valid = false;
                } elseif ($hasInstallation->has($unit->getKey())) {
                    $add(
                        $line,
                        "Unit \"{$unitName}\" sudah punya data instalasi. Import tidak menimpa data yang sudah ada."
                    );
                    $valid = false;
                }
            }

            // -------------------------------------------------
            // VALIDASI TIPE DAN CATATAN UNIT
            // Hanya validasi, tidak mengubah Master Unit.
            // -------------------------------------------------

            if ($unit !== null) {
                if (
                    $d['type'] !== ''
                    && Values::key($d['type']) !== Values::key((string) $unit->type)
                ) {
                    $add(
                        $line,
                        "Tipe Unit \"{$d['type']}\" tidak sesuai dengan Master Unit ({$unit->type})."
                    );
                    $valid = false;
                }

                if (
                    $d['unit_notes'] !== ''
                    && Values::key($d['unit_notes']) !== Values::key((string) $unit->notes)
                ) {
                    $add(
                        $line,
                        'Catatan Unit tidak sesuai dengan Master Unit.'
                    );
                    $valid = false;
                }
            }

            // -------------------------------------------------
            // TANGGAL INSTALASI
            // -------------------------------------------------

            $date = Values::date($d['date']);

            if ($date === null) {
                $add(
                    $line,
                    "Tanggal instalasi \"{$d['date']}\" tidak valid. Gunakan format 2026-11-30 atau 30-11-2026."
                );
                $valid = false;
            } elseif (Values::isFuture($date)) {
                $add($line, 'Tanggal instalasi tidak boleh di masa depan.');
                $valid = false;
            }

            // -------------------------------------------------
            // REMARKS
            // -------------------------------------------------

            $remarks = $d['remarks'];

            if (mb_strlen($remarks) > 2000) {
                $add($line, 'Remarks lebih dari 2000 karakter.');
                $valid = false;
            }

            // -------------------------------------------------
            // DEVICE STATUS DAN SERIAL NUMBER
            // -------------------------------------------------

            $items = [];
            $rowCounts = [
                InstallationItem::STATUS_INSTALLED => 0,
                InstallationItem::STATUS_PENDING => 0,
                InstallationItem::STATUS_NOT_REQUIRED => 0,
            ];

            $rowPhotoMissing = 0;
            $rowSnIgnored = 0;

            foreach ($devices as $device) {
                $statusKey = $this->deviceColumnKey($device, 'status');
                $snKey = $this->deviceColumnKey($device, 'sn');

                $statusValue = $d[$statusKey] ?? '';
                $sn = $d[$snKey] ?? '';

                // Status kosong = belum dicatat.
                // Tidak membuat InstallationItem untuk device ini.
                if ($statusValue === '') {
                    continue;
                }

                $status = $this->status($statusValue);

                if ($status === null) {
                    $add(
                        $line,
                        "Status \"{$statusValue}\" untuk device \"{$device->name}\" tidak dikenal. Gunakan: terpasang, pending, atau tidak diperlukan."
                    );
                    $valid = false;
                    continue;
                }

                if (mb_strlen($sn) > 200) {
                    $add(
                        $line,
                        "Serial number device \"{$device->name}\" lebih dari 200 karakter."
                    );
                    $valid = false;
                    continue;
                }

                if ($device->need_sn) {
                    if (
                        $status === InstallationItem::STATUS_INSTALLED
                        && $sn === ''
                    ) {
                        $add(
                            $line,
                            "Serial number wajib untuk device \"{$device->name}\" yang berstatus terpasang."
                        );
                        $valid = false;
                    }

                    if ($status === InstallationItem::STATUS_NOT_REQUIRED) {
                        $sn = '';
                    }
                } else {
                    if ($sn !== '') {
                        $rowSnIgnored++;
                    }

                    $sn = '';
                }

                $items[] = [
                    'device_id' => $device->getKey(),
                    'status' => $status,
                    'serial_number' => $sn !== '' ? $sn : null,
                ];

                $rowCounts[$status]++;

                if (
                    $status === InstallationItem::STATUS_INSTALLED
                    && $device->need_photo
                ) {
                    $rowPhotoMissing++;
                }
            }

            if (count($items) === 0) {
                $add(
                    $line,
                    'Minimal satu status perangkat harus diisi untuk setiap unit.'
                );
                $valid = false;
            }

            // -------------------------------------------------
            // SIMPAN KE PLAN JIKA SELURUH BARIS VALID
            // -------------------------------------------------

            if (! $valid || $unit === null || $date === null) {
                continue;
            }

            $plan[] = [
                'unit_id' => $unit->getKey(),
                'unit_no' => $unit->unit_no,
                'date' => $date,
                'remarks' => $remarks !== '' ? $remarks : null,
                'items' => $items,
            ];

            foreach ($rowCounts as $status => $count) {
                $counts[$status] += $count;
            }

            $photoMissing += $rowPhotoMissing;
            $snIgnored += $rowSnIgnored;
        }

        // -----------------------------------------------------
        // WARNINGS
        // -----------------------------------------------------

        $activeDeviceCount = $devices->count();

        $incomplete = count(array_filter(
            $plan,
            fn(array $unit) => count($unit['items']) < $activeDeviceCount
        ));

        if ($incomplete > 0) {
            $warnings[] = "{$incomplete} unit tidak mencantumkan semua device aktif. Status device yang kosong akan dianggap \"Belum dicatat\".";
        }

        if ($photoMissing > 0) {
            $warnings[] = "{$photoMissing} device terpasang membutuhkan foto, tetapi import tidak membawa foto. Foto bisa dilengkapi melalui form Ubah di halaman Instalasi.";
        }

        if ($snIgnored > 0) {
            $warnings[] = "{$snIgnored} serial number diabaikan karena device tidak memerlukan serial number.";
        }

        return [
            'errors' => $errors,
            'warnings' => $warnings,
            'summary' => [
                'Baris data' => count($rows),
                'Unit yang akan ditambahkan' => count($plan),
                'Device terpasang' => $counts[InstallationItem::STATUS_INSTALLED],
                'Device pending' => $counts[InstallationItem::STATUS_PENDING],
                'Device tidak diperlukan' => $counts[InstallationItem::STATUS_NOT_REQUIRED],
            ],
            'plan' => $plan,
        ];
    }

    public function apply(array $plan, User $user): int
    {
        $projectId = app(CurrentProject::class)->id();

        foreach ($plan as $p) {
            $installation = new Installation([
                'project_id' => $projectId,
                'unit_id' => $p['unit_id'],
                'unit_no' => $p['unit_no'],
                'installed_at' => $p['date'],
                'remarks' => $p['remarks'],
                'created_by' => $user->getKey(),
                'updated_by' => $user->getKey(),
            ]);

            $installation->save();

            foreach ($p['items'] as $item) {
                InstallationItem::create([
                    'installation_id' => $installation->getKey(),
                    'device_id' => $item['device_id'],
                    'status' => $item['status'],
                    'serial_number' => $item['serial_number'],
                ]);
            }
        }

        return count($plan);
    }
}
