<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveFileResource\Pages;
use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class ArchiveFileResource extends Resource
{
    protected static ?string $model = ArchiveFile::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Data Berkas';

    protected static ?string $modelLabel = 'Berkas Dokumen';

    protected static ?string $pluralModelLabel = 'Pencarian Berkas Dokumen';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'description';

    public static function getGloballySearchableAttributes(): array
    {
        return ['description', 'classification_code', 'processing_unit', 'file_number'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var ArchiveFile $record */
        return [
            'Boks' => 'Boks '.($record->box->box_number ?? '-'),
            'Kode' => $record->classification_code ?: '-',
            'Tahun' => (string) $record->created_year,
            'Status JRA' => $record->retention_status,
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Utama Berkas')
                    ->description('Detail berkas dan boks arsip penyimpanannya')
                    ->schema([
                        Forms\Components\Select::make('archive_box_id')
                            ->label('Boks Arsip')
                            ->relationship('box', 'box_number')
                            ->getOptionLabelFromRecordUsing(fn (ArchiveBox $record): string => "Boks {$record->box_number} ({$record->division}) - Thn {$record->year}")
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('file_number')
                            ->label('Nomor Berkas')
                            ->numeric()
                            ->required()
                            ->placeholder('Contoh: 1, 2, dst.'),
                        Forms\Components\TextInput::make('processing_unit')
                            ->label('Unit Pengolah')
                            ->placeholder('Contoh: Bidang Tata Usaha')
                            ->default('Bidang Tata Usaha'),
                        Forms\Components\TextInput::make('classification_code')
                            ->label('Kode Klasifikasi')
                            ->maxLength(50)
                            ->placeholder('Contoh: KU.350'),
                        Forms\Components\TextInput::make('created_year')
                            ->label('Tahun Cipta')
                            ->numeric()
                            ->default((int) date('Y')),
                        Forms\Components\Textarea::make('description')
                            ->label('Uraian SPM / Informasi Berkas')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Uraian isi berkas, SPM/SP2D, atau keterangan dokumen...'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Atribut Pengarsipan & Retensi (JRA)')
                    ->collapsed()
                    ->schema([
                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah')
                            ->default('1 Berkas'),
                        Forms\Components\Select::make('condition')
                            ->label('Kondisi')
                            ->options([
                                'Baik' => 'Baik',
                                'Rusak Ringan' => 'Rusak Ringan',
                                'Rusak Berat' => 'Rusak Berat',
                            ])
                            ->default('Baik'),
                        Forms\Components\TextInput::make('storage_media')
                            ->label('Media Simpan')
                            ->default('Kertas'),
                        Forms\Components\Select::make('security_classification')
                            ->label('Kualifikasi Keamanan')
                            ->options([
                                'Tertutup' => 'Tertutup',
                                'Biasa/Terbuka' => 'Biasa/Terbuka',
                                'Rahasia' => 'Rahasia',
                            ])
                            ->default('Tertutup'),
                        Forms\Components\TextInput::make('access_rights')
                            ->label('Hak Akses')
                            ->default('Unit Pengolah Terkait'),
                        Forms\Components\TextInput::make('active_retention')
                            ->label('Retensi Aktif (Tahun)')
                            ->numeric()
                            ->default(3)
                            ->placeholder('Contoh: 3'),
                        Forms\Components\TextInput::make('inactive_retention')
                            ->label('Retensi Inaktif (Tahun)')
                            ->numeric()
                            ->default(7)
                            ->placeholder('Contoh: 7'),
                        Forms\Components\Select::make('final_disposition')
                            ->label('Nasib Akhir (JRA)')
                            ->options([
                                'Aktif' => 'Aktif',
                                'Musnah' => 'Musnah (Usul Musnah)',
                                'Tinjau Kembali' => 'Tinjau Kembali',
                            ])
                            ->default('Aktif')
                            ->searchable()
                            ->preload(),
                        Forms\Components\FileUpload::make('file_path')
                            ->label('File PDF Scan Dokumen')
                            ->disk('local')
                            ->directory('archive-files')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(51200)
                            ->helperText('Format dokumen PDF, ukuran maksimal 50 MB.')
                            ->openable()
                            ->downloadable()
                            ->previewable(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('file_number')
                    ->label('No. Berkas')
                    ->sortable()
                    ->alignCenter()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('box.box_number')
                    ->label('Boks')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->alignCenter()
                    ->formatStateUsing(fn ($state) => "Boks {$state}")
                    ->url(fn (ArchiveFile $record) => $record->archive_box_id ? route('filament.admin.resources.archive-boxes.view', $record->archive_box_id) : null)
                    ->tooltip('Klik untuk melihat detail boks arsip'),
                Tables\Columns\TextColumn::make('description')
                    ->label('Uraian SPM / Informasi Berkas')
                    ->searchable()
                    ->wrap()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('classification_code')
                    ->label('Kode')
                    ->searchable()
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('box.division')
                    ->label('Bidang / Fungsi')
                    ->badge()
                    ->color('info')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_year')
                    ->label('Tahun')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('retention_status')
                    ->label('Status JRA')
                    ->badge()
                    ->color(fn (ArchiveFile $record): string => $record->retention_color)
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('file_path')
                    ->label('PDF')
                    ->getStateUsing(fn (ArchiveFile $record): bool => ! empty($record->file_path))
                    ->boolean()
                    ->trueIcon('heroicon-o-document-check')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->alignCenter()
                    ->tooltip(fn (ArchiveFile $record): string => ! empty($record->file_path) ? 'File PDF tersedia' : 'Belum ada PDF'),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Petugas Input')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('disposal_reference')
                    ->label('No. BA Musnah')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('disposal_date')
                    ->label('Tgl Musnah')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('retention_status')
                    ->label('Status JRA (Otomatis)')
                    ->options([
                        'permanent' => 'Arsip Permanen',
                        'inactive' => 'Arsip Inaktif',
                        'active' => 'Arsip Aktif',
                        'disposal' => 'Usul Musnah / Habis Retensi',
                        'destroyed' => 'Telah Dimusnahkan',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'permanent') {
                            $query->permanent();
                        } elseif ($data['value'] === 'active') {
                            $query->active();
                        } elseif ($data['value'] === 'inactive') {
                            $query->inactive();
                        } elseif ($data['value'] === 'disposal') {
                            $query->dueForDisposal();
                        } elseif ($data['value'] === 'destroyed') {
                            $query->destroyed();
                        }
                    }),
                Tables\Filters\SelectFilter::make('archive_box_id')
                    ->label('Boks Arsip')
                    ->relationship('box', 'box_number')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('division')
                    ->label('Bidang / Fungsi')
                    ->relationship('box', 'division'),
                Tables\Filters\SelectFilter::make('created_year')
                    ->label('Tahun Cipta')
                    ->options(fn (): array => ArchiveFile::query()->distinct()->whereNotNull('created_year')->orderBy('created_year', 'desc')->pluck('created_year', 'created_year')->all()),
                Tables\Filters\TernaryFilter::make('has_file_path')
                    ->label('Ketersediaan PDF')
                    ->placeholder('Semua Berkas')
                    ->trueLabel('Hanya yang memiliki PDF')
                    ->falseLabel('Belum ada PDF')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('file_path'),
                        false: fn ($query) => $query->whereNull('file_path'),
                    ),
            ])
            ->actions([
                Tables\Actions\Action::make('download_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (ArchiveFile $record): bool => ! empty($record->file_path))
                    ->url(fn (ArchiveFile $record): string => route('archive-files.download-pdf', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('execute_disposal')
                    ->label('Musnahkan')
                    ->icon('heroicon-o-fire')
                    ->color('danger')
                    ->visible(fn (ArchiveFile $record): bool => (auth()->user()?->canManageArchives() ?? false) && $record->final_disposition !== 'Dimusnahkan' && in_array($record->retention_status, ['Usul Musnah', 'Musnah']))
                    ->modalHeading('Eksekusi Pemusnahan Berkas Fisik')
                    ->modalDescription('Proses ini mencatat nomor Berita Acara dan menandai berkas telah dimusnahkan secara resmi sesuai regulasi ANRI/BPS.')
                    ->modalSubmitActionLabel('Eksekusi Pemusnahan')
                    ->form([
                        Forms\Components\TextInput::make('disposal_reference')
                            ->label('Nomor Berita Acara Pemusnahan')
                            ->required()
                            ->placeholder('Contoh: BA.01/3573/2026'),
                        Forms\Components\DatePicker::make('disposal_date')
                            ->label('Tanggal Pemusnahan')
                            ->default(now())
                            ->required(),
                        Forms\Components\TextInput::make('disposal_witnesses')
                            ->label('Petugas / Saksi Pemusnahan')
                            ->required()
                            ->placeholder('Contoh: Kasubbag Umum, Petugas Kearsipan'),
                        Forms\Components\Textarea::make('disposal_notes')
                            ->label('Metode / Catatan Pemusnahan')
                            ->default('Pemusnahan fisik berkas dengan cara pencacahan / pembakaran total.'),
                        Forms\Components\Checkbox::make('delete_pdf')
                            ->label('Hapus file scan PDF dari server (menghemat ruang disk)')
                            ->default(false),
                    ])
                    ->action(function (ArchiveFile $record, array $data): void {
                        if (! empty($data['delete_pdf']) && ! empty($record->file_path)) {
                            static::deleteStoredPdf($record->file_path);
                            $record->file_path = null;
                        }

                        $record->final_disposition = 'Dimusnahkan';
                        $record->disposal_reference = $data['disposal_reference'];
                        $record->disposal_date = $data['disposal_date'];
                        $record->disposal_witnesses = $data['disposal_witnesses'];
                        $record->disposal_notes = $data['disposal_notes'];
                        $record->save();

                        Notification::make()
                            ->title('Pemusnahan Berkas Berhasil Dicatat')
                            ->body("Berkas No. {$record->file_number} resmi berstatus Dimusnahkan.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\ViewAction::make()->label('Lihat'),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('execute_bulk_disposal')
                        ->label('Eksekusi Pemusnahan Terpilih')
                        ->icon('heroicon-o-fire')
                        ->color('danger')
                        ->visible(fn (): bool => auth()->user()?->canManageArchives() ?? false)
                        ->modalHeading('Eksekusi Pemusnahan Berkas Massal')
                        ->modalDescription('Seluruh berkas terpilih akan ditandai telah dimusnahkan secara resmi dengan nomor Berita Acara yang sama.')
                        ->modalSubmitActionLabel('Eksekusi Pemusnahan')
                        ->form([
                            Forms\Components\TextInput::make('disposal_reference')
                                ->label('Nomor Berita Acara Pemusnahan')
                                ->required()
                                ->placeholder('Contoh: BA.01/3573/2026'),
                            Forms\Components\DatePicker::make('disposal_date')
                                ->label('Tanggal Pemusnahan')
                                ->default(now())
                                ->required(),
                            Forms\Components\TextInput::make('disposal_witnesses')
                                ->label('Petugas / Saksi Pemusnahan')
                                ->required()
                                ->placeholder('Contoh: Kasubbag Umum, Petugas Kearsipan'),
                            Forms\Components\Textarea::make('disposal_notes')
                                ->label('Metode / Catatan Pemusnahan')
                                ->default('Pemusnahan fisik berkas dengan cara pencacahan / pembakaran total.'),
                            Forms\Components\Checkbox::make('delete_pdf')
                                ->label('Hapus file scan PDF dari server (menghemat ruang disk)')
                                ->default(false),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $count = 0;
                            foreach ($records as $record) {
                                if (! empty($data['delete_pdf']) && ! empty($record->file_path)) {
                                    static::deleteStoredPdf($record->file_path);
                                    $record->file_path = null;
                                }

                                $record->final_disposition = 'Dimusnahkan';
                                $record->disposal_reference = $data['disposal_reference'];
                                $record->disposal_date = $data['disposal_date'];
                                $record->disposal_witnesses = $data['disposal_witnesses'];
                                $record->disposal_notes = $data['disposal_notes'];
                                $record->save();
                                $count++;
                            }

                            Notification::make()
                                ->title('Pemusnahan Massal Selesai')
                                ->body("Sebanyak {$count} berkas telah resmi ditandai Dimusnahkan.")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('print_selected_dpa')
                        ->label('Cetak DPA Berkas Terpilih')
                        ->icon('heroicon-o-printer')
                        ->color('success')
                        ->action(function (Collection $records, Component $livewire) {
                            $ids = $records->pluck('id')->implode(',');
                            $url = route('archive-reports.print-dpa', ['status' => 'semua', 'ids' => $ids]);
                            $livewire->js("window.open('{$url}', '_blank')");
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }

    /**
     * Delete a stored PDF file from private or legacy public storage disks.
     */
    protected static function deleteStoredPdf(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArchiveFiles::route('/'),
            'create' => Pages\CreateArchiveFile::route('/create'),
            'view' => Pages\ViewArchiveFile::route('/{record}'),
            'edit' => Pages\EditArchiveFile::route('/{record}/edit'),
        ];
    }
}
