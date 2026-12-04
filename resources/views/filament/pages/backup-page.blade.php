<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Info & Action Card -->
        <div class="p-6 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
            <div class="flex items-start gap-4">
                <div class="p-3 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-2xl shrink-0">
                    <x-heroicon-o-shield-check class="w-8 h-8" />
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white">Pencadangan Mandiri (Full Backup)</h2>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-xl">
                        Mengekspor seluruh skema dan rekaman database MySQL serta mengompresi seluruh file scan PDF boks arsip ke dalam satu file berkas ZIP portabel yang aman dan siap diunduh.
                    </p>
                </div>
            </div>

            <button
                type="button"
                wire:click="createBackup"
                wire:loading.attr="disabled"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white font-semibold rounded-xl text-sm transition shadow-sm shrink-0 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <x-heroicon-o-arrow-down-tray wire:loading.remove wire:target="createBackup" class="w-5 h-5" />
                <svg wire:loading wire:target="createBackup" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span wire:loading.remove wire:target="createBackup">Mulai Cadangkan Data</span>
                <span wire:loading wire:target="createBackup">Memproses Backup...</span>
            </button>
        </div>

        <!-- History Backups Table Card -->
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-folder-arrow-down class="w-5 h-5 text-gray-500" />
                    Daftar Arsip Cadangan Tersimpan di Server
                </h3>
                <span class="text-xs px-2.5 py-1 bg-gray-100 dark:bg-gray-800 rounded-lg text-gray-600 dark:text-gray-400 font-medium">
                    {{ count($this->backups) }} Berkas Tersedia
                </span>
            </div>

            @if (count($this->backups) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-800">
                            <tr>
                                <th class="py-3 px-4">Nama Berkas ZIP</th>
                                <th class="py-3 px-4">Ukuran File</th>
                                <th class="py-3 px-4">Tanggal & Waktu Dibuat</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-800 dark:text-gray-200">
                            @foreach ($this->backups as $backup)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition">
                                    <td class="py-3.5 px-4 font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                        <x-heroicon-o-archive-box class="w-4 h-4 text-amber-500 shrink-0" />
                                        {{ $backup['name'] }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs font-medium">
                                            {{ $backup['size'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-gray-500 dark:text-gray-400 text-xs sm:text-sm">
                                        {{ $backup['date'] }} WIB
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                wire:click="downloadBackup('{{ $backup['name'] }}')"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-900/60 rounded-lg text-xs font-semibold transition"
                                                title="Unduh file ZIP ke komputer"
                                            >
                                                <x-heroicon-o-arrow-down-tray class="w-3.5 h-3.5" />
                                                Unduh
                                            </button>

                                            <button
                                                type="button"
                                                wire:click="deleteBackup('{{ $backup['name'] }}')"
                                                wire:confirm="Yakin ingin menghapus berkas cadangan ini dari server?"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-400 dark:hover:bg-red-900/60 rounded-lg text-xs font-semibold transition"
                                                title="Hapus dari penyimpanan server"
                                            >
                                                <x-heroicon-o-trash class="w-3.5 h-3.5" />
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center text-gray-400 dark:text-gray-500 space-y-2">
                    <x-heroicon-o-circle-stack class="w-12 h-12 mx-auto stroke-1" />
                    <p class="font-semibold text-sm text-gray-600 dark:text-gray-400">Belum ada riwayat berkas cadangan</p>
                    <p class="text-xs">Klik tombol "Mulai Cadangkan Data" di atas untuk membuat cadangan pertama Anda.</p>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
