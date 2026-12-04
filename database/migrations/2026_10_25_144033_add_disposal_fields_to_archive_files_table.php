<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('archive_files', function (Blueprint $table) {
            $table->date('disposal_date')->nullable()->after('final_disposition');
            $table->string('disposal_reference')->nullable()->after('disposal_date');
            $table->string('disposal_witnesses')->nullable()->after('disposal_reference');
            $table->text('disposal_notes')->nullable()->after('disposal_witnesses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('archive_files', function (Blueprint $table) {
            $table->dropColumn(['disposal_date', 'disposal_reference', 'disposal_witnesses', 'disposal_notes']);
        });
    }
};
