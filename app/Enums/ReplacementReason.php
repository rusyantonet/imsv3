<?php

namespace App\Enums;

enum ReplacementReason: string
{
    case Rusak = 'rusak';
    case Hilang = 'hilang';
    case Upgrade = 'upgrade';
    case Lainnya = 'lainnya';
    case SnDiubah = 'sn_diubah'; // dicatat otomatis saat SN diubah lewat form instalasi

    public function label(): string
    {
        return match ($this) {
            self::Rusak => 'Rusak',
            self::Hilang => 'Hilang',
            self::Upgrade => 'Upgrade',
            self::Lainnya => 'Lainnya',
            self::SnDiubah => 'SN diubah',
        };
    }

    /**
     * Alasan yang boleh dipilih di form (SnDiubah hanya dicatat otomatis).
     *
     * @return array<int, self>
     */
    public static function selectable(): array
    {
        return [self::Rusak, self::Hilang, self::Upgrade, self::Lainnya];
    }
}
