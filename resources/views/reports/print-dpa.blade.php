<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} - {{ $divisionTitle }} - BPS Kota Malang</title>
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

        .dpa-paper {
            background: #ffffff;
            padding: 30px 40px;
            margin: 0 auto;
            max-width: 1200px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .header-kop {
            text-align: center;
            border-bottom: 3px double #000000;
            padding-bottom: 12px;
            margin-bottom: 20px;
            position: relative;
        }

        .header-kop h2 {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-kop h1 {
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 4px 0;
        }

        .header-kop h3 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .meta-info {
            font-size: 10pt;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
        }

        table.dpa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-bottom: 25px;
        }

        table.dpa-table th, table.dpa-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
        }

        table.dpa-table th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
        }

        .signatures {
            margin-top: 35px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5pt;
            page-break-inside: avoid;
        }

        .sign-box {
            width: 320px;
            text-align: center;
        }

        .sign-space {
            height: 75px;
        }

        @media print {
            body { background: none; padding: 0; }
            .no-print { display: none !important; }
            .dpa-paper {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            @page {
                size: A4 landscape;
                margin: 1.5cm 1cm;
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
        <span style="font-family: system-ui; font-size: 13px; font-weight: 600; color: #334155;">
            {{ $reportTitle }} &bull; Total: {{ $files->count() }} Berkas ({{ $totalBoxes }} Boks)
        </span>
    </div>

    <div class="dpa-paper">
        <div class="header-kop">
            <h2>BADAN PUSAT STATISTIK KOTA MALANG</h2>
            <h1>{{ $reportTitle }}</h1>
            <h3>{{ strtoupper($divisionTitle) }} &bull; {{ $periodTitle }}</h3>
        </div>

        <div class="meta-info">
            <div>
                <strong>Unit Pengolah:</strong> {{ $divisionTitle }}<br>
                @if (isset($targetBox) && $targetBox)
                    <strong>Boks Arsip:</strong> Boks {{ $targetBox->box_number }} (Rentang Berkas: {{ $targetBox->file_number_range }})<br>
                @endif
                <strong>Jumlah Arsip:</strong> {{ $files->count() }} Berkas dalam {{ $totalBoxes }} Boks
            </div>
            <div style="text-align: right;">
                <strong>Lokasi Penyimpanan:</strong> {{ (isset($targetBox) && $targetBox && ($targetBox->rack_number ?: $targetBox->room_building)) ? ($targetBox->rack_number ?: $targetBox->room_building) : 'Record Center BPS Kota Malang' }}<br>
                <strong>Tanggal Cetak:</strong> {{ date('d F Y') }}
            </div>
        </div>

        <table class="dpa-table">
            <thead>
                <tr>
                    <th style="width: 35px;">No.</th>
                    <th style="width: 55px;">No. Berkas</th>
                    <th style="width: 55px;">No. Boks</th>
                    <th style="width: 80px;">Lokasi Rak</th>
                    <th style="width: 65px;">Kode</th>
                    <th>Uraian Informasi Berkas</th>
                    <th style="width: 50px;">Tahun</th>
                    <th style="width: 70px;">Jumlah</th>
                    <th style="width: 65px;">Media</th>
                    <th style="width: 70px;">Kondisi</th>
                    <th style="width: 80px;">Status JRA</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($files as $index => $file)
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $file->file_number }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $file->box?->box_number ?? '-' }}</td>
                        <td style="text-align: center; font-size: 8pt;">{{ $file->box?->rack_number ?: ($file->box?->room_building ?: 'Record Center') }}</td>
                        <td style="text-align: center; font-family: monospace;">{{ $file->classification_code ?: '-' }}</td>
                        <td>{{ $file->description ?: $file->title }}</td>
                        <td style="text-align: center;">{{ $file->created_year ?: '-' }}</td>
                        <td style="text-align: center;">{{ $file->quantity ?: '1 Berkas' }}</td>
                        <td style="text-align: center;">{{ $file->storage_media ?: 'Kertas' }}</td>
                        <td style="text-align: center;">{{ $file->condition ?: 'Baik' }}</td>
                        <td style="text-align: center; font-weight: bold;">{{ $file->retention_status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 20px;">Tidak ada data arsip untuk kriteria ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="signatures">
            <div class="sign-box">
                <p>Mengetahui,</p>
                <p style="font-weight: bold;">Kepala Subbagian Umum<br>BPS Kota Malang</p>
                <div class="sign-space"></div>
                <p style="text-decoration: underline; font-weight: bold;">( ...................................................... )</p>
                <p>NIP. .................................................</p>
            </div>

            <div class="sign-box">
                <p>Malang, {{ date('d F Y') }}</p>
                <p style="font-weight: bold;">Petugas Pengelola Arsip<br>BPS Kota Malang</p>
                <div class="sign-space"></div>
                <p style="text-decoration: underline; font-weight: bold;">( {{ auth()->user()->name ?? 'Petugas Arsip' }} )</p>
                <p>NIP. .................................................</p>
            </div>
        </div>
    </div>
</body>
</html>
