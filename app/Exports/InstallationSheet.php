<?php

namespace App\Exports;

use App\Services\ReportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InstallationSheet extends SafeSheet implements FromArray, WithHeadings
{
    /** @param array<string, mixed> $overview */
    public function __construct(private array $overview)
    {
    }

    public function title(): string
    {
        return 'Instalasi';
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        $head = ['No', 'Unit', 'Tipe', 'Tanggal instalasi', 'Terpasang', 'Pending', 'Belum dicatat', 'Tidak diperlukan', 'Target', 'Status'];

        foreach ($this->overview['devices'] as $d) {
            $head[] = $d['name'];

            if ($d['need_sn']) {
                $head[] = $d['name'].' (SN)';
            }
        }

        return $head;
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $out = [];

        foreach ($this->overview['rows'] as $i => $r) {
            $line = [
                $i + 1,
                $r['unit_no'],
                $r['type'],
                $r['installed_at'] ?? '',
                $r['installed'],
                $r['pending'],
                $r['unrecorded'],
                $r['not_required'],
                $r['target'],
                $r['status_label'],
            ];

            foreach ($this->overview['devices'] as $d) {
                $cell = $r['devices'][$d['id']];
                $line[] = $cell['status'] !== null
                    ? (ReportService::ITEM_LABELS[$cell['status']] ?? $cell['status'])
                    : 'Belum dicatat';

                if ($d['need_sn']) {
                    $line[] = $cell['sn'] ?? '';
                }
            }

            $out[] = $line;
        }

        return $out;
    }
}
