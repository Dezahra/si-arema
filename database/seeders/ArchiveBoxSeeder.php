<?php

namespace Database\Seeders;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ArchiveBoxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Box 1: Nomor 1, BIDANG KEUANGAN, 2026, berkas 1 - 15
        $box1 = ArchiveBox::create([
            'box_number' => '1',
            'division' => 'Umum',
            'year' => 2026,
            'rack_number' => 'Rak 1 Baris 2',
            'room_building' => 'Ruang Arsip Lt. 2',
            'rack_location' => 'Rak 1 Baris 2',
            'description' => 'Arsip Berkas SPJ, Bukti Kas Pengeluaran, dan SPM Semester I Tahun Anggaran 2026 BPS Kota Malang',
        ]);

        $titlesBox1 = [
            1 => 'Surat Permintaan Pembayaran (SPP) UP/TUP Bulan Januari 2026',
            2 => 'Surat Perintah Membayar (SPM) Belanja Pegawai Januari 2026',
            3 => 'Daftar Nominatif Pembayaran Honorarium Mitra Statistik Januari 2026',
            4 => 'Bukti Pengeluaran Riil Perjalanan Dinas Pengawasan Lapangan Januari 2026',
            5 => 'Surat Perintah Pencairan Dana (SP2D) Operasional Perkantoran Februari 2026',
            6 => 'Kuitansi Pembayaran Pemeliharaan Gedung & Inventaris Kantor Februari 2026',
            7 => 'Laporan Pertanggungjawaban Bendahara Pengeluaran Bulan Februari 2026',
            8 => 'SPM Gaji dan Tunjangan Kinerja Pegawai BPS Kota Malang Maret 2026',
            9 => 'Berkas Verifikasi Pajak Penghasilan (PPh Pasal 21 & 23) Maret 2026',
            10 => 'Laporan Realisasi Anggaran (LRA) Triwulan I TA 2026',
            11 => 'Dokumen Rekonsiliasi Bank Bendahara Pengeluaran Bulan April 2026',
            12 => 'Bukti Pembayaran Langganan Daya dan Jasa (Listrik & Air) April 2026',
            13 => 'SPJ Pelaksanaan Survei Sosial Ekonomi Nasional (Susenas) Mei 2026',
            14 => 'Surat Setoran Bukan Pajak (SSBP) Penjualan Publikasi BPS Mei 2026',
            15 => 'Laporan Penutupan Kas dan Berita Acara Pemeriksaan Kas Semester I 2026',
        ];

        foreach ($titlesBox1 as $fileNumber => $title) {
            ArchiveFile::create([
                'archive_box_id' => $box1->id,
                'file_number' => $fileNumber,
                'title' => $title,
                'description' => $title,
                'processing_unit' => 'Bidang Tata Usaha',
                'classification_code' => 'KU.01.'.str_pad((string) $fileNumber, 2, '0', STR_PAD_LEFT),
                'created_year' => 2026,
                'document_date' => Carbon::create(2026, min(12, intdiv($fileNumber - 1, 3) + 1), ($fileNumber * 2) % 27 + 1),
                'quantity' => '1 Berkas',
                'condition' => 'Baik',
                'storage_media' => 'Kertas',
                'active_retention' => '2 Tahun',
                'inactive_retention' => '5 Tahun',
                'final_disposition' => 'Musnah',
                'security_classification' => 'Tertutup',
                'access_rights' => 'Unit Pengolah Terkait',
                'file_path' => in_array($fileNumber, [1, 5, 10, 15]) ? 'archive-files/sample-arsip-bps.pdf' : null,
            ]);
        }

        // 2. Box 2: Nomor 2, BIDANG KEUANGAN, 2026, berkas 16 - 30
        $box2 = ArchiveBox::create([
            'box_number' => '2',
            'division' => 'Umum',
            'year' => 2026,
            'rack_number' => 'Rak 1 Baris 3',
            'room_building' => 'Ruang Arsip Lt. 2',
            'rack_location' => 'Rak 1 Baris 3',
            'description' => 'Arsip Berkas SPJ Belanja Modal, Pengadaan ATK, dan Laporan Keuangan Semester II Tahun Anggaran 2026 BPS Kota Malang',
        ]);

        $titlesBox2 = [
            16 => 'Dokumen Kontrak & SPJ Pengadaan Alat Tulis Kantor (ATK) Juli 2026',
            17 => 'Surat Perintah Kerja (SPK) Pemeliharaan Server & Perangkat TI Juli 2026',
            18 => 'Berita Acara Serah Terima (BAST) Perlengkapan Survei Lapangan Agustus 2026',
            19 => 'SPM Belanja Modal Pengadaan Perangkat Komputer Pengolahan Data Agustus 2026',
            20 => 'Laporan Rekonsiliasi Laporan Keuangan dengan KPPN Malang Agustus 2026',
            21 => 'SPJ Honor Petugas Sensus dan Survei Distribusi September 2026',
            22 => 'Laporan Realisasi Penyerapan Anggaran Triwulan III TA 2026',
            23 => 'Surat Tugas dan SPPD Pengawasan Lapangan Triwulan III September 2026',
            24 => 'Dokumen Pembayaran Pajak Bumi dan Bangunan (PBB) Gedung Kantor Oktober 2026',
            25 => 'Laporan Posisi Kas dan Rekening Giro Pemerintah Bulan Oktober 2026',
            26 => 'SPJ Pelatihan Petugas Survei Angkatan Kerja Nasional (Sakernas) November 2026',
            27 => 'Daftar Rincian Pengeluaran Riil Perjalanan Dinas Konsultasi Pusat November 2026',
            28 => 'SPM Pengesahan Hibah dan Dana Pendamping Survei BPS Desember 2026',
            29 => 'Laporan Keuangan Tahunan (Unaudited) BPS Kota Malang TA 2026',
            30 => 'Berita Acara Rekonsiliasi Akhir Tahun dengan KPKNL Malang Desember 2026',
        ];

        foreach ($titlesBox2 as $fileNumber => $title) {
            ArchiveFile::create([
                'archive_box_id' => $box2->id,
                'file_number' => $fileNumber,
                'title' => $title,
                'description' => $title,
                'processing_unit' => 'Bidang Tata Usaha',
                'classification_code' => 'KU.02.'.str_pad((string) ($fileNumber - 15), 2, '0', STR_PAD_LEFT),
                'created_year' => 2026,
                'document_date' => Carbon::create(2026, min(12, intdiv($fileNumber - 16, 3) + 7), ($fileNumber * 2) % 27 + 1),
                'quantity' => '1 Berkas',
                'condition' => 'Baik',
                'storage_media' => 'Kertas',
                'active_retention' => '2 Tahun',
                'inactive_retention' => '5 Tahun',
                'final_disposition' => 'Musnah',
                'security_classification' => 'Tertutup',
                'access_rights' => 'Unit Pengolah Terkait',
                'file_path' => in_array($fileNumber, [16, 20, 25, 30]) ? 'archive-files/sample-arsip-bps.pdf' : null,
            ]);
        }
    }
}
