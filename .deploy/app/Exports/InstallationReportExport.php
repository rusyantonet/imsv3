<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class InstallationReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $overview
     * @param  array<int, array<string, mixed>>  $replacements
     */
    public function __construct(private array $overview, private array $replacements)
    {
    }

    /** @return array<int, SafeSheet> */
    public function sheets(): array
    {
        return [
            new InstallationSheet($this->overview),
            new ReplacementSheet($this->replacements),
        ];
    }
}
