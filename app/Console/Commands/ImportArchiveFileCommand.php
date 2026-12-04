<?php

namespace App\Console\Commands;

use App\Imports\ArchiveImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportArchiveFileCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'archive:import-file {path? : Path file Excel} {--division=Umum : Nama bidang} {--per-box=15 : Berkas per boks}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import file Excel arsip BPS';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('path') ?: 'C:/Users/DEVI ZAHRA SAFRIDA/Downloads/Daftar Arsip Badan Pusat Statistik Kota Malang.xlsx';
        $division = (string) $this->option('division');
        $perBox = (int) $this->option('per-box');

        if (! file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");

            return self::FAILURE;
        }

        $this->info("Mengimpor file: {$filePath}...");
        $import = new ArchiveImport(division: $division, filesPerBox: $perBox);
        Excel::import($import, $filePath);

        $this->info("Berhasil mengimpor {$import->getImportedFilesCount()} berkas ke dalam {$import->getImportedBoxesCount()} boks arsip!");

        return self::SUCCESS;
    }
}
