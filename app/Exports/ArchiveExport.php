<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ArchiveExport implements Export, WithMultipleSheets
{
    public function __construct(
        public Collection $files,
        public string $divisionTitle = 'BIDANG KEUANGAN TATA USAHA',
        public ?string $yearTitle = null
    ) {}

    /**
     * @return array<int, ArchiveSheetExport>
     */
    public function sheets(): array
    {
        if ($this->files->isEmpty()) {
            return [
                new ArchiveSheetExport(
                    collect(),
                    $this->divisionTitle,
                    $this->yearTitle ?: 'TAHUN '.date('Y'),
                    'Daftar Arsip'
                ),
            ];
        }

        // Group files by created_year or box year
        $byYear = $this->files->groupBy(function ($file): string {
            return (string) ($file->created_year ?: ($file->box->year ?? date('Y')));
        });

        // If there is only 1 year or yearTitle was specified explicitly (e.g. filtered by year)
        if ($byYear->count() === 1 || ($this->yearTitle !== null && $this->yearTitle !== '')) {
            $singleYear = $byYear->keys()->first();

            return [
                new ArchiveSheetExport(
                    $this->files,
                    $this->divisionTitle,
                    $this->yearTitle ?: "TAHUN {$singleYear}",
                    (string) $singleYear
                ),
            ];
        }

        // Multi-year: create a distinct sheet for each year (e.g. 2020, 2019, 2018, 2017)
        $sheets = [];
        foreach ($byYear->sortKeysDesc() as $year => $yearFiles) {
            $sheets[] = new ArchiveSheetExport(
                $yearFiles,
                $this->divisionTitle,
                "TAHUN {$year}",
                (string) $year
            );
        }

        return $sheets;
    }
}
