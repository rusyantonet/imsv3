<?php

namespace App\Services\Import;

use Carbon\CarbonImmutable;

/** Pembantu parsing nilai dari sel CSV. */
final class Values
{
    /** Kunci perbandingan: huruf kecil dengan spasi dirapikan. */
    public static function key(string $value): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($value));

        return mb_strtolower($collapsed ?? trim($value));
    }

    /** Terima 2026-11-30, 30-11-2026, 30/11/2026, 30.11.2026 (jam diabaikan). Kembalikan Y-m-d atau null. */
    public static function date(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $value = preg_replace('/[ T]\d{1,2}:\d{2}(:\d{2})?(\.\d+)?(Z|[+-]\d{2}:?\d{2})?$/', '', $value) ?? $value;

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) === 1) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
        } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
        } else {
            return null;
        }

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    /** Sampai besok masih dianggap wajar (toleransi beda zona waktu), selebihnya masa depan. */
    public static function isFuture(string $ymd): bool
    {
        return $ymd > CarbonImmutable::today()->addDay()->toDateString();
    }

    /** ya/tidak. Kosong dianggap ya. Selain itu null (tidak valid). */
    public static function boolean(string $value): ?bool
    {
        return match (self::key($value)) {
            '', 'ya', 'y', '1', 'true', 'yes', 'aktif' => true,
            'tidak', 't', 'n', '0', 'false', 'no', 'nonaktif' => false,
            default => null,
        };
    }
}
