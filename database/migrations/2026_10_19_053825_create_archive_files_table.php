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
        Schema::create('archive_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('archive_box_id')->constrained('archive_boxes')->cascadeOnDelete();
            $table->unsignedInteger('file_number');
            $table->string('processing_unit')->nullable();
            $table->string('classification_code')->nullable();
            $table->text('description');
            $table->unsignedSmallInteger('created_year')->nullable();
            $table->string('quantity')->nullable()->default('1 Berkas');
            $table->string('condition')->nullable()->default('Baik');
            $table->string('storage_media')->nullable()->default('Kertas');
            $table->string('active_retention')->nullable();
            $table->string('inactive_retention')->nullable();
            $table->string('final_disposition')->nullable();
            $table->string('security_classification')->nullable()->default('Tertutup');
            $table->string('access_rights')->nullable()->default('Unit Pengolah Terkait');
            $table->string('file_path')->nullable();
            $table->date('document_date')->nullable();
            $table->string('title')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archive_files');
    }
};
