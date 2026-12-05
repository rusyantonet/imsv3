<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InventorySheet extends SafeSheet implements Export, FromArray, WithHeadings
{
    /**
     * @param array<int, array<int, mixed>> $rows
     */
    public function __construct(
        private array $rows,
        private string $sheetTitle
    ) {
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama',
            'Jumlah',
            'Satuan',
            'Status',
            'Keterangan',
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }
}
