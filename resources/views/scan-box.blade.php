<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boks {{ $box->box_number }} ({{ $box->division }}) - SI-AREMA BPS Kota Malang</title>
    <!-- Tailwind CSS CDN for instant styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    <!-- Top Navbar -->
    <header class="bg-gradient-to-r from-blue-700 via-blue-800 to-indigo-900 text-white shadow-lg sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center font-extrabold text-lg text-white shadow-inner">
                    🦁
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold leading-tight tracking-tight">SI-AREMA</h1>
                    <p class="text-xs text-blue-200">Sistem Pengarsipan Boks &bull; Badan Pusat Statistik Kota Malang</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-blue-200 hidden sm:inline">Petugas: <strong class="text-white">{{ auth()->user()->name ?? 'Admin' }}</strong></span>
                <a href="/admin" class="text-xs bg-white/10 hover:bg-white/20 transition px-3 py-1.5 rounded-lg border border-white/20 font-medium flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Panel Admin
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
        <!-- Box Overview Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="bg-slate-900 p-6 sm:p-8 text-white relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-44 h-44 bg-blue-600/20 rounded-full blur-2xl pointer-events-none"></div>
                <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <div class="flex items-start sm:items-center space-x-4">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 flex flex-col items-center justify-center text-white shadow-md border border-white/10 shrink-0">
                            <span class="text-[10px] sm:text-xs uppercase tracking-wider font-semibold opacity-80">BOKS</span>
                            <span class="text-2xl sm:text-3xl font-extrabold leading-none">{{ $box->box_number }}</span>
                        </div>
                        <div class="space-y-1">
                            <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-500/20 text-blue-300 border border-blue-400/30">
                                {{ $box->division }}
                            </div>
                            <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                                Arsip Boks No. {{ $box->box_number }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-300">
                                Tahun Dokumen: <span class="font-semibold text-white">{{ $box->year }}</span>
                                @if ($box->room_building || $box->rack_number || $box->rack_location)
                                    &bull; Lokasi: <span class="font-semibold text-white">
                                        {{ implode(' - ', array_filter([$box->room_building, $box->rack_number ?: $box->rack_location])) }}
                                    </span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 flex-wrap">
                        @if (auth()->user()?->canManageArchives())
                            <a href="{{ route('filament.admin.resources.archive-boxes.view', $box->id) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs sm:text-sm font-semibold transition shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Kelola / Tambah Berkas
                            </a>
                        @endif
                        <a href="{{ route('archive-reports.print-dpa', ['box_id' => $box->id, 'status' => 'semua']) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-xl text-xs sm:text-sm font-semibold transition shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Cetak DPA Boks
                        </a>
                        <a href="{{ route('archive-boxes.print-label', $box->uuid) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs sm:text-sm font-semibold transition shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Cetak Label
                        </a>
                    </div>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 bg-slate-50/70 border-t border-slate-200">
                <div class="p-4 sm:p-5 text-center">
                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wider">Rentang Berkas</span>
                    <span class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5 block">
                        {{ $box->file_number_range }}
                    </span>
                </div>
                <div class="p-4 sm:p-5 text-center">
                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wider">Jumlah Dokumen</span>
                    <span class="text-lg sm:text-xl font-bold text-blue-700 mt-0.5 block">
                        {{ $box->files->count() }} Berkas
                    </span>
                </div>
                <div class="p-4 sm:p-5 text-center">
                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wider">Tahun Arsip</span>
                    <span class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5 block">
                        {{ $box->year }}
                    </span>
                </div>
                <div class="p-4 sm:p-5 text-center">
                    <span class="block text-xs font-medium text-slate-500 uppercase tracking-wider">No. Rak & Baris</span>
                    <span class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5 block">
                        {{ $box->rack_number ?: ($box->rack_location ?: '-') }}
                    </span>
                </div>
            </div>

            @if ($box->description)
                <div class="p-4 sm:p-6 bg-amber-50/60 border-t border-amber-200/60 text-xs sm:text-sm text-amber-900 flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <strong class="font-semibold text-amber-950">Catatan Boks:</strong> {{ $box->description }}
                    </div>
                </div>
            @endif
        </div>

        <!-- Files Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 sm:p-6 space-y-4">
            @php
                $retentionBadgeStyles = [
                    'success' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                    'danger' => 'bg-rose-100 text-rose-800 border border-rose-200',
                    'info' => 'bg-blue-100 text-blue-800 border border-blue-200',
                    'gray' => 'bg-slate-200 text-slate-700 border border-slate-300',
                    'warning' => 'bg-amber-100 text-amber-800 border border-amber-200',
                ];
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Daftar Berkas Dokumen</h3>
                    <p class="text-xs text-slate-500">Seluruh berkas terdaftar di dalam Boks {{ $box->box_number }}</p>
                </div>
                <!-- Search input -->
                <div class="relative w-full sm:w-72">
                    <input type="text" id="searchInput" placeholder="Cari uraian, kode, unit..." class="w-full text-xs sm:text-sm pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            @if ($box->files->isEmpty())
                <div class="py-12 text-center text-slate-400 space-y-2">
                    <svg class="w-12 h-12 mx-auto text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <p class="font-medium text-slate-600">Belum ada berkas terdaftar di dalam boks ini.</p>
                </div>
            @else
                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm" id="filesTable">
                        <thead>
                            <tr class="bg-slate-50 text-slate-600 border-y border-slate-200 text-xs font-semibold uppercase tracking-wider">
                                <th class="py-3 px-4 text-center w-20">No. Berkas</th>
                                <th class="py-3 px-4">Uraian / Perihal Berkas</th>
                                <th class="py-3 px-4 w-40">Unit Pengolah</th>
                                <th class="py-3 px-4 w-32">Kode</th>
                                <th class="py-3 px-4 w-28 text-center">Tahun</th>
                                <th class="py-3 px-4 w-28 text-center">Status JRA</th>
                                <th class="py-3 px-4 text-center w-32">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($box->files as $file)
                                @php
                                    $fileTitle = $file->description ?: $file->title;
                                    $searchBlob = strtolower($fileTitle . ' ' . $file->classification_code . ' ' . $file->processing_unit . ' ' . $file->file_number . ' ' . $file->created_year . ' ' . $file->retention_status);
                                    $badgeClasses = $retentionBadgeStyles[$file->retention_color] ?? $retentionBadgeStyles['warning'];
                                @endphp
                                <tr class="hover:bg-blue-50/50 transition file-row" data-search="{{ $searchBlob }}">
                                    <td class="py-3.5 px-4 text-center font-bold text-blue-700 bg-slate-50/50">
                                        {{ $file->file_number }}
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-800 leading-snug">
                                        {{ $fileTitle }}
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-600">
                                        {{ $file->processing_unit ?: '-' }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if ($file->classification_code)
                                            <span class="inline-block px-2 py-0.5 text-xs font-mono bg-slate-100 text-slate-700 rounded border border-slate-200">
                                                {{ $file->classification_code }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-center text-slate-600">
                                        {{ $file->created_year ?: ($file->document_date ? $file->document_date->format('Y') : '-') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <span class="inline-block px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $badgeClasses }}">
                                            {{ $file->retention_status }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if ($file->file_path)
                                            <a href="{{ route('archive-files.download-pdf', $file) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-xs rounded-lg transition border border-blue-200 shadow-2xs">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                Unduh PDF
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400 italic">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card List -->
                <div class="md:hidden space-y-3" id="mobileCards">
                    @foreach ($box->files as $file)
                        @php
                            $fileTitle = $file->description ?: $file->title;
                            $searchBlob = strtolower($fileTitle . ' ' . $file->classification_code . ' ' . $file->processing_unit . ' ' . $file->file_number . ' ' . $file->created_year . ' ' . $file->retention_status);
                            $badgeClasses = $retentionBadgeStyles[$file->retention_color] ?? $retentionBadgeStyles['warning'];
                        @endphp
                        <div class="p-4 bg-slate-50/70 border border-slate-200/80 rounded-xl space-y-2.5 file-row" data-search="{{ $searchBlob }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold bg-blue-100 text-blue-800">
                                        Berkas #{{ $file->file_number }}
                                    </span>
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-semibold rounded-md {{ $badgeClasses }}">
                                        {{ $file->retention_status }}
                                    </span>
                                </div>
                                @if ($file->classification_code)
                                    <span class="text-[11px] font-mono bg-slate-200 text-slate-700 px-2 py-0.5 rounded">
                                        {{ $file->classification_code }}
                                    </span>
                                @endif
                            </div>
                            <h4 class="text-sm font-semibold text-slate-800 leading-snug">
                                {{ $fileTitle }}
                            </h4>
                            @if ($file->processing_unit)
                                <p class="text-xs text-slate-500">Unit: {{ $file->processing_unit }}</p>
                            @endif
                            <div class="flex items-center justify-between text-xs text-slate-500 pt-1 border-t border-slate-200/60">
                                <span>Tahun: {{ $file->created_year ?: ($file->document_date ? $file->document_date->format('Y') : '-') }}</span>
                                @if ($file->file_path)
                                    <a href="{{ route('archive-files.download-pdf', $file) }}" target="_blank" class="inline-flex items-center gap-1 font-semibold text-blue-600 hover:text-blue-800">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Buka PDF
                                    </a>
                                @else
                                    <span class="text-slate-400 italic">Tanpa PDF</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-100 border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        <div class="max-w-6xl mx-auto px-4">
            Sistem Informasi Pengarsipan Boks &bull; Badan Pusat Statistik Kota Malang &bull; Kolaborasi PARI - Administrasi Niaga Polinema
        </div>
    </footer>

    <script>
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const rows = document.querySelectorAll('.file-row');
                rows.forEach(row => {
                    const text = row.getAttribute('data-search') || '';
                    if (text.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    </script>
</body>
</html>
