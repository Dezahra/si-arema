<?php

namespace App\Filament\Resources\ArchiveBoxResource\Pages;

use App\Exports\ArchiveExport;
use App\Filament\Resources\ArchiveBoxResource;
use App\Models\ArchiveBox;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\MaxWidth;
use Maatwebsite\Excel\Facades\Excel;

class ViewArchiveBox extends ViewRecord
{
    protected static string $resource = ArchiveBoxResource::class;

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print_label')
                ->label('Cetak Label')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn (ArchiveBox $record): string => route('archive-boxes.print-label', $record->uuid))
                ->openUrlInNewTab(),
            Actions\Action::make('print_box_dpa')
                ->label('Cetak DPA Boks')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->url(fn (ArchiveBox $record): string => route('archive-reports.print-dpa', ['box_id' => $record->id, 'status' => 'semua']))
                ->openUrlInNewTab(),
            Actions\Action::make('export_box_excel')
                ->label('Ekspor File')
                ->icon('heroicon-o-document-arrow-down')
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
            Actions\EditAction::make(),
        ];
    }
}
