<?php

namespace App\Filament\Widgets;

use App\Models\ArchiveBox;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ArchiveDivisionChart extends ChartWidget
{
    protected static ?string $heading = 'Distribusi Boks per Bidang / Fungsi';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = ArchiveBox::query()
            ->select('division', DB::raw('count(*) as count'))
            ->groupBy('division')
            ->orderBy('count', 'desc')
            ->pluck('count', 'division')
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Boks',
                    'data' => array_values($data),
                    'backgroundColor' => [
                        '#3b82f6',
                        '#10b981',
                        '#f59e0b',
                        '#8b5cf6',
                        '#ec4899',
                        '#06b6d4',
                        '#64748b',
                    ],
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
