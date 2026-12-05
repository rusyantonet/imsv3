<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Daftar Master Unit (satu sheet). Kolom sama dengan template import Master Unit. */
class UnitSheet extends SafeSheet implements Export, FromArray, WithHeadings
{
    /** @param array<int, array<int, mixed>> $rows */
    public function __construct(private array $rows)
    {
    }

    public function title(): string
    {
        return 'Master Unit';
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return ['Nomor Unit', 'Tipe', 'Catatan', 'Aktif'];
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        return $this->rows;
    }
}
