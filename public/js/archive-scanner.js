/**
 * Archive Box QR Scanner Controller
 * Integrates html5-qrcode with real-time video stream, camera selector,
 * retry event listeners, auto-start upon page load / Livewire / Alpine render,
 * and instant redirection to box details.
 */
(() => {
    let html5QrCode = null;
    let isScanning = false;
    let isStarting = false;
    let hasScannedSuccess = false;
    let currentCameraId = null;
    let camerasLoaded = false;
    let availableCameras = [];
    let isInitializingCameras = false;

    // Cache DOM Elements
    let elements = {};

    function cacheElements() {
        elements = {
            container: document.getElementById('qr-reader'),
            placeholder: document.getElementById('scannerPlaceholder'),
            overlay: document.getElementById('scannerOverlay'),
            cameraSelect: document.getElementById('cameraSelect'),
            btnRefreshCameras: document.getElementById('btnRefreshCameras'),
            btnToggle: document.getElementById('btnToggleCamera'),
            btnToggleText: document.getElementById('btnToggleCameraText'),
            btnTorch: document.getElementById('btnTorch'),
            statusDiv: document.getElementById('scanStatus'),
            fileInput: document.getElementById('qrFileInput'),
            manualInput: document.getElementById('manualInput'),
            btnManual: document.getElementById('btnManualSubmit'),
        };
    }

    // Sound feedback using Web Audio API
    function playBeep() {
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;
            const audioCtx = new AudioContextClass();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.16);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.16);
        } catch (e) {
            // Audio context not allowed or supported
        }
    }

    /**
     * Ensure the container element is fully rendered and attached to the DOM
     */
    async function ensureContainerReady(maxWaitMs = 1500) {
        const startTime = Date.now();
        while (Date.now() - startTime < maxWaitMs) {
            const container = document.getElementById('qr-reader');
            if (container && document.body.contains(container)) {
                // Check if layout dimensions are resolved
                const rect = container.getBoundingClientRect();
                if (rect.width > 0 && rect.height > 0) {
                    return container;
                }
            }
            await new Promise(resolve => setTimeout(resolve, 40));
        }
        return document.getElementById('qr-reader');
    }

    /**
     * Wait for Html5Qrcode library to be loaded on page
     */
    async function waitForHtml5Qrcode(maxWaitMs = 2500) {
        const startTime = Date.now();
        while (Date.now() - startTime < maxWaitMs) {
            if (typeof Html5Qrcode !== 'undefined') {
                return true;
            }
            await new Promise(resolve => setTimeout(resolve, 50));
        }
        return typeof Html5Qrcode !== 'undefined';
    }

    /**
     * Enumerate available video input devices (cameras)
     * @param {boolean} forceRequest - Force new enumeration
     * @param {boolean} autoStartAfterInit - Start scanner automatically once camera is detected
     */
    async function initCameras(forceRequest = false, autoStartAfterInit = false) {
        if (!elements.cameraSelect) return;
        if (isInitializingCameras) return;

        isInitializingCameras = true;
        elements.cameraSelect.disabled = true;
        elements.cameraSelect.innerHTML = '<option value="">Sedang mendeteksi kamera...</option>';
        if (elements.statusDiv && !isScanning) {
            elements.statusDiv.innerHTML = '<span class="text-blue-600 font-medium animate-pulse">Menghubungkan ke sensor kamera...</span>';
        }

        const hasLib = await waitForHtml5Qrcode();
        if (!hasLib) {
            isInitializingCameras = false;
            elements.cameraSelect.disabled = false;
            elements.cameraSelect.innerHTML = '<option value="">Gagal memuat library scanner</option>';
            return;
        }

        try {
            const devices = await Html5Qrcode.getCameras();
            availableCameras = devices || [];
            elements.cameraSelect.innerHTML = '';

            if (availableCameras.length > 0) {
                let backCameraIndex = -1;
                availableCameras.forEach((device, index) => {
                    const option = document.createElement('option');
                    option.value = device.id;
                    option.text = device.label || `Kamera ${index + 1}`;
                    elements.cameraSelect.appendChild(option);

                    // Auto-select rear/environment camera on smartphones
                    const label = (device.label || '').toLowerCase();
                    if (label.includes('back') || label.includes('rear') || label.includes('belakang') || label.includes('environment')) {
                        backCameraIndex = index;
                    }
                });

                if (backCameraIndex !== -1) {
                    elements.cameraSelect.selectedIndex = backCameraIndex;
                }
                currentCameraId = elements.cameraSelect.value;
                camerasLoaded = true;

                if (autoStartAfterInit && !isScanning) {
                    startScanner();
                } else if (!isScanning && elements.statusDiv) {
                    elements.statusDiv.innerHTML = '<span class="text-emerald-600 font-medium">Kamera siap.</span>';
                }
            } else {
                camerasLoaded = false;
                elements.cameraSelect.innerHTML = '<option value="">Tidak ada kamera terdeteksi</option>';
                if (autoStartAfterInit && !isScanning) {
                    // Try fallback environment start directly
                    startScanner();
                } else if (elements.statusDiv) {
                    elements.statusDiv.innerHTML = `
                        <div class="text-amber-600 font-medium flex items-center justify-center gap-1.5 flex-wrap">
                            <span>Tidak ada perangkat kamera yang terdeteksi.</span>
                            <button id="btnRetryStatus" type="button" class="underline font-bold text-blue-600 hover:text-blue-800">Coba lagi</button>
                        </div>
                    `;
                    const btnRetry = document.getElementById('btnRetryStatus');
                    if (btnRetry) btnRetry.addEventListener('click', () => initCameras(true, true));
                }
            }
        } catch (err) {
            console.warn('Camera detection error:', err);
            camerasLoaded = false;
            elements.cameraSelect.innerHTML = '<option value="">Izin kamera diperlukan</option>';
            if (autoStartAfterInit && !isScanning) {
                // If getCameras threw because permission not yet requested,
                // html5QrCode.start({ facingMode: "environment" }) can trigger browser prompt directly
                startScanner();
            } else if (elements.statusDiv) {
                elements.statusDiv.innerHTML = `
                    <div class="text-rose-600 font-medium flex items-center justify-center gap-1.5 flex-wrap">
                        <span>Akses kamera diblokir atau belum diizinkan.</span>
                        <button id="btnRetryStatus" type="button" class="underline font-bold text-blue-600 hover:text-blue-800">Beri Izin / Coba Lagi</button>
                    </div>
                `;
                const btnRetry = document.getElementById('btnRetryStatus');
                if (btnRetry) btnRetry.addEventListener('click', () => initCameras(true, true));
            }
        } finally {
            isInitializingCameras = false;
            if (elements.cameraSelect) elements.cameraSelect.disabled = false;
        }
    }

    /**
     * Start the camera scanning process (Auto-start or Manual)
     */
    async function startScanner() {
        if (isScanning || isStarting) return;
        isStarting = true;

        try {
            cacheElements();
            if (!elements.container) {
                return;
            }

            // Step 1: Ensure container div is rendered and ready
            const container = await ensureContainerReady();
            if (!container) {
                console.warn('Kontainer pemindai kamera tidak ditemukan di layar.');
                return;
            }

            // Step 2: Ensure library is loaded
            const hasLib = await waitForHtml5Qrcode();
            if (!hasLib) {
                if (elements.statusDiv) {
                    elements.statusDiv.innerHTML = '<span class="text-rose-600 font-medium">Gagal memuat pustaka pemindai QR.</span>';
                }
                return;
            }

            // Step 3: Populate cameras if not yet done
            if (!camerasLoaded && !isInitializingCameras) {
                await initCameras(false, false);
            }

            if (!currentCameraId && elements.cameraSelect && elements.cameraSelect.value) {
                currentCameraId = elements.cameraSelect.value;
            }

            // Step 4: Clean up previous scanner instance & container DOM safely
            if (html5QrCode) {
                try {
                    if (html5QrCode.isScanning) {
                        await html5QrCode.stop();
                    }
                    html5QrCode.clear();
                } catch (e) {
                    console.warn('Error clearing previous scanner instance:', e);
                }
                html5QrCode = null;
            }
            container.innerHTML = '';

            // Step 5: Instantiate fresh Html5Qrcode on the ready container
            try {
                html5QrCode = new Html5Qrcode('qr-reader');
            } catch (err) {
                console.error('Failed to instantiate Html5Qrcode:', err);
                if (elements.statusDiv) {
                    elements.statusDiv.innerHTML = `<span class="text-rose-600 font-medium">Gagal membuat container pemindai: ${err}</span>`;
                }
                return;
            }

            // Step 6: Update UI states to loading / connecting
            if (elements.statusDiv) {
                elements.statusDiv.innerHTML = '<span class="text-blue-600 font-medium animate-pulse">Menghubungkan kamera... Arahkan ke QR Code pada boks</span>';
            }
            if (elements.btnToggleText) elements.btnToggleText.textContent = 'Menghubungkan...';

            const config = {
                fps: 15,
                qrbox: (viewfinderWidth, viewfinderHeight) => {
                    const minDimension = Math.min(viewfinderWidth, viewfinderHeight);
                    if (minDimension <= 0) return { width: 220, height: 220 };
                    const edge = Math.max(160, Math.floor(minDimension * 0.72));
                    return { width: edge, height: edge };
                },
                aspectRatio: 1.0,
            };

            // Determine camera target (device ID or facingMode environment fallback)
            const cameraTarget = currentCameraId ? currentCameraId : { facingMode: 'environment' };

            // Step 7: Start the video stream & scanner
            await html5QrCode.start(
                cameraTarget,
                config,
                onScanSuccess,
                (errorMessage) => {
                    // Ignore normal frame scan misses
                }
            );

            isScanning = true;
            hasScannedSuccess = false;

            // UI updates on active scanning
            if (elements.placeholder) elements.placeholder.classList.add('hidden');
            if (elements.overlay) elements.overlay.classList.remove('hidden');
            if (elements.statusDiv) {
                elements.statusDiv.innerHTML = '<span class="text-emerald-600 font-medium">Kamera aktif. Arahkan ke QR Code pada label boks...</span>';
            }
            if (elements.btnToggleText) elements.btnToggleText.textContent = 'Matikan Kamera';
            if (elements.btnToggle) {
                elements.btnToggle.classList.replace('bg-blue-600', 'bg-rose-600');
                elements.btnToggle.classList.replace('hover:bg-blue-700', 'hover:bg-rose-700');
            }

            // Refresh camera list with full labels if they were blank before permission
            if (!camerasLoaded || availableCameras.length === 0 || !availableCameras[0].label) {
                initCameras(true, false);
            }

            // Check torch capabilities
            try {
                if (html5QrCode.getRunningTrackCapabilities) {
                    const capabilities = html5QrCode.getRunningTrackCapabilities();
                    if (capabilities && capabilities.torch && elements.btnTorch) {
                        elements.btnTorch.classList.remove('hidden');
                    }
                }
            } catch (e) {
                // Torch not supported
            }
        } catch (err) {
            console.error('Failed to start camera:', err);
            isScanning = false;
            if (elements.placeholder) elements.placeholder.classList.remove('hidden');
            if (elements.overlay) elements.overlay.classList.add('hidden');
            if (elements.btnToggleText) elements.btnToggleText.textContent = 'Nyalakan Kamera';
            if (elements.btnToggle) {
                elements.btnToggle.classList.replace('bg-rose-600', 'bg-blue-600');
                elements.btnToggle.classList.replace('hover:bg-rose-700', 'hover:bg-blue-700');
            }
            if (elements.statusDiv) {
                elements.statusDiv.innerHTML = `
                    <div class="text-rose-600 font-medium flex items-center justify-center gap-1.5 flex-wrap">
                        <span>Gagal menyalakan kamera (${err.name || 'Izin kamera ditolak'}).</span>
                        <button id="btnRetryStart" type="button" class="underline font-bold text-blue-600 hover:text-blue-800">Coba Ulang</button>
                    </div>
                `;
                const btnRetry = document.getElementById('btnRetryStart');
                if (btnRetry) btnRetry.addEventListener('click', () => startScanner());
            }
        } finally {
            isStarting = false;
        }
    }

    /**
     * Stop the camera scanner cleanly
     */
    async function stopScanner() {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
                html5QrCode.clear();
            } catch (err) {
                console.warn('Failed to stop scanner cleanly:', err);
            }
            html5QrCode = null;
        }
        isScanning = false;
        isStarting = false;
        if (elements.placeholder) elements.placeholder.classList.remove('hidden');
        if (elements.overlay) elements.overlay.classList.add('hidden');
        if (elements.btnTorch) elements.btnTorch.classList.add('hidden');
        if (elements.btnToggleText) elements.btnToggleText.textContent = 'Nyalakan Kamera';
        if (elements.btnToggle) {
            elements.btnToggle.classList.replace('bg-rose-600', 'bg-blue-600');
            elements.btnToggle.classList.replace('hover:bg-rose-700', 'hover:bg-blue-700');
        }
        if (elements.statusDiv) elements.statusDiv.innerHTML = 'Kamera dinonaktifkan. Klik "Nyalakan Kamera" untuk memindai kembali.';
    }

    /**
     * Scan Success Handler (Redirect < 1s)
     */
    function onScanSuccess(decodedText) {
        if (hasScannedSuccess) return;
        hasScannedSuccess = true;

        playBeep();

        if (elements.statusDiv) {
            elements.statusDiv.innerHTML = `
                <div class="text-emerald-600 font-bold flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span>QR Code Terdeteksi! Mengalihkan ke berkas boks...</span>
                </div>
            `;
        }

        const targetUrl = resolveTargetUrl(decodedText);

        // Fast redirect in ~350ms (< 1 second)
        setTimeout(() => {
            if (html5QrCode && isScanning) {
                html5QrCode.stop().then(() => {
                    window.location.href = targetUrl;
                }).catch(() => {
                    window.location.href = targetUrl;
                });
            } else {
                window.location.href = targetUrl;
            }
        }, 350);
    }

    /**
     * Resolve target URL from decoded QR Code text
     */
    function resolveTargetUrl(text) {
        text = (text || '').trim();

        // 1. Matches URL or path containing /scan/box/{uuid}
        const scanBoxMatch = text.match(/\/scan\/box\/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i);
        if (scanBoxMatch) {
            return '/scan/box/' + scanBoxMatch[1];
        }

        // 2. Direct UUID pattern
        const uuidRegex = /([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/i;
        const match = text.match(uuidRegex);
        if (match) {
            return '/scan/box/' + match[1];
        }

        // 3. Fallback
        return text;
    }

    /**
     * Bind all interactive event listeners
     */
    function setupEventListeners() {
        // Toggle Camera (Nyalakan / Matikan)
        if (elements.btnToggle) {
            elements.btnToggle.onclick = () => {
                if (isScanning) {
                    stopScanner();
                } else {
                    startScanner();
                }
            };
        }

        // Dedicated Refresh Button
        if (elements.btnRefreshCameras) {
            elements.btnRefreshCameras.onclick = () => {
                initCameras(true, false);
            };
        }

        // Camera Dropdown Event Listeners:
        // Clicking, focusing, or interacting with the dropdown re-triggers camera detection if not loaded
        if (elements.cameraSelect) {
            const handleDropdownInteract = () => {
                if (!camerasLoaded || availableCameras.length === 0 || elements.cameraSelect.options.length <= 1) {
                    initCameras(true, false);
                }
            };

            elements.cameraSelect.addEventListener('click', handleDropdownInteract);
            elements.cameraSelect.addEventListener('focus', handleDropdownInteract);
            elements.cameraSelect.addEventListener('mousedown', handleDropdownInteract);

            elements.cameraSelect.addEventListener('change', () => {
                currentCameraId = elements.cameraSelect.value;
                if (isScanning) {
                    stopScanner().then(() => startScanner());
                }
            });
        }

        // Torch / Flashlight Toggle
        if (elements.btnTorch) {
            let torchOn = false;
            elements.btnTorch.onclick = async () => {
                if (!html5QrCode || !isScanning) return;
                try {
                    torchOn = !torchOn;
                    await html5QrCode.applyVideoConstraints({
                        advanced: [{ torch: torchOn }]
                    });
                    elements.btnTorch.classList.toggle('text-amber-500', torchOn);
                } catch (e) {
                    console.warn('Torch failed:', e);
                }
            };
        }

        // Image File QR Scanner
        if (elements.fileInput) {
            elements.fileInput.onchange = (e) => {
                if (e.target.files.length === 0) return;
                const imageFile = e.target.files[0];

                if (elements.statusDiv) {
                    elements.statusDiv.innerHTML = '<span class="text-blue-600 font-medium">Menganalisis gambar QR code...</span>';
                }

                const scanner = new Html5Qrcode('qr-reader');
                scanner.scanFile(imageFile, true)
                    .then(decodedText => {
                        onScanSuccess(decodedText);
                    })
                    .catch(err => {
                        if (elements.statusDiv) {
                            elements.statusDiv.innerHTML = '<span class="text-rose-600 font-medium">QR Code tidak terbaca pada gambar tersebut. Coba gambar lain.</span>';
                        }
                    });
            };
        }

        // Manual Input Submit
        if (elements.btnManual && elements.manualInput) {
            elements.btnManual.onclick = () => {
                const val = elements.manualInput.value.trim();
                if (!val) return;
                window.location.href = resolveTargetUrl(val);
            };

            elements.manualInput.onkeypress = (e) => {
                if (e.key === 'Enter') {
                    elements.btnManual.click();
                }
            };
        }
    }

    /**
     * Main Initializer
     */
    function initScannerApp() {
        cacheElements();
        if (!elements.container || !elements.cameraSelect) {
            return;
        }

        setupEventListeners();
        // AUTO-START CAMERA IMMEDIATELY
        startScanner();
    }

    // Auto-start on direct page load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScannerApp);
    } else {
        initScannerApp();
    }

    // Support Livewire SPA Navigation & Lifecycle events
    document.addEventListener('livewire:navigated', initScannerApp);
    document.addEventListener('livewire:initialized', initScannerApp);
    document.addEventListener('livewire:init', initScannerApp);
    document.addEventListener('livewire:navigating', () => {
        stopScanner();
    });

    // Support Alpine events
    document.addEventListener('alpine:initialized', initScannerApp);
    document.addEventListener('alpine:init', () => {
        setTimeout(initScannerApp, 50);
    });

    // Expose global controller for Alpine or manual triggers
    window.ArchiveQrScanner = {
        initCameras,
        startScanner,
        stopScanner,
        resolveTargetUrl,
        autoStart: startScanner,
    };

    // Dispatch custom ready event for Alpine x-init or custom hooks
    window.dispatchEvent(new CustomEvent('scanner:ready'));
})();
