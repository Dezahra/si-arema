<?php

namespace App\Imports;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\BeforeSheet;

class ArchiveImport implements ToCollection, WithEvents, WithHeadingRow
{
    /**
     * Name of the sheet currently being processed.
     */
    protected ?string $currentSheetTitle = null;

    /**
     * Set of unique box IDs affected by this import.
     *
     * @var array<int, bool>
     */
    protected array $importedBoxIds = [];

    /**
     * Total number of files imported or updated.
     */
    protected int $importedFilesCount = 0;

    /**
     * In-memory cache for ArchiveBox instances by year and box number.
     *
     * @var array<string, ArchiveBox>
     */
    protected array $boxesCache = [];

    public function __construct(
        public string $division = 'BIDANG KEUANGAN',
        public int $filesPerBox = 15
    ) {}

    /**
     * Specify that table headers are located on row 6.
     */
    public function headingRow(): int
    {
        return 6;
    }

    /**
     * Register events to capture worksheet information.
     *
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event): void {
                $this->currentSheetTitle = $event->sheet->getTitle();
            },
        ];
    }

    /**
     * Process each sheet's rows.
     *
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $fileNumberRaw = $row['nomor_berkas']
                ?? $row['no_berkas']
                ?? $row['nomor']
                ?? $row['no']
                ?? null;

            // Ignore row if nomor_berkas is empty or not numeric
            if ($fileNumberRaw === null || ! is_numeric(trim((string) $fileNumberRaw))) {
                continue;
            }

            $fileNumber = (int) trim((string) $fileNumberRaw);
            if ($fileNumber <= 0) {
                continue;
            }

            // Extract Year: check tahun_cipta, or sheet name if numeric (e.g. "2020"), or fallback to current year
            $yearRaw = $row['tahun_cipta']
                ?? $row['tahun']
                ?? $row['thn_cipta']
                ?? $row['thn']
                ?? null;

            if ($yearRaw !== null && is_numeric(trim((string) $yearRaw))) {
                $year = (int) trim((string) $yearRaw);
            } elseif ($this->currentSheetTitle && is_numeric(trim($this->currentSheetTitle)) && strlen(trim($this->currentSheetTitle)) === 4) {
                $year = (int) trim($this->currentSheetTitle);
            } else {
                $year = (int) date('Y');
            }

            // AUTO-BOX LOGIC: check nomor_boks. If empty/null, compute (int) ceil(file_number / files_per_box)
            $rawBox = $row['nomor_boks']
                ?? $row['nomor_box']
                ?? $row['no_boks']
                ?? $row['no_box']
                ?? null;

            if ($rawBox !== null && trim((string) $rawBox) !== '') {
                $boxNumber = trim((string) $rawBox);
            } else {
                $perBox = $this->filesPerBox > 0 ? $this->filesPerBox : 15;
                $boxNumber = (string) (int) ceil($fileNumber / $perBox);
            }

            // Extract location columns
            $rackNumber = $row['nomor_rak_dan_baris']
                ?? $row['nomor_rak']
                ?? $row['rak']
                ?? null;

            $roomBuilding = $row['ruangan_gedung']
                ?? $row['ruangangedung']
                ?? $row['ruangan']
                ?? $row['gedung']
                ?? null;

            $rackNumber = $rackNumber !== null ? trim((string) $rackNumber) : null;
            $roomBuilding = $roomBuilding !== null ? trim((string) $roomBuilding) : null;

            // Find or create ArchiveBox with memory cache
            $boxCacheKey = "{$year}_{$boxNumber}";
            if (! isset($this->boxesCache[$boxCacheKey])) {
                $box = ArchiveBox::firstOrCreate(
                    [
                        'box_number' => $boxNumber,
                        'year' => $year,
                        'division' => $this->division,
                    ],
                    [
                        'rack_number' => $rackNumber,
                        'room_building' => $roomBuilding,
                        'rack_location' => $rackNumber,
                    ]
                );
                $this->boxesCache[$boxCacheKey] = $box;
            } else {
                $box = $this->boxesCache[$boxCacheKey];
            }

            // Update box location if currently empty and provided in row
            $boxUpdated = false;
            if ($rackNumber && empty($box->rack_number)) {
                $box->rack_number = $rackNumber;
                if (empty($box->rack_location)) {
                    $box->rack_location = $rackNumber;
                }
                $boxUpdated = true;
            }
            if ($roomBuilding && empty($box->room_building)) {
                $box->room_building = $roomBuilding;
                $boxUpdated = true;
            }
            if ($boxUpdated) {
                $box->save();
                $this->boxesCache[$boxCacheKey] = $box;
            }

            $this->importedBoxIds[$box->id] = true;

            // Extract File data
            $description = $row['uraian']
                ?? $row['uraian_informasi_berkas']
                ?? $row['uraian_berkas']
                ?? $row['keterangan']
                ?? "Berkas Arsip No. {$fileNumber}";

            $description = trim((string) $description);
            if ($description === '') {
                $description = "Berkas Arsip No. {$fileNumber}";
            }

            $processingUnit = $row['unit_pengolah'] ?? null;
            $classificationCode = $row['kode_klasifikasi'] ?? null;
            $quantity = $row['jumlah'] ?? '1 Berkas';
            $condition = $row['kondisi'] ?? 'Baik';
            $storageMedia = $row['media_simpan'] ?? 'Kertas';
            $rawActive = $row['retensi_aktif_tahun'] ?? $row['retensi_aktif'] ?? $row['retensiaktif'] ?? null;
            $rawInactive = $row['retensi_inaktif_tahun'] ?? $row['retensi_inaktif'] ?? $row['retensiinaktif'] ?? null;
            $activeRetention = ($rawActive !== null && trim((string) $rawActive) !== '') ? (int) $rawActive : 3;
            $inactiveRetention = ($rawInactive !== null && trim((string) $rawInactive) !== '') ? (int) $rawInactive : 7;
            $finalDisposition = $row['nasib_akhir'] ?? null;
            if (empty($finalDisposition) && preg_match('/(?:Output\s*(?:dan|&|,)?\s*Akun|Akun|Output)\s*[:.\s-]*35\d*/i', $description)) {
                $finalDisposition = 'Permanen';
            }
            $securityClassification = $row['kualifikasi_keamanan'] ?? 'Tertutup';
            $accessRights = $row['hak_akses'] ?? 'Unit Pengolah Terkait';

            ArchiveFile::updateOrCreate(
                [
                    'archive_box_id' => $box->id,
                    'file_number' => $fileNumber,
                ],
                [
                    'processing_unit' => $processingUnit !== null ? trim((string) $processingUnit) : null,
                    'classification_code' => $classificationCode !== null ? trim((string) $classificationCode) : null,
                    'description' => $description,
                    'title' => $description,
                    'created_year' => $year,
                    'quantity' => $quantity !== null ? trim((string) $quantity) : '1 Berkas',
                    'condition' => $condition !== null ? trim((string) $condition) : 'Baik',
                    'storage_media' => $storageMedia !== null ? trim((string) $storageMedia) : 'Kertas',
                    'active_retention' => $activeRetention !== null ? trim((string) $activeRetention) : null,
                    'inactive_retention' => $inactiveRetention !== null ? trim((string) $inactiveRetention) : null,
                    'final_disposition' => $finalDisposition !== null ? trim((string) $finalDisposition) : null,
                    'security_classification' => $securityClassification !== null ? trim((string) $securityClassification) : 'Tertutup',
                    'access_rights' => $accessRights !== null ? trim((string) $accessRights) : 'Unit Pengolah Terkait',
                ]
            );

            $this->importedFilesCount++;
        }
    }

    /**
     * Get the count of unique boxes processed.
     */
    public function getImportedBoxesCount(): int
    {
        return count($this->importedBoxIds);
    }

    /**
     * Get the count of files processed.
     */
    public function getImportedFilesCount(): int
    {
        return $this->importedFilesCount;
    }
}
