<x-filament-panels::page>
    <div
        x-data="{
            init() {
                this.$nextTick(() => {
                    if (window.ArchiveQrScanner && typeof window.ArchiveQrScanner.startScanner === 'function') {
                        window.ArchiveQrScanner.startScanner();
                    } else {
                        window.addEventListener('scanner:ready', () => {
                            if (window.ArchiveQrScanner && typeof window.ArchiveQrScanner.startScanner === 'function') {
                                window.ArchiveQrScanner.startScanner();
                            }
                        }, { once: true });
                    }
                });
            },
            destroy() {
                if (window.ArchiveQrScanner && typeof window.ArchiveQrScanner.stopScanner === 'function') {
                    window.ArchiveQrScanner.stopScanner();
                }
            }
        }"
        class="space-y-6 max-w-2xl mx-auto"
    >
        <!-- Header Card -->
        <div class="p-5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm flex items-start gap-4">
            <div class="p-3 bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 rounded-xl shrink-0">
                <x-heroicon-o-qr-code class="w-8 h-8" />
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Pemindai QR Code Boks Arsip</h2>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Arahkan kamera HP atau webcam laptop Anda ke stiker QR Code pada label boks arsip fisik. Halaman akan otomatis berpindah ke detail berkas boks dalam waktu &lt; 1 detik.
                </p>
            </div>
        </div>

        <!-- Scanner Card -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm overflow-hidden p-5 sm:p-6 space-y-4">
            <!-- Camera selection & controls -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="flex-grow">
                    <label for="cameraSelect" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Pilih Kamera Perangkat:
                    </label>
                    <div class="flex items-center gap-2">
                        <select id="cameraSelect" class="flex-grow text-xs sm:text-sm bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            <option value="">Memuat kamera...</option>
                        </select>
                        <button id="btnRefreshCameras" type="button" class="p-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-xl transition border border-gray-200 dark:border-gray-700 shrink-0" title="Muat ulang daftar kamera">
                            <x-heroicon-o-arrow-path class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 sm:pt-5">
                    <button id="btnToggleCamera" type="button" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl transition shadow-sm">
                        <x-heroicon-o-video-camera class="w-4 h-4" />
                        <span id="btnToggleCameraText">Nyalakan Kamera</span>
                    </button>
                    <button id="btnTorch" type="button" class="hidden inline-flex items-center justify-center p-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-xl transition border border-gray-200 dark:border-gray-700" title="Nyalakan Lampu Kilat">
                        <x-heroicon-o-bolt class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <!-- Viewfinder Area -->
            <div class="relative w-full aspect-square max-w-[420px] mx-auto bg-black rounded-2xl overflow-hidden border-2 border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center">
                <!-- HTML5-QRCode Target Element -->
                <div id="qr-reader" class="w-full h-full"></div>

                <!-- Idle / Loading Placeholder -->
                <div id="scannerPlaceholder" class="absolute inset-0 flex flex-col items-center justify-center text-gray-400 p-6 text-center space-y-3 bg-gray-950/80">
                    <div class="w-16 h-16 rounded-2xl bg-gray-800 flex items-center justify-center text-gray-400 border border-gray-700 animate-pulse">
                        <x-heroicon-o-camera class="w-8 h-8" />
                    </div>
                    <div>
                        <p class="font-semibold text-sm text-gray-200">Menghubungkan Kamera...</p>
                        <p class="text-xs text-gray-400 mt-0.5">Kamera akan menyala otomatis. Izinkan akses kamera pada peramban jika diminta.</p>
                    </div>
                </div>

                <!-- Scanning Overlay Guidelines -->
                <div id="scannerOverlay" class="hidden absolute inset-0 pointer-events-none flex items-center justify-center">
                    <div class="w-56 h-56 sm:w-64 sm:h-64 border-2 border-emerald-400/80 rounded-2xl relative shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]">
                        <!-- Corner markers -->
                        <div class="absolute -top-1 -left-1 w-6 h-6 border-t-4 border-l-4 border-emerald-400 rounded-tl-lg"></div>
                        <div class="absolute -top-1 -right-1 w-6 h-6 border-t-4 border-r-4 border-emerald-400 rounded-tr-lg"></div>
                        <div class="absolute -bottom-1 -left-1 w-6 h-6 border-b-4 border-l-4 border-emerald-400 rounded-bl-lg"></div>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 border-b-4 border-r-4 border-emerald-400 rounded-br-lg"></div>
                        <!-- Animated Laser Scanner Line -->
                        <div class="w-full h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent absolute top-1/2 -translate-y-1/2 animate-pulse"></div>
                    </div>
                </div>
            </div>

            <!-- Status Indicator -->
            <div id="scanStatus" class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-xl border border-gray-200 dark:border-gray-800 text-center text-xs text-gray-600 dark:text-gray-400 transition-all">
                Siap memindai kode QR boks arsip.
            </div>

            <!-- Alternative Options (File Upload & Manual UUID) -->
            <div class="pt-3 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <!-- Upload QR Image -->
                <div class="p-3 bg-gray-50 dark:bg-gray-800/40 rounded-xl border border-gray-200 dark:border-gray-800 space-y-2">
                    <span class="font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                        <x-heroicon-o-photo class="w-4 h-4 text-gray-500" />
                        Pindai dari Foto/Galeri:
                    </span>
                    <input type="file" id="qrFileInput" accept="image/*" class="block w-full text-[11px] text-gray-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-950 dark:file:text-blue-300">
                </div>

                <!-- Manual Input -->
                <div class="p-3 bg-gray-50 dark:bg-gray-800/40 rounded-xl border border-gray-200 dark:border-gray-800 space-y-2">
                    <span class="font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                        <x-heroicon-o-pencil-square class="w-4 h-4 text-gray-500" />
                        Input Manual UUID / URL:
                    </span>
                    <div class="flex gap-1.5">
                        <input type="text" id="manualInput" placeholder="Tempel URL atau UUID..." class="flex-grow text-[11px] px-2.5 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-200 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <button type="button" id="btnManualSubmit" class="px-2.5 py-1 bg-gray-800 dark:bg-gray-700 text-white rounded-lg font-semibold hover:bg-gray-700 transition">
                            Buka
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scoped Styling for html5-qrcode video viewport -->
    <style>
        #qr-reader {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
        }
        #qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            border-radius: 1rem !important;
        }
        #qr-reader__scan_region {
            background: transparent !important;
        }
        #qr-reader__dashboard_section {
            display: none !important;
        }
    </style>

    <!-- Scripts -->
    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
    <script src="{{ asset('js/archive-scanner.js') }}?v={{ file_exists(public_path('js/archive-scanner.js')) ? filemtime(public_path('js/archive-scanner.js')) : time() }}"></script>
</x-filament-panels::page>
