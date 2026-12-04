<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArchiveLoanResource\Pages;
use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\ArchiveLoan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArchiveLoanResource extends Resource
{
    protected static ?string $model = ArchiveLoan::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Peminjaman Berkas';

    protected static ?string $modelLabel = 'Peminjaman Arsip';

    protected static ?string $pluralModelLabel = 'Daftar Peminjaman Arsip';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $activeLoans = ArchiveLoan::active()->count();

        return $activeLoans > 0 ? (string) $activeLoans : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdueLoans = ArchiveLoan::overdue()->count();

        return $overdueLoans > 0 ? 'danger' : 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Peminjam')
                    ->description('Masukkan data pegawai atau pihak yang meminjam arsip fisik')
                    ->schema([
                        Forms\Components\TextInput::make('borrower_name')
                            ->label('Nama Lengkap Peminjam')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Budi Santoso / Tim Pemeriksa BPK'),
                        Forms\Components\TextInput::make('borrower_division')
                            ->label('Asal Unit Kerja / Instansi')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Subbagian Umum / BPK Perwakilan'),
                        Forms\Components\TextInput::make('borrower_phone')
                            ->label('Nomor WhatsApp / Kontak')
                            ->tel()
                            ->maxLength(50)
                            ->placeholder('081234567890'),
                        Forms\Components\Textarea::make('purpose')
                            ->label('Keperluan / Tujuan Peminjaman')
                            ->required()
                            ->rows(2)
                            ->placeholder('Contoh: Pemeriksaan SPJ / verifikasi bukti belanja kegiatan audit...'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Arsip yang Dipinjam')
                    ->description('Tentukan berkas spesifik atau seluruh boks yang dipinjam')
                    ->schema([
                        Forms\Components\Select::make('archive_file_id')
                            ->label('Pilih Berkas Dokumen')
                            ->relationship('file', 'description')
                            ->getOptionLabelFromRecordUsing(fn (ArchiveFile $record) => "Berkas No. {$record->file_number} - {$record->description} (Boks ".($record->box?->box_number ?? '-').')')
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih jika peminjaman berupa 1 berkas tertentu.'),
                        Forms\Components\Select::make('archive_box_id')
                            ->label('Pilih Boks Arsip (Jika Meminjam 1 Boks Utuh)')
                            ->relationship('box', 'box_number')
                            ->getOptionLabelFromRecordUsing(fn (ArchiveBox $record) => "Boks {$record->box_number} ({$record->division} - {$record->year})")
                            ->searchable()
                            ->preload()
                            ->helperText('Pilih jika peminjaman berupa 1 boks keseluruhan.'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Waktu & Status Peminjaman')
                    ->schema([
                        Forms\Components\DatePicker::make('loan_date')
                            ->label('Tanggal Pinjam')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Batas Waktu Pengembalian')
                            ->default(now()->addDays(7))
                            ->required(),
                        Forms\Components\DatePicker::make('return_date')
                            ->label('Tanggal Dikembalikan (Aktual)')
                            ->helperText('Isi saat berkas fisik telah diterima kembali di Record Center.'),
                        Forms\Components\Select::make('status')
                            ->label('Status Peminjaman')
                            ->options([
                                'Dipinjam' => 'Sedang Dipinjam',
                                'Kembali' => 'Sudah Kembali',
                            ])
                            ->default('Dipinjam')
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan Kondisi Berkas')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('Catatan kondisi fisik saat dipinjam / dikembalikan...'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('loan_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('borrower_name')
                    ->label('Peminjam')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ArchiveLoan $record): string => $record->borrower_division),
                Tables\Columns\TextColumn::make('target_item')
                    ->label('Arsip yang Dipinjam')
                    ->wrap()
                    ->searchable(['borrower_name', 'borrower_division']),
                Tables\Columns\TextColumn::make('loan_date')
                    ->label('Tgl Pinjam')
                    ->date('d M Y')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Tenggat Kembali')
                    ->date('d M Y')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status_label')
                    ->label('Status')
                    ->badge()
                    ->color(fn (ArchiveLoan $record): string => $record->status_color)
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('return_date')
                    ->label('Tgl Dikembalikan')
                    ->date('d M Y')
                    ->alignCenter()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('purpose')
                    ->label('Keperluan')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('officer.name')
                    ->label('Petugas Pencatat')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Peminjaman')
                    ->options([
                        'active' => 'Sedang Dipinjam',
                        'overdue' => 'Terlambat (Lewat Batas)',
                        'returned' => 'Sudah Kembali',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'active') {
                            $query->active();
                        } elseif ($data['value'] === 'overdue') {
                            $query->overdue();
                        } elseif ($data['value'] === 'returned') {
                            $query->returned();
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_returned')
                    ->label('Kembalikan')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (ArchiveLoan $record): bool => ($record->status !== 'Kembali' && empty($record->return_date)) && (auth()->user()?->canManageArchives() ?? false))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pengembalian Arsip')
                    ->modalDescription('Apakah fisik berkas/boks arsip ini sudah benar-benar diterima kembali di Record Center?')
                    ->modalSubmitActionLabel('Ya, Sudah Kembali')
                    ->action(function (ArchiveLoan $record): void {
                        $record->update([
                            'status' => 'Kembali',
                            'return_date' => now()->toDateString(),
                        ]);

                        Notification::make()
                            ->title('Arsip Berhasil Dikembalikan')
                            ->body('Status peminjaman telah diperbarui menjadi Sudah Kembali.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArchiveLoans::route('/'),
            'create' => Pages\CreateArchiveLoan::route('/create'),
            'edit' => Pages\EditArchiveLoan::route('/{record}/edit'),
        ];
    }
}
