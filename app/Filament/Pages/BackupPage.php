<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cloud-arrow-down';

    protected static ?string $navigationGroup = 'Pengaturan Sistem';

    protected static ?string $navigationLabel = 'Pencadangan (Backup)';

    protected static ?string $title = 'Pencadangan Database & Dokumen PDF';

    protected static ?int $navigationSort = 12;

    protected static string $view = 'filament.pages.backup-page';

    /**
     * Restrict backup page access to Administrator users only.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdministrator() ?? false;
    }

    /**
     * Jalankan proses backup sistem.
     */
    public function createBackup(): void
    {
        abort_unless(auth()->user()?->isAdministrator(), 403);

        @set_time_limit(300);

        try {
            $exitCode = Artisan::call('archive:backup');

            if ($exitCode === 0) {
                Notification::make()
                    ->title('Pencadangan Berhasil')
                    ->body('Database MySQL dan file scan PDF telah berhasil dicadangkan ke dalam arsip ZIP.')
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Gagal Melakukan Backup')
                    ->body('Terjadi kendala saat proses backup: '.Artisan::output())
                    ->danger()
                    ->send();
            }
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Pencadangan Gagal')
                ->body('Error: '.$e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Unduh file backup ZIP.
     */
    public function downloadBackup(string $filename): ?BinaryFileResponse
    {
        abort_unless(auth()->user()?->isAdministrator(), 403);

        $filePath = storage_path('app/backups/'.basename($filename));

        if (! File::exists($filePath)) {
            Notification::make()
                ->title('File Tidak Ditemukan')
                ->body('Berkas backup tersebut tidak ditemukan di server.')
                ->danger()
                ->send();

            return null;
        }

        return response()->download($filePath);
    }

    /**
     * Hapus file backup ZIP.
     */
    public function deleteBackup(string $filename): void
    {
        abort_unless(auth()->user()?->isAdministrator(), 403);

        $filePath = storage_path('app/backups/'.basename($filename));

        if (File::exists($filePath)) {
            File::delete($filePath);

            Notification::make()
                ->title('File Backup Dihapus')
                ->body("Berkas {$filename} berhasil dihapus dari server.")
                ->info()
                ->send();
        }
    }

    /**
     * Dapatkan daftar file backup yang tersedia.
     *
     * @return array<int, array{name: string, size: string, date: string, raw_date: int}>
     */
    public function getBackupsProperty(): array
    {
        $backupDir = storage_path('app/backups');

        if (! File::exists($backupDir)) {
            return [];
        }

        $files = File::files($backupDir);
        $backups = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'zip') {
                $sizeBytes = $file->getSize();
                $sizeMb = round($sizeBytes / (1024 * 1024), 2);
                $sizeFormatted = $sizeMb > 0 ? "{$sizeMb} MB" : round($sizeBytes / 1024, 1).' KB';

                $backups[] = [
                    'name' => $file->getFilename(),
                    'size' => $sizeFormatted,
                    'date' => date('d M Y, H:i', $file->getMTime()),
                    'raw_date' => $file->getMTime(),
                ];
            }
        }

        usort($backups, fn ($a, $b) => $b['raw_date'] <=> $a['raw_date']);

        return $backups;
    }
}
