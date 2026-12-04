<?php

namespace App\Filament\Resources\ArchiveLoanResource\Pages;

use App\Filament\Resources\ArchiveLoanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListArchiveLoans extends ListRecords
{
    protected static string $resource = ArchiveLoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
