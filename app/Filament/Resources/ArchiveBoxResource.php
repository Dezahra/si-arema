<?php

namespace App\Filament\Resources;

use App\Exports\ArchiveExport;
use App\Filament\Resources\ArchiveBoxResource\Pages;
use App\Filament\Resources\ArchiveBoxResource\RelationManagers;
use App\Models\ArchiveBox;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Facades\Excel;

class ArchiveBoxResource extends Resource
{
    protected static ?string $model = ArchiveBox::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Data Boks Arsip';

    protected static ?string $modelLabel = 'Boks Arsip';

    protected static ?string $pluralModelLabel = 'Data Boks Arsip';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'box_number';

    public static function getGloballySearchableAttributes(): array
    {
        return ['box_number', 'division', 'rack_number', 'room_building', 'description'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var ArchiveBox $record */
        return [
            'Bidang' => $record->division,
            'Tahun' => (string) $record->year,
            'Lokasi Rak' => $record->rack_number ?: ($record->room_building ?: '-'),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Boks Arsip')
                    ->description('Masukkan detail informasi boks arsip BPS Kota Malang')
                    ->schema([
                        Forms\Components\TextInput::make('box_number')
                            ->label('Nomor Box')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('Contoh: 1, 2, atau KEU-01'),
                        Forms\Components\Select::make('division_id')
                            ->label('Bidang / Fungsi')
                            ->relationship('divisionRelation', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nama Bidang / Fungsi')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('code')
                                    ->label('Kode Singkatan')
                                    ->maxLength(20),
                                Forms\Components\Textarea::make('description')
                                    ->label('Keterangan'),
                            ]),
                        Forms\Components\TextInput::make('year')
                            ->label('Tahun')
                            ->required()
                            ->numeric()
                            ->default((int) date('Y'))
                            ->minValue(1900)
                            ->maxValue(2100),
                        Forms\Components\TextInput::make('rack_number')
                            ->label('Nomor Rak dan Baris')
                            ->maxLength(255)
                            ->placeholder('Contoh: Rak 1 Baris 2'),
                        Forms\Components\TextInput::make('room_building')
                            ->label('Ruangan / Gedung')
                            ->maxLength(255)
                            ->placeholder('Contoh: Ruang Arsip Lt. 2'),
                        Forms\Components\TextInput::make('rack_location')
                            ->label('Lokasi Rak (Umum)')
                            ->maxLength(255)
                            ->placeholder('Contoh: Rak A-1, Lemari 2'),
                        Forms\Components\Textarea::make('description')
                            ->label('Keterangan / Catatan')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Catatan tambahan terkait isi atau kondisi boks...'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('box_number')
                    ->label('Nomor Box')
                    ->sortable()
                    ->searchable()
                    ->alignCenter()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('division')
                    ->label('Bidang / Fungsi')
                    ->searchable()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('file_number_range')
                    ->label('Rentang Nomor Berkas')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('files_count')
                    ->counts('files')
                    ->label('Jumlah Dokumen')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('year')
                    ->label('Tahun')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('rack_number')
                    ->label('No. Rak & Baris')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('room_building')
                    ->label('Ruangan / Gedung')
                    ->badge()
                    ->color('slate')
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('rack_location')
                    ->label('Lokasi Rak')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Petugas Input')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('division_id')
                    ->label('Bidang / Fungsi')
                    ->relationship('divisionRelation', 'name')
                    ->preload(),
                Tables\Filters\SelectFilter::make('year')
                    ->label('Tahun')
                    ->options(function (): array {
                        return ArchiveBox::query()
                            ->distinct()
                            ->orderBy('year', 'desc')
                            ->pluck('year', 'year')
                            ->all();
                    }),
                Tables\Filters\SelectFilter::make('room_building')
                    ->label('Ruangan / Gedung')
                    ->options(fn (): array => ArchiveBox::query()
                        ->whereNotNull('room_building')
                        ->where('room_building', '!=', '')
                        ->distinct()
                        ->orderBy('room_building')
                        ->pluck('room_building', 'room_building')
                        ->all()),
                Tables\Filters\SelectFilter::make('rack_number')
                    ->label('Nomor Rak & Baris')
                    ->options(fn (): array => ArchiveBox::query()
                        ->whereNotNull('rack_number')
                        ->where('rack_number', '!=', '')
                        ->distinct()
                        ->orderBy('rack_number')
                        ->pluck('rack_number', 'rack_number')
                        ->all())
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('print_label')
                    ->label('Cetak Label')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (ArchiveBox $record): string => route('archive-boxes.print-label', $record->uuid))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('print_box_dpa')
                    ->label('DPA Boks')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->url(fn (ArchiveBox $record): string => route('archive-reports.print-dpa', ['box_id' => $record->id, 'status' => 'semua']))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('export_box_excel')
                    ->label('Ekspor')
                    ->icon('heroicon-o-document-arrow-up')
                    ->color('success')
                    ->action(function (ArchiveBox $record) {
                        $files = $record->files()->with('box')->orderBy('file_number', 'asc')->get();
                        $divisionTitle = $record->division ?: 'BIDANG KEUANGAN TATA USAHA';
                        $yearTitle = "TAHUN {$record->year}";
                        $fileName = "DAFTAR_ARSIP_BOKS_{$record->box_number}_{$record->year}.xlsx";

                        return Excel::download(
                            new ArchiveExport(files: $files, divisionTitle: $divisionTitle, yearTitle: $yearTitle),
                            $fileName
                        );
                    }),
                Tables\Actions\ViewAction::make()->label('Lihat'),
                Tables\Actions\EditAction::make()->label('Ubah'),
                Tables\Actions\DeleteAction::make()->label('Hapus'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('print_bulk_labels')
                        ->label('Cetak Label Terpilih')
                        ->icon('heroicon-o-printer')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->route('archive-boxes.print-bulk-labels', ['ids' => $ids]);
                        })
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\FilesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArchiveBoxes::route('/'),
            'create' => Pages\CreateArchiveBox::route('/create'),
            'view' => Pages\ViewArchiveBox::route('/{record}'),
            'edit' => Pages\EditArchiveBox::route('/{record}/edit'),
        ];
    }
}
