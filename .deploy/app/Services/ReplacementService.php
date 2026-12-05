<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Installation;
use App\Models\InstallationItem;
use App\Models\Replacement;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReplacementService
{
    /**
     * Catat penggantian satu device pada satu unit, dan perbarui
     * serial number pada data instalasinya (dalam satu transaksi).
     *
     * @param  array<string, mixed>  $data
     */
    public function replace(Unit $unit, Device $device, array $data, ?UploadedFile $photo, User $user): Replacement
    {
        $path = null;

        try {
            return DB::transaction(function () use ($unit, $device, $data, $photo, $user, &$path) {
                $installation = Installation::query()
                    ->where('unit_id', $unit->getKey())
                    ->lockForUpdate()
                    ->first();

                $item = $installation
                    ? $installation->items()->where('device_id', $device->getKey())->lockForUpdate()->first()
                    : null;

                if (! $item || $item->status !== InstallationItem::STATUS_INSTALLED) {
                    throw ValidationException::withMessages([
                        'device_id' => 'Device ini belum berstatus Terpasang pada unit tersebut.',
                    ]);
                }

                $oldSn = '';
                $newSn = '';

                if ($device->need_sn) {
                    $oldSn = trim((string) $item->serial_number);
                    $newSn = trim((string) ($data['new_sn'] ?? ''));

                    if ($newSn === '') {
                        throw ValidationException::withMessages(['new_sn' => 'Serial number baru wajib diisi.']);
                    }

                    if ($newSn === $oldSn) {
                        throw ValidationException::withMessages(['new_sn' => 'Serial number baru sama dengan yang lama.']);
                    }
                }

                if ($photo) {
                    $path = $photo->store('replacements', InstallationService::DISK);
                }

                $replacement = Replacement::create([
                    'unit_id' => $unit->getKey(),
                    'unit_no' => $unit->unit_no,
                    'device_id' => $device->getKey(),
                    'device_name' => $device->name,
                    'replaced_at' => $data['replaced_at'],
                    'old_sn' => $oldSn,
                    'new_sn' => $newSn,
                    'reason' => $data['reason'],
                    'note' => $data['note'] ?? null,
                    'photo' => $path,
                    'created_by' => $user->getKey(),
                ]);

                if ($device->need_sn) {
                    $item->serial_number = $newSn;
                    $item->save();
                }

                // "Terakhir diubah" pada data instalasi ikut diperbarui
                $installation->forceFill(['updated_by' => $user->getKey(), 'updated_at' => now()])->save();

                return $replacement;
            });
        } catch (Throwable $e) {
            // Transaksi dibatalkan: buang foto yang sempat tersimpan
            if ($path) {
                Storage::disk(InstallationService::DISK)->delete($path);
            }

            throw $e;
        }
    }
}
