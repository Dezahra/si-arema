<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ResetArchiveDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'archive:reset-data {--force : Lewati konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan seluruh data dummy boks & berkas arsip agar siap diisi data asli';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Apakah Anda yakin ingin menghapus seluruh data boks dan berkas dummy? (Akun admin & 6 bidang master akan tetap aman)')) {
            $this->comment('Pembersihan data dibatalkan.');

            return self::SUCCESS;
        }

        $this->comment('Membersihkan data boks dan berkas...');

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('archive_files')->truncate();
        DB::table('archive_boxes')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Bersihkan file PDF dummy di storage jika ada
        $pdfDir = storage_path('app/public/archive-files');
        if (File::isDirectory($pdfDir)) {
            File::cleanDirectory($pdfDir);
        }

        $this->newLine();
        $this->info('===========================================================');
        $this->info('         DATA DUMMY BERHASIL DIBERSIHKAN!                  ');
        $this->info('===========================================================');
        $this->line('- Tabel boks arsip (archive_boxes): <fg=green>Kosong (ID reset ke 1)</>');
        $this->line('- Tabel berkas dokumen (archive_files): <fg=green>Kosong (ID reset ke 1)</>');
        $this->line('- Folder scan PDF (storage/archive-files): <fg=green>Kosong</>');
        $this->line('- Akun login admin & 6 Bidang BPS: <fg=cyan>Aman & Tersedia</>');
        $this->newLine();
        $this->info('Sistem sekarang sudah bersih total dan siap diinput data asli BPS!');

        return self::SUCCESS;
    }
}
