<?php

namespace App\Filament\Resources\ArchiveBoxResource\RelationManagers;

use App\Models\ArchiveFile;
use App\Services\BulkPdfArchiveService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class FilesRelationManager extends RelationManager
{
    protected static string $relationship = 'files';

    protected static ?string $title = 'Daftar Berkas Dokumen';

    protected static ?string $modelLabel = 'Berkas Dokumen';

    protected static ?string $pluralModelLabel = 'Daftar Berkas Dokumen';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Utama Berkas')
                    ->schema([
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

                Forms\Components\Section::make('Atribut Pengarsipan & Retensi')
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

                        // Retensi Aktif & Retensi Inaktif
                        Forms\Components\TextInput::make('active_retention')
                            ->label('Retensi Aktif')
                            ->placeholder('Contoh: 2 Tahun'),
                        Forms\Components\TextInput::make('inactive_retention')
                            ->label('Retensi Inaktif')
                            ->placeholder('Contoh: 5 Tahun'),

                        // Nasib Akhir diubah menjadi Select Dropdown
                        Forms\Components\Select::make('final_disposition')
                            ->label('Nasib Akhir')
                            ->options([
                                'Aktif' => 'Aktif',
                                'Musnah' => 'Musnah',
                                'Tinjau Kembali' => 'Tinjau Kembali',
                            ])
                            ->default('Aktif')
                            ->searchable()
                            ->preload()
                            ->placeholder('Pilih Nasib Akhir'),

                        Forms\Components\FileUpload::make('file_path')
                            ->label('File PDF Scan Dokumen')
                            ->disk('local')
                            ->directory('archive-files')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(51200)
                            ->helperText('Format dokumen PDF, ukuran maksimal 50 MB.')
                            ->openable()
                            ->downloadable()
                            ->nullable()
                            ->previewable(false)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->defaultSort('file_number', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('file_number')
                    ->label('No. Berkas')
                    ->sortable()
                    ->alignCenter()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('description')
                    ->label('Uraian SPM / Informasi Berkas')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('processing_unit')
                    ->label('Unit Pengolah')
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('classification_code')
                    ->label('Kode Klasifikasi')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('created_year')
                    ->label('Tahun Cipta')
                    ->sortable()
                    ->alignCenter(),

                // Kolom Retensi Aktif & Inaktif
                Tables\Columns\TextColumn::make('active_retention')
                    ->label('Ret. Aktif')
                    ->alignCenter()
                    ->placeholder('-')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('inactive_retention')
                    ->label('Ret. Inaktif')
                    ->alignCenter()
                    ->placeholder('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('retention_status')
                    ->label('Status JRA')
                    ->badge()
                    ->color(fn (ArchiveFile $record): string => $record->retention_color)
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('condition')
                    ->label('Kondisi')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Baik' => 'success',
                        'Rusak Ringan' => 'warning',
                        'Rusak Berat' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('security_classification')
                    ->label('Keamanan')
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('file_path')
                    ->label('PDF')
                    ->boolean()
                    ->trueIcon('heroicon-o-document-text')
                    ->falseIcon('heroicon-o-x-mark')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->alignCenter(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Berkas'),
                Tables\Actions\Action::make('bulk_upload_pdf')
                    ->label('Import File Scan PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->canManageArchives() ?? false)
                    ->modalHeading('Import Berkas PDF untuk Boks Ini')
                    ->modalDescription('Pilih beberapa file PDF atau file ZIP. Beri nama file sesuai nomor berkas: 1.pdf, 2.pdf, atau Berkas-3.pdf.')
                    ->modalSubmitActionLabel('Impor & Hubungkan')
                    ->form([
                        Forms\Components\FileUpload::make('pdf_files')
                            ->label('Pilih File PDF / ZIP')
                            ->multiple()
                            ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed'])
                            ->disk('local')
                            ->directory('temp-pdf-uploads')
                            ->required(),
                    ])
                    ->action(function (array $data, FilesRelationManager $livewire): void {
                        $service = new BulkPdfArchiveService;
                        $result = $service->processBoxUploads($livewire->getOwnerRecord(), $data['pdf_files']);

                        Notification::make()
                            ->title('Proses Upload Massal PDF Selesai')
                            ->body("Berhasil menghubungkan {$result['matched']} file PDF.".($result['failed'] > 0 ? " ({$result['failed']} file tidak cocok)" : ''))
                            ->color($result['matched'] > 0 ? 'success' : 'warning')
                            ->send();
                    }),
                Tables\Actions\Action::make('print_box_dpa')
                    ->label('Cetak DPA Boks Ini')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (FilesRelationManager $livewire): string => route('archive-reports.print-dpa', [
                        'box_id' => $livewire->getOwnerRecord()->id,
                        'status' => 'semua',
                    ]))
                    ->openUrlInNewTab(),
            ])
            ->actions([
                Tables\Actions\Action::make('open_pdf')
                    ->label('Buka PDF')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->visible(fn (ArchiveFile $record): bool => ! empty($record->file_path))
                    ->url(fn (ArchiveFile $record): string => route('archive-files.download-pdf', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }
}
