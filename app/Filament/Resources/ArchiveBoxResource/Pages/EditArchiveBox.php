<?php

namespace App\Filament\Resources\ArchiveBoxResource\Pages;

use App\Filament\Resources\ArchiveBoxResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditArchiveBox extends EditRecord
{
    protected static string $resource = ArchiveBoxResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
