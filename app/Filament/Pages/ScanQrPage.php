<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class ScanQrPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Scan QR Arsip';

    protected static ?string $title = 'Scan QR Code Boks Arsip';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'scan-qr-code';

    protected static string $view = 'filament.pages.scan-qr-code';
}
