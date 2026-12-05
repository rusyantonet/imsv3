<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ReplacementSheet extends SafeSheet implements FromArray, WithHeadings
{
    /** @param array<int, array<string, mixed>> $rows */
    public function __construct(private array $rows)
    {
    }

    public function title(): string
    {
        return 'Penggantian';
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return ['Tanggal', 'Unit', 'Device', 'SN lama', 'SN baru', 'Alasan', 'Catatan', 'Dicatat oleh'];
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        return array_map(fn (array $r) => [
            $r['date'] ?? '',
            $r['unit_no'],
            $r['device'],
            $r['old_sn'],
            $r['new_sn'],
            $r['reason'],
            $r['note'] ?? '',
            $r['by'] ?? '',
        ], $this->rows);
    }
}
