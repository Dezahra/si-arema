<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ArchiveSheetExport implements Export, FromArray, WithColumnWidths, WithEvents, WithTitle
{
    public function __construct(
        public Collection $files,
        public string $divisionTitle = 'BIDANG KEUANGAN TATA USAHA',
        public string $yearTitle = 'TAHUN 2026',
        public string $sheetTitle = 'Daftar Arsip'
    ) {}

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $rows = [
            // Row 1
            ['DAFTAR ARSIP'],
            // Row 2
            ['BADAN PUSAT STATISTIK KOTA MALANG PROVINSI JAWA TIMUR'],
            // Row 3
            [strtoupper($this->divisionTitle)],
            // Row 4
            [strtoupper($this->yearTitle)],
            // Row 5
            [''],
            // Row 6: Header Tabel
            [
                'NOMOR BERKAS',
                'NOMOR BOKS',
                'NOMOR RAK DAN BARIS',
                'RUANGAN/GEDUNG',
                'UNIT PENGOLAH',
                'KODE KLASIFIKASI',
                'URAIAN',
                'TAHUN CIPTA',
                'JUMLAH',
                'KONDISI',
                'MEDIA SIMPAN',
                'RETENSI AKTIF',
                'RETENSI INAKTIF',
                'NASIB AKHIR',
                'KUALIFIKASI KEAMANAN',
                'HAK AKSES',
            ],
        ];

        foreach ($this->files as $file) {
            $box = $file->box;
            $rack = $box ? ($box->rack_number ?: ($box->rack_location ?: '')) : '';
            $room = $box ? ($box->room_building ?: '') : '';
            $boxNum = $box ? $box->box_number : '';
            $desc = $file->description ?: ($file->title ?: "Berkas No. {$file->file_number}");
            $year = $file->created_year ?: ($box ? $box->year : '');

            $rows[] = [
                $file->file_number,
                $boxNum,
                $rack,
                $room,
                $file->processing_unit ?: '',
                $file->classification_code ?: '',
                $desc,
                $year,
                $file->quantity ?: '1 Berkas',
                $file->condition ?: 'Baik',
                $file->storage_media ?: 'Kertas',
                $file->active_retention ?: 3,
                $file->inactive_retention ?: 7,
                $file->final_disposition ?: $file->retention_status,
                $file->security_classification ?: 'Tertutup',
                $file->access_rights ?: 'Unit Pengolah Terkait',
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 15, // NOMOR BERKAS
            'B' => 15, // NOMOR BOKS
            'C' => 22, // NOMOR RAK DAN BARIS
            'D' => 22, // RUANGAN/GEDUNG
            'E' => 26, // UNIT PENGOLAH
            'F' => 18, // KODE KLASIFIKASI
            'G' => 65, // URAIAN
            'H' => 14, // TAHUN CIPTA
            'I' => 14, // JUMLAH
            'J' => 14, // KONDISI
            'K' => 14, // MEDIA SIMPAN
            'L' => 14, // RETENSI AKTIF
            'M' => 14, // RETENSI INAKTIF
            'N' => 14, // NASIB AKHIR
            'O' => 22, // KUALIFIKASI KEAMANAN
            'P' => 24, // HAK AKSES
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                // 1. Merge Header rows A1:P1 through A4:P4
                $sheet->mergeCells('A1:P1');
                $sheet->mergeCells('A2:P2');
                $sheet->mergeCells('A3:P3');
                $sheet->mergeCells('A4:P4');

                // 2. Format title block
                $sheet->getStyle('A1:P4')->getFont()->setBold(true)->setSize(12)->setName('Arial');
                $sheet->getStyle('A1:P4')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);

                $sheet->getRowDimension(1)->setRowHeight(20);
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getRowDimension(3)->setRowHeight(20);
                $sheet->getRowDimension(4)->setRowHeight(20);
                $sheet->getRowDimension(5)->setRowHeight(10);
                $sheet->getRowDimension(6)->setRowHeight(30);

                // 3. Format Table Header row 6
                $sheet->getStyle('A6:P6')->getFont()->setBold(true)->setSize(10)->setName('Arial');
                $sheet->getStyle('A6:P6')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                $sheet->getStyle('A6:P6')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF2F4F7');

                // 4. Data styling and borders
                $fileCount = $this->files->count();
                $lastRow = max(6, 6 + $fileCount);

                // Thin border for entire table A6:P{lastRow}
                $sheet->getStyle("A6:P{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                if ($fileCount > 0) {
                    $sheet->getStyle("A7:P{$lastRow}")->getFont()->setSize(10)->setName('Arial');
                    $sheet->getStyle("A7:P{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    // Center-aligned columns: A, B, C, D, F, H, I, J, K, L, M, N, O
                    $sheet->getStyle("A7:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F7:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H7:O{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Left-aligned columns: E, G, P
                    $sheet->getStyle("E7:E{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("G7:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                    $sheet->getStyle("P7:P{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }
            },
        ];
    }
}
