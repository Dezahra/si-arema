<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupArchiveCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'archive:backup {--output= : Direktori tujuan penyimpanan backup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cadangkan database MySQL dan seluruh berkas file scan PDF boks arsip BPS';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memulai pencadangan data Sistem Pengarsipan BPS Kota Malang...');

        $timestamp = date('Ymd_His');
        $backupDir = storage_path('app/backups');

        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $tempSqlFile = $backupDir.DIRECTORY_SEPARATOR."db_arsip_bps_{$timestamp}.sql";
        $zipFilename = "BACKUP_ARSIP_BPS_{$timestamp}.zip";
        $zipFilePath = $backupDir.DIRECTORY_SEPARATOR.$zipFilename;

        // 1. Export MySQL Database to SQL
        $this->comment('1. Mengekspor database MySQL...');
        try {
            $this->exportDatabase($tempSqlFile);
            $this->info('   Database berhasil diekspor: '.basename($tempSqlFile));
        } catch (\Throwable $e) {
            $this->error("   Gagal mengekspor database: {$e->getMessage()}");

            return self::FAILURE;
        }

        // 2. Package Database & PDF Scans into portable ZIP
        $this->comment('2. Mengompresi database dan seluruh file PDF hasil scan...');
        $pdfFolders = [
            storage_path('app/private/archive-files'),
            storage_path('app/public/archive-files'),
        ];
        $pdfCount = 0;

        $zip = new ZipArchive;
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            // Add SQL Dump
            $zip->addFile($tempSqlFile, "database_backup_{$timestamp}.sql");

            // Add all PDF files from private (local) and legacy public folders
            foreach ($pdfFolders as $pdfFolder) {
                if (File::isDirectory($pdfFolder)) {
                    $files = File::allFiles($pdfFolder);
                    foreach ($files as $file) {
                        $relativeSubPath = ltrim(str_replace('\\', '/', $file->getRelativePathname()), '/');
                        $relativeName = 'archive-files/'.$relativeSubPath;
                        $zip->addFile($file->getRealPath(), $relativeName);
                        $pdfCount++;
                    }
                }
            }

            $zip->close();

            // Clean up raw temp SQL file after zipped
            if (File::exists($tempSqlFile)) {
                File::delete($tempSqlFile);
            }

            $zipSizeMb = round(filesize($zipFilePath) / (1024 * 1024), 2);

            $this->newLine();
            $this->info('===========================================================');
            $this->info('       PENCADANGAN DATA ARSIP BPS BERHASIL!               ');
            $this->info('===========================================================');
            $this->line("File Backup : <fg=cyan>{$zipFilename}</>");
            $this->line("Lokasi File : <fg=yellow>{$zipFilePath}</>");
            $this->line("Ukuran File : {$zipSizeMb} MB");
            $this->line("File PDF    : {$pdfCount} berkas PDF tercadangkan");
            $this->newLine();
            $this->comment('Tips Keamanan:');
            $this->line('Salin file zip di atas ke Flashdisk atau Google Drive secara berkala.');

            // If custom output folder specified, copy it there
            $customOutput = $this->option('output');
            if ($customOutput && File::isDirectory($customOutput)) {
                $target = rtrim($customOutput, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$zipFilename;
                File::copy($zipFilePath, $target);
                $this->info("File juga telah disalin ke: {$target}");
            }

            return self::SUCCESS;
        }

        $this->error('Gagal membuat arsip ZIP.');

        return self::FAILURE;
    }

    /**
     * Generate complete SQL dump using active PDO connection.
     */
    protected function exportDatabase(string $sqlFilePath): void
    {
        $handle = fopen($sqlFilePath, 'w');
        if (! $handle) {
            throw new \RuntimeException("Tidak dapat membuka file tujuan: {$sqlFilePath}");
        }

        fwrite($handle, "-- ============================================================\n");
        fwrite($handle, "-- PENCADANGAN DATABASE SISTEM PENGARSIPAN BPS KOTA MALANG\n");
        fwrite($handle, '-- Tanggal: '.date('Y-m-d H:i:s')."\n");
        fwrite($handle, "-- ============================================================\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = DB::connection()->select('SHOW TABLES');
        $dbName = DB::connection()->getDatabaseName();
        $tableKey = "Tables_in_{$dbName}";
        $pdo = DB::connection()->getPdo();
        $transientDataTables = ['cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions'];

        foreach ($tables as $tableObj) {
            $table = $tableObj->$tableKey ?? current((array) $tableObj);

            // Always export schema so restoring onto a fresh database works cleanly
            $createTableStmt = DB::connection()->select("SHOW CREATE TABLE `{$table}`");
            if (! empty($createTableStmt)) {
                $createSql = $createTableStmt[0]->{'Create Table'} ?? '';
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createSql.";\n\n");
            }

            // Skip dumping transient runtime rows (sessions, cache, queue jobs)
            if (in_array($table, $transientDataTables, true)) {
                continue;
            }

            // Stream data rows and escape values via PDO::quote
            $hasRows = false;
            foreach (DB::table($table)->cursor() as $row) {
                $rowArray = (array) $row;
                $columns = array_map(fn ($col) => "`{$col}`", array_keys($rowArray));
                $values = array_map(function ($val) use ($pdo) {
                    if ($val === null) {
                        return 'NULL';
                    }

                    return $pdo->quote((string) $val);
                }, array_values($rowArray));

                $insertSql = "INSERT INTO `{$table}` (".implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n";
                fwrite($handle, $insertSql);
                $hasRows = true;
            }

            if ($hasRows) {
                fwrite($handle, "\n");
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }
}
