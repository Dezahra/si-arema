<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add foreign keys to archive_boxes
        Schema::table('archive_boxes', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('division_id')
                ->nullable()
                ->after('division')
                ->constrained('divisions')
                ->nullOnDelete();
        });

        // 2. Add foreign key to archive_files
        Schema::table('archive_files', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
        });

        // 3. Seed standard divisions of BPS Kota Malang
        $standardDivisions = [
            ['name' => 'BIDANG KEUANGAN', 'code' => 'KEU', 'description' => 'Pengelolaan Keuangan, SPJ, SPM, dan Perbendaharaan BPS'],
            ['name' => 'SUBBAGIAN UMUM', 'code' => 'UMUM', 'description' => 'Tata Usaha, Kepegawaian, Persuratan, dan Rumah Tangga'],
            ['name' => 'STATISTIK SOSIAL', 'code' => 'SOS', 'description' => 'Sensus & Survei Bidang Sosial, Kependudukan, Kemiskinan, dan Kesejahteraan'],
            ['name' => 'STATISTIK PRODUKSI', 'code' => 'PROD', 'description' => 'Pertanian, Industri, Pertambangan, Energi, dan Konstruksi'],
            ['name' => 'STATISTIK DISTRIBUSI', 'code' => 'DIST', 'description' => 'Perdagangan, Transportasi, Pariwisata, dan Harga Konsumen/Inflasi'],
            ['name' => 'NERWILIS', 'code' => 'NER', 'description' => 'Neraca Wilayah dan Analisis Statistik Lintas Sektor'],
            ['name' => 'IPDS', 'code' => 'IPDS', 'description' => 'Integrasi Pengolahan dan Diseminasi Statistik, IT, dan Publikasi'],
        ];

        foreach ($standardDivisions as $div) {
            DB::table('divisions')->updateOrInsert(
                ['name' => $div['name']],
                [
                    'code' => $div['code'],
                    'description' => $div['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 4. Backfill user_id on existing boxes & files
        $adminUser = DB::table('users')->first();
        if ($adminUser) {
            DB::table('archive_boxes')->whereNull('user_id')->update(['user_id' => $adminUser->id]);
            DB::table('archive_files')->whereNull('user_id')->update(['user_id' => $adminUser->id]);
        }

        // 5. Backfill division_id on existing boxes based on division name
        $divisionMap = DB::table('divisions')->pluck('id', 'name');
        foreach ($divisionMap as $divName => $divId) {
            DB::table('archive_boxes')
                ->where('division', $divName)
                ->update(['division_id' => $divId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('archive_files', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('archive_boxes', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['division_id']);
            $table->dropColumn(['user_id', 'division_id']);
        });
    }
};
