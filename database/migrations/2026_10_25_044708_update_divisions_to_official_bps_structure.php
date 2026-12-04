<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Temporarily disable foreign keys for safe remap
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // 2. Clear out old divisions
        DB::table('divisions')->truncate();

        // 3. Insert the exact 6 official BPS divisions requested by user:
        $officialDivisions = [
            ['id' => 1, 'name' => 'Umum', 'code' => 'UMUM', 'description' => 'Subbagian Umum, Keuangan, Tata Usaha, dan Rumah Tangga BPS'],
            ['id' => 2, 'name' => 'Statistik Sosial', 'code' => 'SOS', 'description' => 'Fungsi Statistik Sosial, Kependudukan, dan Kesejahteraan Rakyat'],
            ['id' => 3, 'name' => 'Statistik Distribusi dan Jasa', 'code' => 'DIST', 'description' => 'Fungsi Statistik Distribusi, Perdagangan, Transportasi, Pariwisata, dan Harga Konsumen'],
            ['id' => 4, 'name' => 'Statistik Produksi', 'code' => 'PROD', 'description' => 'Fungsi Statistik Produksi, Pertanian, Industri, dan Konstruksi'],
            ['id' => 5, 'name' => 'Nerwilis', 'code' => 'NER', 'description' => 'Fungsi Neraca Wilayah dan Analisis Statistik Lintas Sektor'],
            ['id' => 6, 'name' => 'IPDS', 'code' => 'IPDS', 'description' => 'Fungsi Integrasi Pengolahan dan Diseminasi Statistik, TI, dan Pelayanan Publikasi'],
        ];

        foreach ($officialDivisions as $div) {
            DB::table('divisions')->insert(array_merge($div, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // 4. Remap all existing boxes to the official 6 divisions
        // Umum (1)
        DB::table('archive_boxes')
            ->whereIn('division', ['BIDANG KEUANGAN', 'SUBBAGIAN UMUM', 'Umum', 'UMUM', 'KEUANGAN'])
            ->update(['division' => 'Umum', 'division_id' => 1]);

        // Statistik Sosial (2)
        DB::table('archive_boxes')
            ->whereIn('division', ['STATISTIK SOSIAL', 'Statistik Sosial', 'SOSIAL'])
            ->update(['division' => 'Statistik Sosial', 'division_id' => 2]);

        // Statistik Distribusi dan Jasa (3)
        DB::table('archive_boxes')
            ->whereIn('division', ['STATISTIK DISTRIBUSI', 'Statistik Distribusi', 'DISTRIBUSI', 'Statistik Distribusi dan Jasa'])
            ->update(['division' => 'Statistik Distribusi dan Jasa', 'division_id' => 3]);

        // Statistik Produksi (4)
        DB::table('archive_boxes')
            ->whereIn('division', ['STATISTIK PRODUKSI', 'Statistik Produksi', 'PRODUKSI'])
            ->update(['division' => 'Statistik Produksi', 'division_id' => 4]);

        // Nerwilis (5)
        DB::table('archive_boxes')
            ->whereIn('division', ['NERWILIS', 'Nerwilis'])
            ->update(['division' => 'Nerwilis', 'division_id' => 5]);

        // IPDS (6)
        DB::table('archive_boxes')
            ->whereIn('division', ['IPDS', 'Ipds'])
            ->update(['division' => 'IPDS', 'division_id' => 6]);

        // Fallback any remaining boxes to Umum (1)
        DB::table('archive_boxes')
            ->whereNull('division_id')
            ->update(['division' => 'Umum', 'division_id' => 1]);

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public function down(): void
    {
        //
    }
};
