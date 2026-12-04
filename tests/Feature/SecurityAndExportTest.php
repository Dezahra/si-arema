<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveBoxResource\Pages\ListArchiveBoxes;
use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;
use ZipArchive;

class SecurityAndExportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_staf_pengolah_cannot_access_admin_settings_or_write_pages(): void
    {
        $staff = User::factory()->create([
            'role' => 'Staf Pengolah',
            'is_active' => true,
        ]);

        // Allowed read/scan routes
        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/archive-boxes')->assertOk();
        $this->actingAs($staff)->get('/admin/archive-files')->assertOk();
        $this->actingAs($staff)->get('/admin/scan-qr-code')->assertOk();

        // Forbidden system settings and write pages
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/divisions')->assertForbidden();
        $this->actingAs($staff)->get('/admin/backup-page')->assertForbidden();
        $this->actingAs($staff)->get('/admin/archive-boxes/create')->assertForbidden();
        $this->actingAs($staff)->get('/admin/archive-files/create')->assertForbidden();
        $this->actingAs($staff)->get('/admin/archive-loans/create')->assertForbidden();
    }

    public function test_petugas_arsip_can_manage_archives_but_not_system_settings(): void
    {
        $officer = User::factory()->create([
            'role' => 'Petugas Arsip',
            'is_active' => true,
        ]);

        $this->actingAs($officer)->get('/admin/archive-boxes/create')->assertOk();
        $this->actingAs($officer)->get('/admin/archive-files/create')->assertOk();
        $this->actingAs($officer)->get('/admin/archive-loans/create')->assertOk();

        $this->actingAs($officer)->get('/admin/users')->assertForbidden();
        $this->actingAs($officer)->get('/admin/divisions')->assertForbidden();
        $this->actingAs($officer)->get('/admin/backup-page')->assertForbidden();
    }

    public function test_inactive_user_cannot_access_admin_panel(): void
    {
        $inactiveUser = User::factory()->create([
            'role' => 'Administrator',
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser)->get('/admin')->assertForbidden();
    }

    public function test_pdf_download_route_requires_authentication_and_serves_private_or_legacy_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $box = ArchiveBox::create([
            'box_number' => 'SEC-01',
            'division' => 'Umum',
            'year' => 2026,
        ]);

        $privateFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'description' => 'Dokumen Rahasia Privat',
            'file_path' => 'archive-files/test-private.pdf',
        ]);
        Storage::disk('local')->put('archive-files/test-private.pdf', '%PDF-1.4 private');

        $legacyFile = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 2,
            'description' => 'Dokumen Legacy Publik',
            'file_path' => 'archive-files/test-legacy.pdf',
        ]);
        Storage::disk('public')->put('archive-files/test-legacy.pdf', '%PDF-1.4 legacy');

        // Guest cannot download PDF
        $this->get(route('archive-files.download-pdf', $privateFile))
            ->assertRedirect('/admin/login');

        // Authenticated user can download both private and legacy files
        $staff = User::factory()->create(['role' => 'Staf Pengolah', 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('archive-files.download-pdf', $privateFile))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($staff)
            ->get(route('archive-files.download-pdf', $legacyFile))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_scan_box_page_renders_distinct_badges_and_hides_manage_button_for_staff(): void
    {
        $box = ArchiveBox::create([
            'box_number' => 'BADGE-01',
            'division' => 'Umum',
            'year' => 2025,
        ]);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'description' => 'SPM Output dan Akun 35732',
            'created_year' => 2020,
        ]);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 2,
            'description' => 'Berkas Sudah Musnah',
            'created_year' => 2010,
            'final_disposition' => 'Dimusnahkan',
        ]);

        $staff = User::factory()->create(['role' => 'Staf Pengolah', 'is_active' => true]);
        $staffResponse = $this->actingAs($staff)->get(route('archive-boxes.scan', $box->uuid));
        $staffResponse->assertOk();
        $staffResponse->assertSee('bg-blue-100 text-blue-800', false);
        $staffResponse->assertSee('bg-slate-200 text-slate-700', false);
        $staffResponse->assertDontSee('Kelola / Tambah Berkas');

        $officer = User::factory()->create(['role' => 'Petugas Arsip', 'is_active' => true]);
        $officerResponse = $this->actingAs($officer)->get(route('archive-boxes.scan', $box->uuid));
        $officerResponse->assertOk();
        $officerResponse->assertSee('Kelola / Tambah Berkas');
    }

    public function test_export_excel_uses_selected_division_id_filter_for_filename(): void
    {
        Excel::fake();

        $admin = User::factory()->create(['role' => 'Administrator', 'is_active' => true]);
        $division = Division::where('name', 'IPDS')->first()
            ?? Division::create(['name' => 'IPDS', 'code' => 'IPDS']);

        $box = ArchiveBox::create([
            'box_number' => 'EXP-01',
            'division_id' => $division->id,
            'division' => $division->name,
            'year' => 2025,
        ]);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'description' => 'Berkas Uji Ekspor IPDS',
            'created_year' => 2025,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListArchiveBoxes::class)
            ->set('tableFilters.division_id.value', (string) $division->id)
            ->set('tableFilters.year.value', '2025')
            ->callAction('export_excel');

        Excel::assertDownloaded('DAFTAR_ARSIP_BPS_MALANG_IPDS_2025.xlsx');
    }

    public function test_archive_backup_command_escapes_sql_and_skips_transient_rows(): void
    {
        ArchiveBox::create([
            'box_number' => 'BKP-01',
            'division' => 'Umum',
            'year' => 2026,
            'description' => "Catatan 'khusus'\nBaris kedua",
        ]);

        DB::table('sessions')->insert([
            'id' => 'test_transient_session_id',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $beforeFiles = glob(storage_path('app/backups/BACKUP_ARSIP_BPS_*.zip')) ?: [];
        $createdZip = null;

        try {
            $this->artisan('archive:backup')->assertSuccessful();

            $afterFiles = glob(storage_path('app/backups/BACKUP_ARSIP_BPS_*.zip')) ?: [];
            $newFiles = array_values(array_diff($afterFiles, $beforeFiles));

            $this->assertNotEmpty($newFiles);
            $createdZip = $newFiles[0];

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($createdZip) === true);

            $sqlIndex = false;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_ends_with($name, '.sql')) {
                    $sqlIndex = $i;
                    break;
                }
            }

            $this->assertNotFalse($sqlIndex);
            $sqlContent = $zip->getFromIndex($sqlIndex);
            $zip->close();

            $this->assertStringContainsString('CREATE TABLE `sessions`', $sqlContent);
            $this->assertStringNotContainsString('INSERT INTO `sessions`', $sqlContent);
            $this->assertStringNotContainsString('test_transient_session_id', $sqlContent);
            $this->assertStringContainsString("Catatan \\'khusus\\'\\nBaris kedua", $sqlContent);
        } finally {
            if ($createdZip && file_exists($createdZip)) {
                @unlink($createdZip);
            }
        }
    }
}
