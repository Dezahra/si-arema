<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DivisionResource\Pages;
use App\Models\Division;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DivisionResource extends Resource
{
    protected static ?string $model = Division::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Bidang & Unit Pengolah';

    protected static ?string $modelLabel = 'Bidang / Unit Kerja';

    protected static ?string $pluralModelLabel = 'Master Bidang & Unit Pengolah';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detail Bidang / Unit Kerja BPS')
                    ->description('Kelola struktur bidang, tim fungsi, dan unit pengolah arsip BPS Kota Malang')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Bidang / Fungsi')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Bagian Umum / Tim Statistik Sosial'),
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Singkatan')
                            ->maxLength(50)
                            ->placeholder('Contoh: UMUM, SOSIAL, NERWILIS'),
                        Forms\Components\TextInput::make('leader_title')
                            ->label('Jabatan Pimpinan / Penanggung Jawab')
                            ->maxLength(255)
                            ->placeholder('Contoh: Kepala Bagian Umum, Ketua Tim'),
                        Forms\Components\Textarea::make('description')
                            ->label('Keterangan / Uraian Tugas')
                            ->rows(3)
                            ->columnSpanFull()
                            ->placeholder('Keterangan tugas pokok atau arsip yang dihasilkan...'),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Bidang / Fungsi')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('leader_title')
                    ->label('Penanggung Jawab')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('boxes_count')
                    ->counts('boxes')
                    ->label('Jumlah Boks')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(50)
                    ->placeholder('-'),
            ])
            ->filters([
                //
            ])
            ->actions([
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
            'index' => Pages\ListDivisions::route('/'),
            'create' => Pages\CreateDivision::route('/create'),
            'edit' => Pages\EditDivision::route('/{record}/edit'),
        ];
    }
}
