<?php

namespace App\Filament\Resources\ArchiveFileResource\Pages;

use App\Filament\Resources\ArchiveFileResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditArchiveFile extends EditRecord
{
    protected static string $resource = ArchiveFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
