<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Pemusnahan Arsip - BPS Kota Malang</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: 'Times New Roman', serif;
            background-color: #f8fafc;
            color: #000000;
            padding: 20px;
            font-size: 11pt;
            line-height: 1.5;
        }

        .no-print {
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
            align-items: center;
            background: #ffffff;
            padding: 12px 24px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            position: sticky;
            top: 10px;
            z-index: 50;
        }

        .btn {
            font-family: system-ui, sans-serif;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print { background: #16a34a; color: #fff; }
        .btn-back { background: #475569; color: #fff; }

        .paper {
            background: #ffffff;
            padding: 40px 60px;
            margin: 0 auto;
            max-width: 850px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .header-kop {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }

        .header-kop h2 { font-size: 13pt; font-weight: bold; }
        .header-kop h1 { font-size: 15pt; font-weight: bold; text-transform: uppercase; margin: 4px 0; }
        .header-kop p { font-size: 9.5pt; font-style: italic; }

        .doc-title {
            text-align: center;
            margin-bottom: 25px;
        }

        .doc-title h3 {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .doc-title p {
            font-size: 11pt;
            margin-top: 2px;
        }

        p.text-content {
            text-align: justify;
            margin-bottom: 14px;
            text-indent: 35px;
        }

        table.witness-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0 25px 0;
            font-size: 10.5pt;
        }

        table.witness-table th, table.witness-table td {
            border: 1px solid #000000;
            padding: 6px 10px;
        }

        table.witness-table th {
            background: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }

        .signatures {
            margin-top: 35px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .sign-box {
            width: 280px;
            text-align: center;
        }

        .sign-space {
            height: 70px;
        }

        @media print {
            body { background: none; padding: 0; }
            .no-print { display: none !important; }
            .paper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            @page {
                size: A4 portrait;
                margin: 2cm 2cm;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-print">
            🖨️ Cetak / Simpan PDF
        </button>
        <a href="/admin/archive-files" class="btn btn-back">
            &larr; Kembali ke Panel Admin
        </a>
        <a href="{{ route('archive-reports.print-dpa', ['status' => 'musnah', 'year' => $year, 'division' => $division]) }}" target="_blank" class="btn" style="background: #2563eb; color: #fff;">
            📄 Lihat Lampiran DPA
        </a>
    </div>

    <div class="paper">
        <div class="header-kop">
            <h2>BADAN PUSAT STATISTIK</h2>
            <h1>BADAN PUSAT STATISTIK KOTA MALANG</h1>
            <p>Jl. Jend. A. Yani No. 1, Blimbing, Kota Malang, Jawa Timur &bull; Telp. (0341) 491350</p>
        </div>

        <div class="doc-title">
            <h3>BERITA ACARA PEMUSNAHAN ARSIP</h3>
            <p>Nomor: B-&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/35730/TU/{{ date('Y') }}</p>
        </div>

        <p class="text-content">
            Pada hari ini, <strong>....................</strong> tanggal <strong>..........</strong> bulan <strong>....................</strong> tahun <strong>{{ date('Y') }}</strong>, bertempat di Kantor Badan Pusat Statistik Kota Malang, kami yang bertanda tangan di bawah ini Panitia Penilai / Tim Pemusnahan Arsip BPS Kota Malang yang dibentuk berdasarkan Surat Keputusan Kepala Badan Pusat Statistik Kota Malang Nomor: ..................................................... telah melaksanakan pemusnahan arsip inaktif yang telah habis masa retensinya sesuai dengan Jadwal Retensi Arsip (JRA) BPS.
        </p>

        <p class="text-content">
            Arsip yang dimusnahkan tersebut berasal dari <strong>{{ $division ?: 'Subbagian Umum / Bidang Teknis BPS Kota Malang' }}</strong> kurun waktu <strong>{{ $minYear }} s/d {{ $maxYear }}</strong> sejumlah <strong>{{ $totalBoxes }} Boks</strong> atau sebanyak <strong>{{ number_format($totalFiles, 0, ',', '.') }} Berkas Dokumen</strong> sebagaimana tercantum dalam <em>Daftar Pertelaan Arsip Usul Musnah (terlampir)</em>.
        </p>

        <p class="text-content">
            Pemusnahan dilaksanakan dengan cara <strong>pencacahan fisik / peleburan secara total</strong> sehingga fisik dan informasi arsip musnah dan tidak dapat dikenali lagi, dengan disaksikan oleh saksi-saksi dari Unit Pengolah dan Unit Kearsipan terkait.
        </p>

        <p class="text-content">
            Demikian Berita Acara ini dibuat dengan sebenarnya dalam rangkap 2 (dua) untuk dipergunakan sebagaimana mestinya.
        </p>

        <table class="witness-table">
            <thead>
                <tr>
                    <th style="width: 40px;">No.</th>
                    <th>Nama Saksi / Tim Penilai</th>
                    <th style="width: 140px;">Jabatan</th>
                    <th style="width: 140px;">Tanda Tangan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">1.</td>
                    <td>.................................................................</td>
                    <td>Unit Kearsipan</td>
                    <td style="height: 38px;">1. ....................</td>
                </tr>
                <tr>
                    <td style="text-align: center;">2.</td>
                    <td>.................................................................</td>
                    <td>Unit Pengolah Terkait</td>
                    <td style="height: 38px;">2. ....................</td>
                </tr>
                <tr>
                    <td style="text-align: center;">3.</td>
                    <td>.................................................................</td>
                    <td>Pengawas Internal</td>
                    <td style="height: 38px;">3. ....................</td>
                </tr>
            </tbody>
        </table>

        <div class="signatures">
            <div class="sign-box">
                <p>Mengetahui / Menyetujui,</p>
                <p style="font-weight: bold;">Kepala Badan Pusat Statistik<br>Kota Malang</p>
                <div class="sign-space"></div>
                <p style="text-decoration: underline; font-weight: bold;">( ...................................................... )</p>
                <p>NIP. .................................................</p>
            </div>

            <div class="sign-box">
                <p>Malang, {{ date('d F Y') }}</p>
                <p style="font-weight: bold;">Ketua Panitia Pemusnahan Arsip<br>BPS Kota Malang</p>
                <div class="sign-space"></div>
                <p style="text-decoration: underline; font-weight: bold;">( ...................................................... )</p>
                <p>NIP. .................................................</p>
            </div>
        </div>
    </div>
</body>
</html>
