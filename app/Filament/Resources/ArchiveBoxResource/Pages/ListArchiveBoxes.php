<?php

namespace App\Filament\Resources\ArchiveBoxResource\Pages;

use App\Exports\ArchiveExport;
use App\Filament\Resources\ArchiveBoxResource;
use App\Imports\ArchiveImport;
use App\Models\ArchiveFile;
use App\Models\Division;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListArchiveBoxes extends ListRecords
{
    protected static string $resource = ArchiveBoxResource::class;

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_excel')
                ->label('Ekspor Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->action(function (ListArchiveBoxes $livewire) {
                    // Ambil query tabel yang sedang terfilter oleh Admin
                    $boxQuery = $livewire->getFilteredTableQuery();
                    $boxIds = $boxQuery->pluck('archive_boxes.id')->all();

                    // Ambil seluruh berkas yang berada di dalam boks-boks tersebut
                    $files = ArchiveFile::whereIn('archive_box_id', $boxIds)
                        ->with('box')
                        ->orderBy('created_year', 'asc')
                        ->orderBy('file_number', 'asc')
                        ->get();

                    // Deteksi nilai filter aktif
                    $filters = $livewire->tableFilters ?? [];
                    $divisionId = $filters['division_id']['value'] ?? null;
                    $divisionName = $divisionId ? Division::find($divisionId)?->name : ($filters['division']['value'] ?? null);
                    $yearFilter = $filters['year']['value'] ?? null;

                    $divisionTitle = $divisionName ?: 'BIDANG KEUANGAN TATA USAHA';
                    $yearTitle = $yearFilter ? "TAHUN {$yearFilter}" : null;

                    $sanitizedDivision = $divisionName ? preg_replace('/[^A-Za-z0-9_-]/', '_', $divisionName) : 'SEMUA';
                    $sanitizedYear = $yearFilter ?: 'ALL';
                    $fileName = "DAFTAR_ARSIP_BPS_MALANG_{$sanitizedDivision}_{$sanitizedYear}.xlsx";

                    return Excel::download(
                        new ArchiveExport(files: $files, divisionTitle: $divisionTitle, yearTitle: $yearTitle),
                        $fileName
                    );
                }),
            Actions\Action::make('import_excel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->canManageArchives() ?? false)
                ->modalHeading('Import Data Arsip dari File Excel')
                ->modalDescription('Unggah file DAFTAR ARSIP.xlsx untuk membuat dan menyinkronkan data boks serta berkas secara otomatis.')
                ->modalSubmitActionLabel('Mulai Import')
                ->form([
                    Forms\Components\Select::make('division')
                        ->label('Bidang / Bagian')
                        ->options(function () {
                            $divisions = Division::pluck('name', 'name')->toArray();
                            if (empty($divisions)) {
                                return ['Umum' => 'Umum'];
                            }

                            return $divisions;
                        })
                        ->default('Umum')
                        ->required()
                        ->searchable(),
                    Forms\Components\TextInput::make('files_per_box')
                        ->label('Kapasitas Berkas per Boks (Jika Nomor Boks di Excel Kosong)')
                        ->numeric()
                        ->default(15)
                        ->required(),
                    Forms\Components\FileUpload::make('excel_file')
                        ->label('Pilih File Excel (DAFTAR ARSIP.xlsx)')
                        ->disk('local')
                        ->directory('temp-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'application/wps-office.xlsx',
                            'application/excel',
                            'application/octet-stream',
                        ])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    @set_time_limit(300);
                    try {
                        $filePath = Storage::disk('local')->path($data['excel_file']);
                        $import = new ArchiveImport(
                            division: $data['division'],
                            filesPerBox: (int) $data['files_per_box']
                        );

                        Excel::import($import, $filePath);

                        // Clean up temporary uploaded excel file
                        if (Storage::disk('local')->exists($data['excel_file'])) {
                            Storage::disk('local')->delete($data['excel_file']);
                        }

                        Notification::make()
                            ->title('Import Excel Berhasil')
                            ->body("Berhasil mengimpor {$import->getImportedFilesCount()} berkas ke dalam {$import->getImportedBoxesCount()} boks arsip.")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Membaca File Excel')
                            ->body('Terjadi kendala saat memproses file: '.$e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            Actions\CreateAction::make()->label('Tambah Boks'),
        ];
    }
}
