<?php

namespace Tests\Feature;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\ArchiveLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ArchiveEnhancementsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'Administrator',
            'is_active' => true,
        ]);
    }

    public function test_user_can_access_filament_pages(): void
    {
        $response = $this->actingAs($this->user)->get('/admin');
        $response->assertStatus(200);

        $response = $this->actingAs($this->user)->get('/admin/users');
        $response->assertStatus(200);

        $response = $this->actingAs($this->user)->get('/admin/divisions');
        $response->assertStatus(200);

        $response = $this->actingAs($this->user)->get('/admin/archive-loans');
        $response->assertStatus(200);

        $response = $this->actingAs($this->user)->get('/admin/backup-page');
        $response->assertStatus(200);
    }

    public function test_archive_loan_lifecycle(): void
    {
        $box = ArchiveBox::create([
            'box_number' => '1',
            'division' => 'Tata Usaha',
            'year' => 2024,
        ]);

        $file = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'description' => 'SPM Pengadaan ATK Kantor',
            'created_year' => 2024,
        ]);

        $loan = ArchiveLoan::create([
            'archive_file_id' => $file->id,
            'borrower_name' => 'Budi Santoso',
            'borrower_division' => 'Tim Keuangan',
            'borrower_phone' => '08123456789',
            'purpose' => 'Verifikasi bukti belanja',
            'loan_date' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'Dipinjam',
        ]);

        $this->assertEquals(1, ArchiveLoan::active()->count());
        $this->assertEquals('Sedang Dipinjam', $loan->status_label);
        $this->assertFalse($loan->is_overdue);

        // Pengembalian berkas
        $loan->update([
            'status' => 'Kembali',
            'return_date' => now()->toDateString(),
        ]);

        $this->assertEquals(0, ArchiveLoan::active()->count());
        $this->assertEquals(1, ArchiveLoan::returned()->count());
        $this->assertEquals('Sudah Kembali', $loan->fresh()->status_label);
    }

    public function test_archive_disposal_execution_and_scopes(): void
    {
        $box = ArchiveBox::create([
            'box_number' => '2',
            'division' => 'Tata Usaha',
            'year' => 2010,
        ]);

        $file = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'description' => 'SPM Perjalanan Dinas Tahun 2010',
            'created_year' => 2010,
            'active_retention' => 2,
            'inactive_retention' => 5,
        ]);

        // Karena tahun 2010 + 2 + 5 = 2017 < 2026, statusnya harus Usul Musnah
        $this->assertEquals('Usul Musnah', $file->retention_status);
        $this->assertTrue(ArchiveFile::dueForDisposal()->where('id', $file->id)->exists());

        // Eksekusi pemusnahan resmi
        $file->update([
            'final_disposition' => 'Dimusnahkan',
            'disposal_reference' => 'BA.01/3573/2026',
            'disposal_date' => now()->toDateString(),
            'disposal_witnesses' => 'Tim Pemusnah BPS',
            'disposal_notes' => 'Peleburan total',
        ]);

        $fresh = $file->fresh();
        $this->assertEquals('Telah Dimusnahkan', $fresh->retention_status);
        $this->assertEquals('gray', $fresh->retention_color);

        // Harus muncul di scopeDestroyed
        $this->assertTrue(ArchiveFile::destroyed()->where('id', $file->id)->exists());

        // Tidak boleh muncul lagi di scopeDueForDisposal
        $this->assertFalse(ArchiveFile::dueForDisposal()->where('id', $file->id)->exists());
    }

    public function test_backup_command_creates_valid_zip_archive(): void
    {
        $exitCode = Artisan::call('archive:backup');
        $this->assertEquals(0, $exitCode);

        $backupDir = storage_path('app/backups');
        $this->assertTrue(File::exists($backupDir));

        $files = File::files($backupDir);
        $this->assertNotEmpty($files);

        // Clean up test backup files
        foreach ($files as $file) {
            File::delete($file->getPathname());
        }
    }
}
