<?php

namespace App\Filament\Widgets;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\ArchiveLoan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ArchiveStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $totalBoxes = ArchiveBox::count();
        $totalFiles = ArchiveFile::count();
        $filesWithPdf = ArchiveFile::whereNotNull('file_path')->count();
        $inactiveCount = ArchiveFile::inactive()->count();
        $disposalCount = ArchiveFile::dueForDisposal()->count();

        $pdfPercentage = $totalFiles > 0 ? round(($filesWithPdf / $totalFiles) * 100) : 0;
        $activeLoans = ArchiveLoan::active()->count();
        $overdueLoans = ArchiveLoan::overdue()->count();

        return [
            Stat::make('Total Boks Arsip', $totalBoxes)
                ->description('Tersimpan di Record Center')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('primary'),

            Stat::make('Total Berkas Dokumen', number_format($totalFiles, 0, ',', '.'))
                ->description('SPM, SP2D & berkas terdaftar')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('success'),

            Stat::make('Arsip Inaktif', number_format($inactiveCount, 0, ',', '.'))
                ->description('Masa simpan Record Center')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Dokumen Ber-PDF', "{$filesWithPdf} ({$pdfPercentage}%)")
                ->description('Telah didigitalisasi')
                ->descriptionIcon('heroicon-m-arrow-down-tray')
                ->color('info'),

            Stat::make('Sedang Dipinjam', $activeLoans)
                ->description($overdueLoans > 0 ? "{$overdueLoans} berkas melewati batas waktu!" : 'Peminjaman arsip aktif')
                ->descriptionIcon('heroicon-m-arrow-path-rounded-square')
                ->color($overdueLoans > 0 ? 'danger' : ($activeLoans > 0 ? 'warning' : 'gray')),
        ];
    }
}
