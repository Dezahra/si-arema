<?php

namespace App\Filament\Resources\ArchiveFileResource\Pages;

use App\Filament\Resources\ArchiveFileResource;
use App\Models\ArchiveFile;
use App\Models\Division;
use App\Services\BulkPdfArchiveService;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ListArchiveFiles extends ListRecords
{
    protected static string $resource = ArchiveFileResource::class;

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('bulk_upload_pdf')
                ->label('Import File Scan PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->canManageArchives() ?? false)
                ->modalHeading('Import File Scan PDF')
                ->modalDescription('Pilih beberapa file PDF atau file ZIP. Gunakan format nama file: BOKS-1_BERKAS-1.pdf atau 1_1.pdf.')
                ->modalSubmitActionLabel('Mulai Impor & Hubungkan')
                ->form([
                    FileUpload::make('pdf_files')
                        ->label('Pilih File PDF / ZIP')
                        ->multiple()
                        ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed'])
                        ->disk('local')
                        ->directory('temp-pdf-uploads')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $service = new BulkPdfArchiveService;
                    $result = $service->processGlobalUploads($data['pdf_files']);

                    Notification::make()
                        ->title('Import File Scan Selesai')
                        ->body("Berhasil menghubungkan {$result['matched']} file PDF.".($result['failed'] > 0 ? " ({$result['failed']} file tidak cocok)" : ''))
                        ->color($result['matched'] > 0 ? 'success' : 'warning')
                        ->send();
                }),
            Actions\Action::make('print_official_report')
                ->label('Cetak Dokumen Resmi')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->modalHeading('Cetak DPA & Berita Acara Kearsipan')
                ->modalDescription('Cetak dokumen resmi kearsipan standar ANRI dan BPS (Daftar Pertelaan Arsip & Berita Acara).')
                ->modalSubmitActionLabel('Buka & Cetak Dokumen')
                ->form([
                    Select::make('doc_type')
                        ->label('Jenis Dokumen')
                        ->options([
                            'dpa_inaktif' => 'Daftar Pertelaan Arsip Inaktif',
                            'dpa_permanen' => 'Daftar Pertelaan Arsip Permanen',
                            'dpa_musnah' => 'Daftar Pertelaan Arsip Usul Musnah',
                            'dpa_aktif' => 'Daftar Pertelaan Arsip Aktif',
                            'dpa_semua' => 'Daftar Pertelaan Seluruh Arsip (DPA Induk)',
                            'berita_acara' => 'Berita Acara Pemusnahan Arsip',
                        ])
                        ->default('dpa_inaktif')
                        ->required(),
                    Select::make('year')
                        ->label('Tahun Arsip')
                        ->placeholder('Semua Tahun')
                        ->options(fn () => ArchiveFile::query()->distinct()->whereNotNull('created_year')->orderBy('created_year', 'desc')->pluck('created_year', 'created_year')->toArray()),
                    Select::make('division')
                        ->label('Bidang / Unit Kerja')
                        ->placeholder('Semua Bidang')
                        ->options(fn () => Division::pluck('name', 'name')->toArray()),
                ])
                ->action(function (array $data, Component $livewire): void {
                    $params = array_filter([
                        'year' => $data['year'] ?? null,
                        'division' => $data['division'] ?? null,
                    ]);

                    if ($data['doc_type'] === 'berita_acara') {
                        $url = route('archive-reports.print-berita-acara', $params);
                    } else {
                        $status = match ($data['doc_type']) {
                            'dpa_musnah' => 'musnah',
                            'dpa_aktif' => 'aktif',
                            'dpa_semua' => 'semua',
                            'dpa_permanen' => 'permanen',
                            default => 'inaktif',
                        };
                        $url = route('archive-reports.print-dpa', array_merge($params, ['status' => $status]));
                    }

                    $livewire->js("window.open('{$url}', '_blank')");
                }),
            Actions\CreateAction::make()->label('Tambah Berkas'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua Berkas')
                ->badge(ArchiveFile::count()),
            'permanent' => Tab::make('Arsip Permanen')
                ->modifyQueryUsing(fn (Builder $query) => $query->permanent())
                ->badge(ArchiveFile::permanent()->count())
                ->badgeColor('info'),
            'inactive' => Tab::make('Arsip Inaktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->inactive())
                ->badge(ArchiveFile::inactive()->count())
                ->badgeColor('warning'),
            'active' => Tab::make('Arsip Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->active())
                ->badge(ArchiveFile::active()->count())
                ->badgeColor('success'),
            'disposal' => Tab::make('Usul Musnah / Habis Retensi')
                ->modifyQueryUsing(fn (Builder $query) => $query->dueForDisposal())
                ->badge(ArchiveFile::dueForDisposal()->count())
                ->badgeColor('danger'),
            'destroyed' => Tab::make('Telah Dimusnahkan')
                ->modifyQueryUsing(fn (Builder $query) => $query->destroyed())
                ->badge(ArchiveFile::destroyed()->count())
                ->badgeColor('gray'),
        ];
    }
}
