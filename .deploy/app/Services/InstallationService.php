<?php

namespace App\Services;

use App\Enums\ReplacementReason;
use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InstallationService
{
    public const DISK = 'r2'; // private Cloudflare R2

    /**
     * Simpan (buat atau perbarui) data instalasi satu unit.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(Unit $unit, array $data, User $user): Installation
    {
        $newFiles = [];
        $oldFiles = [];

        try {
            $installation = DB::transaction(function () use ($unit, $data, $user, &$newFiles, &$oldFiles) {
                $installation = Installation::query()
                    ->where('unit_id', $unit->getKey())
                    ->lockForUpdate()
                    ->first()
                    ?? new Installation(['unit_id' => $unit->getKey(), 'created_by' => $user->getKey()]);

                $installation->fill([
                    'unit_no' => $unit->unit_no,
                    'installed_at' => $data['installed_at'],
                    'updated_by' => $user->getKey(),
                ])->save();

                $devices = Device::query()
                    ->whereIn('id', collect($data['items'])->pluck('device_id'))
                    ->get()
                    ->keyBy('id');

                $existing = $installation->items()->get()->keyBy('device_id');

                foreach ($data['items'] as $row) {
                    $device = $devices->get($row['device_id']);

                    $item = $existing->get($device->getKey())
                        ?? new InstallationItem([
                            'installation_id' => $installation->getKey(),
                            'device_id' => $device->getKey(),
                        ]);

                    $item->status = $row['status'];
                    $notRequired = $row['status'] === InstallationItem::STATUS_NOT_REQUIRED;

                    // Serial number: hanya untuk device yang memakai SN
                    if ($device->need_sn) {
                        $oldSn = trim((string) $item->serial_number);

                        if ($notRequired) {
                            // Tidak diperlukan: SN dikosongkan, bukan penggantian perangkat
                            $item->serial_number = null;
                        } else {
                            $newSn = trim((string) ($row['serial_number'] ?? ''));
                            $item->serial_number = $newSn !== '' ? $newSn : null;

                            // SN yang sudah terisi diganti: catat otomatis di riwayat penggantian
                            if ($oldSn !== '' && $newSn !== '' && $oldSn !== $newSn) {
                                Replacement::create([
                                    'unit_id' => $unit->getKey(),
                                    'unit_no' => $unit->unit_no,
                                    'device_id' => $device->getKey(),
                                    'device_name' => $device->name,
                                    'replaced_at' => now()->toDateString(),
                                    'old_sn' => $oldSn,
                                    'new_sn' => $newSn,
                                    'reason' => ReplacementReason::SnDiubah->value,
                                    'created_by' => $user->getKey(),
                                ]);
                            }
                        }
                    }

                    // Foto: hanya untuk device yang memakai foto
                    if ($device->need_photo) {
                        $old = $item->photo;
                        $file = $row['photo'] ?? null;

                        if ($notRequired) {
                            // Tidak diperlukan: foto lama dihapus, foto yang terkirim diabaikan
                            if ($old) {
                                $item->photo = null;
                                $oldFiles[] = $old;
                            }
                        } elseif ($file instanceof UploadedFile) {
                            $path = $file->store('installations', self::DISK);
                            $newFiles[] = $path;
                            $item->photo = $path;
                            if ($old) {
                                $oldFiles[] = $old;
                            }
                        } elseif (! empty($row['remove_photo']) && $old) {
                            $item->photo = null;
                            $oldFiles[] = $old;
                        }
                    }

                    $item->save();
                }

                return $installation;
            });
        } catch (Throwable $e) {
            // Transaksi dibatalkan: buang foto yang sempat tersimpan
            foreach ($newFiles as $path) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }

        // Sudah tersimpan: baru hapus foto lama yang tergantikan
        foreach ($oldFiles as $path) {
            Storage::disk(self::DISK)->delete($path);
        }

        return $installation;
    }
}
