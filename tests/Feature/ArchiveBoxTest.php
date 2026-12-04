<?php

namespace Tests\Feature;

use App\Exports\ArchiveExport;
use App\Imports\ArchiveImport;
use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ArchiveBoxTest extends TestCase
{
    use DatabaseTransactions;

    public function test_archive_box_generates_uuid_automatically_on_creation(): void
    {
        $box = ArchiveBox::create([
            'box_number' => '99',
            'division' => 'STATISTIK SOSIAL',
            'year' => 2026,
            'rack_location' => 'Rak C-3',
        ]);

        $this->assertNotEmpty($box->uuid);
        $this->assertTrue(Str::isUuid($box->uuid));
    }

    public function test_archive_box_file_number_range_accessor(): void
    {
        $box = ArchiveBox::create([
            'box_number' => '100',
            'division' => 'NERWILIS',
            'year' => 2026,
        ]);

        $this->assertSame('-', $box->file_number_range);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 1,
            'title' => 'Berkas Pertama',
            'description' => 'Berkas Pertama',
        ]);

        $box->refresh();
        $this->assertSame('1', $box->file_number_range);

        ArchiveFile::create([
            'archive_box_id' => $box->id,
            'file_number' => 15,
            'title' => 'Berkas Kelimabelas',
            'description' => 'Berkas Kelimabelas',
        ]);

        $box->refresh();
        $this->assertSame('1 - 15', $box->file_number_range);
    }

    public function test_print_label_page_requires_authentication(): void
    {
        $box = ArchiveBox::firstOrCreate(
            ['box_number' => 'TEST-01'],
            [
                'division' => 'STATISTIK SOSIAL',
                'year' => 2026,
                'rack_location' => 'Rak C-3',
            ]
        );
        $this->assertNotNull($box);

        // Guest redirected to login
        $guestResponse = $this->get(route('archive-boxes.print-label', $box->uuid));
        $guestResponse->assertRedirect(route('filament.admin.auth.login'));

        // Authenticated user can view
        $user = User::where('email', 'admin@bps.go.id')->first();
        $response = $this->actingAs($user)->get(route('archive-boxes.print-label', $box->uuid));

        $response->assertOk();
        $response->assertSee('ARSIP BADAN PUSAT');
        $response->assertSee('STATISTIK');
        $response->assertSee('KOTA MALANG');
        $response->assertSee($box->box_number);
        $response->assertSee(strtoupper($box->division));
        $response->assertSee((string) $box->year);
        $response->assertSee('<svg', false); // Contains SVG QR code
    }

    public function test_scan_page_requires_authentication_and_lists_files_when_logged_in(): void
    {
        $box = ArchiveBox::firstOrCreate(
            ['box_number' => 'TEST-SCAN-01'],
            [
                'division' => 'STATISTIK SOSIAL',
                'year' => 2026,
                'rack_location' => 'Rak C-3',
            ]
        );
        $this->assertNotNull($box);

        $file = ArchiveFile::firstOrCreate(
            ['archive_box_id' => $box->id, 'file_number' => 1],
            ['title' => 'Berkas Scan Test', 'description' => 'Uraian Berkas Scan Test']
        );

        // Guest redirected to login
        $guestResponse = $this->get(route('archive-boxes.scan', $box->uuid));
        $guestResponse->assertRedirect(route('filament.admin.auth.login'));

        // Authenticated user can view
        $user = User::where('email', 'admin@bps.go.id')->first();
        $response = $this->actingAs($user)->get(route('archive-boxes.scan', $box->uuid));

        $response->assertOk();
        $response->assertSee('Sistem Pengarsipan Boks');
        $response->assertSee($box->division);
        $response->assertSee('Arsip Boks No. '.$box->box_number);
        $response->assertSee('Uraian Berkas Scan Test');
    }

    public function test_admin_user_can_access_filament_dashboard(): void
    {
        $user = User::where('email', 'admin@bps.go.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertOk();
        $response->assertSee('Data Boks Arsip');
        $response->assertSee('Scan QR Arsip');
    }

    public function test_scan_qr_code_filament_page_is_accessible(): void
    {
        $user = User::where('email', 'admin@bps.go.id')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/admin/scan-qr-code');

        $response->assertOk();
        $response->assertSee('Pemindai QR Code Boks Arsip');
        $response->assertSee('html5-qrcode');

        // Verify redirect from /admin/scan-qr-page
        $redirectResponse = $this->actingAs($user)->get('/admin/scan-qr-page');
        $redirectResponse->assertRedirect('/admin/scan-qr-code');
    }

    public function test_archive_excel_import_logic_auto_groups_boxes(): void
    {
        $import = new ArchiveImport(division: 'SUBBAGIAN UMUM', filesPerBox: 15);

        $rows = new Collection([
            new Collection([
                'nomor_berkas' => '1',
                'uraian' => 'Surat Keputusan Kepala BPS No 1',
                'tahun_cipta' => '2020',
                'unit_pengolah' => 'Subbagian Umum',
                'kode_klasifikasi' => 'OT.01.01',
                'nomor_rak_dan_baris' => 'Rak 5 Baris 1',
                'ruangan_gedung' => 'Gedung A Ruang 101',
            ]),
            new Collection([
                'nomor_berkas' => '16',
                'uraian' => 'Surat Keputusan Kepala BPS No 16',
                'tahun_cipta' => '2020',
                'unit_pengolah' => 'Subbagian Umum',
                'kode_klasifikasi' => 'OT.01.02',
                'nomor_rak_dan_baris' => 'Rak 5 Baris 1',
                'ruangan_gedung' => 'Gedung A Ruang 101',
            ]),
        ]);

        $import->collection($rows);

        // Box 1 for file 1 (ceil(1/15) = 1)
        $box1 = ArchiveBox::where('division', 'SUBBAGIAN UMUM')
            ->where('year', 2020)
            ->where('box_number', '1')
            ->first();
        $this->assertNotNull($box1);
        $this->assertSame('Rak 5 Baris 1', $box1->rack_number);
        $this->assertSame('Gedung A Ruang 101', $box1->room_building);

        // Box 2 for file 16 (ceil(16/15) = 2)
        $box2 = ArchiveBox::where('division', 'SUBBAGIAN UMUM')
            ->where('year', 2020)
            ->where('box_number', '2')
            ->first();
        $this->assertNotNull($box2);

        $this->assertDatabaseHas('archive_files', [
            'archive_box_id' => $box1->id,
            'file_number' => 1,
            'description' => 'Surat Keputusan Kepala BPS No 1',
        ]);

        $this->assertDatabaseHas('archive_files', [
            'archive_box_id' => $box2->id,
            'file_number' => 16,
            'description' => 'Surat Keputusan Kepala BPS No 16',
        ]);
    }

    public function test_archive_excel_export_structure(): void
    {
        $box = ArchiveBox::where('box_number', '1')->where('year', 2026)->first() ?? ArchiveBox::create([
            'box_number' => '1',
            'division' => 'BIDANG KEUANGAN TATA USAHA',
            'year' => 2026,
            'rack_number' => 'Rak 1 Baris 2',
            'room_building' => 'Ruang Arsip Lt. 2',
        ]);
        $this->assertNotNull($box);

        $file = ArchiveFile::firstOrCreate(
            ['archive_box_id' => $box->id, 'file_number' => 1],
            [
                'title' => 'Berkas Contoh Export',
                'description' => 'Berkas Contoh Export',
                'created_year' => 2026,
            ]
        );

        $files = $box->files()->with('box')->orderBy('file_number', 'asc')->get();
        $export = new ArchiveExport(
            files: $files,
            divisionTitle: 'BIDANG KEUANGAN TATA USAHA',
            yearTitle: 'TAHUN 2026'
        );

        $sheets = $export->sheets();
        $this->assertCount(1, $sheets);

        $sheet = $sheets[0];
        $this->assertSame('2026', $sheet->title());

        $data = $sheet->array();
        // Check Kop
        $this->assertSame('DAFTAR ARSIP', $data[0][0]);
        $this->assertSame('BADAN PUSAT STATISTIK KOTA MALANG PROVINSI JAWA TIMUR', $data[1][0]);
        $this->assertSame('BIDANG KEUANGAN TATA USAHA', $data[2][0]);
        $this->assertSame('TAHUN 2026', $data[3][0]);
        $this->assertSame('', $data[4][0]);

        // Check Header Table (Row 6)
        $this->assertSame('NOMOR BERKAS', $data[5][0]);
        $this->assertSame('NOMOR BOKS', $data[5][1]);
        $this->assertSame('NOMOR RAK DAN BARIS', $data[5][2]);
        $this->assertSame('RUANGAN/GEDUNG', $data[5][3]);
        $this->assertSame('UNIT PENGOLAH', $data[5][4]);
        $this->assertSame('KODE KLASIFIKASI', $data[5][5]);
        $this->assertSame('URAIAN', $data[5][6]);
        $this->assertSame('TAHUN CIPTA', $data[5][7]);
        $this->assertSame('HAK AKSES', $data[5][15]);

        // Check First Data Row (Row 7)
        $firstRow = $data[6];
        $this->assertSame(1, $firstRow[0]);
        $this->assertSame('1', $firstRow[1]); // Box 1
        $this->assertSame('Rak 1 Baris 2', $firstRow[2]); // Rack
        $this->assertSame('Ruang Arsip Lt. 2', $firstRow[3]); // Room

        // Verify actual xlsx binary generation via Maatwebsite\Excel
        Excel::store($export, 'test_export_box1.xlsx', 'local');
        $this->assertTrue(Storage::disk('local')->exists('test_export_box1.xlsx'));
        Storage::disk('local')->delete('test_export_box1.xlsx');
    }

    public function test_archive_excel_export_multi_sheet_by_year(): void
    {
        $box2020 = ArchiveBox::create([
            'box_number' => '10',
            'division' => 'STATISTIK PRODUKSI',
            'year' => 2020,
        ]);
        ArchiveFile::create([
            'archive_box_id' => $box2020->id,
            'file_number' => 1,
            'description' => 'Arsip 2020',
            'created_year' => 2020,
        ]);

        $box2019 = ArchiveBox::create([
            'box_number' => '11',
            'division' => 'STATISTIK PRODUKSI',
            'year' => 2019,
        ]);
        ArchiveFile::create([
            'archive_box_id' => $box2019->id,
            'file_number' => 1,
            'description' => 'Arsip 2019',
            'created_year' => 2019,
        ]);

        $files = ArchiveFile::whereIn('archive_box_id', [$box2020->id, $box2019->id])
            ->with('box')
            ->get();

        $export = new ArchiveExport(files: $files, divisionTitle: 'STATISTIK PRODUKSI');
        $sheets = $export->sheets();

        $this->assertCount(2, $sheets);
        $titles = array_map(fn ($s) => $s->title(), $sheets);
        $this->assertContains('2020', $titles);
        $this->assertContains('2019', $titles);
    }

    public function test_all_tables_have_foreign_key_relations_and_reciprocal_eloquent_relationships(): void
    {
        $user = User::first();
        $this->assertNotNull($user);

        $division = Division::where('name', 'Umum')->first();
        $this->assertNotNull($division);

        $box = ArchiveBox::create([
            'box_number' => 'REL-01',
            'division_id' => $division->id,
            'year' => 2026,
            'user_id' => $user->id,
        ]);

        $file = ArchiveFile::create([
            'archive_box_id' => $box->id,
            'user_id' => $user->id,
            'file_number' => 1,
            'description' => 'Berkas Berelasi Penuh',
            'created_year' => 2026,
        ]);

        // Forward relations
        $this->assertSame($user->id, $box->creator->id);
        $this->assertSame($user->id, $file->creator->id);
        $this->assertSame($division->id, $box->divisionRelation->id);
        $this->assertSame('Umum', $box->division);
        $this->assertSame($box->id, $file->box->id);

        // Reverse relations
        $this->assertTrue($user->boxes->contains($box));
        $this->assertTrue($user->files->contains($file));
        $this->assertTrue($division->boxes->contains($box));
        $this->assertTrue($box->files->contains($file));

        // Clean up
        $file->delete();
        $box->delete();
    }
}
