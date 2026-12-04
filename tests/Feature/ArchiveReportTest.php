<?php

namespace Tests\Feature;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\User;
use App\Services\BulkPdfArchiveService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_user_is_redirected_from_reports(): void
    {
        $response = $this->get(route('archive-reports.print-dpa'));
        $response->assertRedirect('/admin/login');

        $responseBa = $this->get(route('archive-reports.print-berita-acara'));
        $responseBa->assertRedirect('/admin/login');
    }

    public function test_authenticated_user_can_access_dpa_report(): void
    {
        $user = User::first() ?? User::factory()->create();

        $box = ArchiveBox::create([
            'box_number' => 'TEST-99',
            'division' => 'Umum',
            'year' => 2020,
        ]);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'title' => 'Berkas Uji Laporan DPA',
            'description' => 'Uraian Uji Laporan DPA',
            'created_year' => 2020,
            'active_retention' => 2,
            'inactive_retention' => 7,
        ]);

        $response = $this->actingAs($user)->get(route('archive-reports.print-dpa', [
            'status' => 'inaktif',
            'year' => 2020,
        ]));

        $response->assertOk();
        $response->assertSee('DAFTAR PERTELAAN ARSIP INAKTIF');
        $response->assertSee('Uraian Uji Laporan DPA');
    }

    public function test_authenticated_user_can_access_dpa_box_report(): void
    {
        $user = User::first() ?? User::factory()->create();
        $box = ArchiveBox::first() ?? ArchiveBox::create([
            'box_number' => 'BOX-TEST',
            'division' => 'Tata Usaha',
            'year' => 2024,
        ]);

        $response = $this->actingAs($user)->get(route('archive-reports.print-dpa', [
            'box_id' => $box->id,
            'status' => 'semua',
        ]));

        $response->assertOk();
        $response->assertSee("DAFTAR PERTELAAN ARSIP BOKS {$box->box_number}");
    }

    public function test_authenticated_user_can_access_berita_acara_report(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('archive-reports.print-berita-acara', [
            'type' => 'pemusnahan',
        ]));

        $response->assertOk();
        $response->assertSee('BERITA ACARA PEMUSNAHAN ARSIP');
        $response->assertSee('BPS Kota Malang');
    }

    public function test_archive_file_jra_retention_status_and_scopes(): void
    {
        $box = ArchiveBox::create([
            'box_number' => 'TEST-JRA',
            'division' => 'Umum',
            'year' => 2026,
        ]);

        // Aktif: Created this year (2026) with active_retention = 3
        $activeFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'title' => 'Berkas Aktif',
            'created_year' => 2026,
            'active_retention' => 3,
            'inactive_retention' => 5,
        ]);

        $this->assertSame('Aktif', $activeFile->retention_status);
        $this->assertTrue(ArchiveFile::active()->where('id', $activeFile->id)->exists());

        // Inaktif: Created in 2020, active_retention = 2 (active until 2022), inactive_retention = 7 (inactive until 2029)
        $inactiveFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 2,
            'title' => 'Berkas Inaktif',
            'created_year' => 2020,
            'active_retention' => 2,
            'inactive_retention' => 7,
        ]);

        $this->assertSame('Inaktif', $inactiveFile->retention_status);
        $this->assertTrue(ArchiveFile::inactive()->where('id', $inactiveFile->id)->exists());

        // Usul Musnah: Created in 2010, active_retention = 2, inactive_retention = 2 (expired in 2014)
        $disposalFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 3,
            'title' => 'Berkas Usul Musnah',
            'created_year' => 2010,
            'active_retention' => 2,
            'inactive_retention' => 2,
        ]);

        $this->assertSame('Usul Musnah', $disposalFile->retention_status);
        $this->assertTrue(ArchiveFile::dueForDisposal()->where('id', $disposalFile->id)->exists());

        // Permanen (Output dan Akun 35***): Created in 2010, retention expired, but has Output dan Akun 35***
        $permanentFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 4,
            'title' => 'Berkas Akun Khusus',
            'description' => 'SPM No. 100 Output dan Akun 35732 untuk Pembayaran Khusus',
            'created_year' => 2010,
            'active_retention' => 2,
            'inactive_retention' => 2,
        ]);

        $this->assertSame('Permanen', $permanentFile->retention_status);
        $this->assertSame('info', $permanentFile->retention_color);
        $this->assertTrue(ArchiveFile::permanent()->where('id', $permanentFile->id)->exists());
        $this->assertFalse(ArchiveFile::dueForDisposal()->where('id', $permanentFile->id)->exists());

        // Output dan Akun 28*** should NOT be Permanen even if SK Nomor contains 35732
        $notPermanentFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 5,
            'title' => 'Berkas Akun 28',
            'description' => 'SPM No. 101 Output dan Akun 2895.009 untuk Pembayaran SK Nomor 35732',
            'created_year' => 2020,
            'active_retention' => 2,
            'inactive_retention' => 7,
        ]);

        $this->assertNotSame('Permanen', $notPermanentFile->retention_status);
        $this->assertSame('Inaktif', $notPermanentFile->retention_status);
    }

    public function test_bulk_pdf_archive_service_attaches_pdf_to_archive_file(): void
    {
        Storage::fake('local');

        $box = ArchiveBox::create([
            'box_number' => '888',
            'division' => 'Umum',
            'year' => 2021,
        ]);

        $file = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 5,
            'title' => 'Berkas Tes Upload PDF',
        ]);

        // Test in box context: "5.pdf"
        $pdfFile = UploadedFile::fake()->create('5.pdf', 100, 'application/pdf');
        $service = new BulkPdfArchiveService;
        $result = $service->processBoxUploads($box, [$pdfFile]);

        $this->assertSame(1, $result['matched']);
        $file->refresh();
        $this->assertNotNull($file->file_path);
        Storage::disk('local')->assertExists($file->file_path);
    }
}
