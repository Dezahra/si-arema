<?php

namespace App\Filament\Widgets;

use App\Models\ArchiveFile;
use Filament\Widgets\ChartWidget;

class ArchiveDispositionChart extends ChartWidget
{
    protected static ?string $heading = 'Komposisi Status Retensi Arsip (JRA)';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $aktif = ArchiveFile::active()->count();
        $inaktif = ArchiveFile::inactive()->count();
        $musnah = ArchiveFile::dueForDisposal()->count();
        $permanen = ArchiveFile::permanent()->count();

        $chartData = array_filter([
            'Arsip Inaktif' => $inaktif,
            'Arsip Permanen' => $permanen,
            'Arsip Aktif' => $aktif,
            'Usul Musnah' => $musnah,
        ]);

        $colorMap = [
            'Arsip Inaktif' => '#f59e0b',
            'Arsip Permanen' => '#3b82f6',
            'Arsip Aktif' => '#10b981',
            'Usul Musnah' => '#ef4444',
        ];

        $colors = array_map(fn ($label) => $colorMap[$label] ?? '#64748b', array_keys($chartData));

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Berkas',
                    'data' => array_values($chartData),
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => array_keys($chartData),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
