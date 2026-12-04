<?php

namespace App\Filament\Resources\ArchiveFileResource\Pages;

use App\Filament\Resources\ArchiveFileResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewArchiveFile extends ViewRecord
{
    protected static string $resource = ArchiveFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
