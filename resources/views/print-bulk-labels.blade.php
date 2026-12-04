<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $divisions = collect($labelsData)->map(fn ($item) => $item['box']->divisionRelation?->name ?: $item['box']->division)->filter()->unique()->values();
        $years = collect($labelsData)->map(fn ($item) => $item['box']->year)->filter()->unique()->sort()->values();

        // Format Bidang
        if ($divisions->count() === 1) {
            $divName = $divisions->first();
            $divisionText = str_starts_with(strtoupper($divName), 'BIDANG') || str_starts_with(strtoupper($divName), 'SUBBAGIAN')
                ? $divName
                : 'Bidang ' . $divName;
        } elseif ($divisions->count() > 1) {
            $divisionText = $divisions->take(2)->join(', ') . ($divisions->count() > 2 ? ' dkk.' : '');
        } else {
            $divisionText = '';
        }

        // Format Tahun
        if ($years->count() === 1) {
            $yearText = 'Tahun ' . $years->first();
        } elseif ($years->count() > 1) {
            $yearText = 'Tahun ' . $years->first() . ' - ' . $years->last();
        } else {
            $yearText = '';
        }

        $titleParts = array_filter(['Label Boks Arsip', $divisionText, $yearText]);
        $titleText = implode(' ', $titleParts) . ' (' . count($labelsData) . ' Boks) - BPS Kota Malang';
    @endphp
    <title>{{ $titleText }}</title>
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
            background-color: #f1f5f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }

        .no-print {
            margin-bottom: 25px;
            display: flex;
            gap: 12px;
            align-items: center;
            position: sticky;
            top: 15px;
            z-index: 100;
            background: rgba(255, 255, 255, 0.95);
            padding: 12px 24px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(8px);
        }

        .btn {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
        }

        .btn-print {
            background-color: #16a34a;
            color: #ffffff;
        }

        .btn-print:hover {
            background-color: #15803d;
        }

        .btn-back {
            background-color: #475569;
            color: #ffffff;
        }

        .btn-back:hover {
            background-color: #334155;
        }

        .labels-grid {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.2cm;
        }

        /* Label Container 16cm x 8cm */
        .label-container {
            width: 16cm;
            height: 8cm;
            background: #ffffff;
            border: 2px solid #000000;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .label-table {
            width: 16cm;
            height: 8cm;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .label-table td {
            border: 2px solid #000000;
            text-align: center;
            vertical-align: middle;
            padding: 0;
            overflow: hidden;
        }

        /* Column widths */
        .col-left {
            width: 3cm;
            max-width: 3cm;
        }

        .col-center {
            width: 10cm;
            max-width: 10cm;
        }

        .col-right {
            width: 3cm;
            max-width: 3cm;
        }

        /* Row 1: Header (Height 2.7cm) */
        .row-header {
            height: 2.7cm;
            background-color: #2e64b5 !important;
            color: #ffffff !important;
        }

        .header-logo-box {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            padding: 4px;
        }

        .header-logo-box img {
            max-height: 2.3cm;
            max-width: 2.7cm;
            object-fit: contain;
        }

        .header-text {
            font-size: 17pt;
            font-weight: bold;
            line-height: 1.25;
            letter-spacing: 0.8px;
            color: #ffffff;
            text-transform: uppercase;
        }

        /* Row 2: Subheader (Height 1cm) */
        .row-subhead-1 {
            height: 1cm;
        }

        /* Row 3: Subheader (Height 1cm) */
        .row-subhead-2 {
            height: 1cm;
        }

        .text-title-bold {
            font-size: 13pt;
            font-weight: bold;
            line-height: 1.15;
            text-transform: uppercase;
        }

        .text-division {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* Row 4: Data Content (Height 3.3cm) */
        .row-content {
            height: 3.3cm;
        }

        .number-box {
            font-size: 42pt;
            font-weight: bold;
            line-height: 1;
        }

        .number-year {
            font-size: 32pt;
            font-weight: bold;
            line-height: 1;
        }

        .content-center-cell {
            position: relative;
            height: 3.3cm;
        }

        .file-range-display {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            height: 100%;
            padding-right: 30px;
        }

        .file-number-large {
            font-size: 46pt;
            font-weight: bold;
            line-height: 1;
        }

        .range-separator-bar {
            width: 24px;
            height: 6px;
            background-color: #000000;
            display: inline-block;
        }

        .qr-corner {
            position: absolute;
            bottom: 6px;
            right: 8px;
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-corner svg {
            width: 58px !important;
            height: 58px !important;
            display: block;
        }

        /* Print Media Styles */
        @media print {
            body {
                background: none;
                padding: 0;
                margin: 0;
            }

            .no-print {
                display: none !important;
            }

            .labels-grid {
                gap: 1cm;
            }

            .label-container {
                box-shadow: none;
                margin: 0 auto;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            @page {
                size: A4 portrait;
                margin: 1cm auto;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-print">
            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            Cetak Semua Label ({{ count($labelsData) }})
        </button>
        <a href="/admin/archive-boxes" class="btn btn-back">
            &larr; Kembali ke Admin
        </a>
        <span style="font-family: system-ui, sans-serif; font-size: 14px; font-weight: 600; color: #1e293b; margin-left: 8px;">
            {{ $titleText }}
        </span>
    </div>

    <div class="labels-grid">
        @forelse ($labelsData as $item)
            @php
                $box = $item['box'];
                $minFileNumber = $item['minFileNumber'];
                $maxFileNumber = $item['maxFileNumber'];
                $qrCode = $item['qrCode'];
            @endphp
            <div class="label-container">
                <table class="label-table">
                    <colgroup>
                        <col class="col-left">
                        <col class="col-center">
                        <col class="col-right">
                    </colgroup>
                    <tbody>
                        <!-- BARIS 1: Header (2.7cm) -->
                        <tr class="row-header">
                            <td class="col-left">
                                <div class="header-logo-box">
                                    @if (file_exists(public_path('images/logo-bps.png')))
                                        <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS">
                                    @else
                                        <div style="font-weight: bold; font-size: 16pt; color: #ffffff;">BPS</div>
                                    @endif
                                </div>
                            </td>
                            <td class="col-center">
                                <div class="header-text">
                                    ARSIP BADAN PUSAT<br>
                                    STATISTIK<br>
                                    KOTA MALANG
                                </div>
                            </td>
                            <td class="col-right">
                                <div class="header-logo-box">
                                    @if (file_exists(public_path('images/logo-pari.png')))
                                        <img src="{{ asset('images/logo-pari.png') }}" alt="Logo PARI">
                                    @else
                                        <div style="font-weight: bold; font-size: 11pt; color: #ffffff; line-height: 1.2;">
                                            PARI<br><span style="font-size: 8pt; font-weight: normal;">AN Polinema</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- BARIS 2: Subheader (1.0cm) -->
                        <tr class="row-subhead-1">
                            <td class="col-left text-title-bold" rowspan="2">
                                NOMOR<br>BOX
                            </td>
                            <td class="col-center text-division">
                                {{ strtoupper($box->division) }}
                            </td>
                            <td class="col-right text-title-bold" rowspan="2">
                                TAHUN
                            </td>
                        </tr>

                        <!-- BARIS 3: Subheader (1.0cm) -->
                        <tr class="row-subhead-2">
                            <td class="col-center text-title-bold">
                                NOMOR BERKAS
                            </td>
                        </tr>

                        <!-- BARIS 4: Data Content (3.3cm) -->
                        <tr class="row-content">
                            <td class="col-left number-box">
                                {{ $box->box_number }}
                            </td>
                            <td class="col-center content-center-cell">
                                <div class="file-range-display">
                                    <span class="file-number-large">{{ $minFileNumber }}</span>
                                    <span class="range-separator-bar"></span>
                                    <span class="file-number-large">{{ $maxFileNumber }}</span>
                                </div>
                                <div class="qr-corner" title="Pindai QR Code untuk melihat detail berkas">
                                    {!! $qrCode !!}
                                </div>
                            </td>
                            <td class="col-right number-year">
                                {{ $box->year }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @empty
            <div style="text-align: center; padding: 40px; color: #64748b;">
                <p>Tidak ada boks arsip yang dipilih untuk dicetak.</p>
            </div>
        @endforelse
    </div>
</body>
</html>
