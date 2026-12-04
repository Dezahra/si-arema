<?php

use App\Http\Controllers\ArchiveBoxController;
use App\Http\Controllers\ArchiveFileController;
use App\Http\Controllers\ArchiveReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/archive-boxes/print-bulk-labels', [ArchiveBoxController::class, 'printBulkLabels'])
        ->name('archive-boxes.print-bulk-labels');

    Route::get('/archive-boxes/{uuid}/print-label', [ArchiveBoxController::class, 'printLabel'])
        ->name('archive-boxes.print-label');

    Route::get('/scan/box/{uuid}', [ArchiveBoxController::class, 'scan'])
        ->name('archive-boxes.scan');

    Route::get('/archive-reports/dpa', [ArchiveReportController::class, 'printDpa'])
        ->name('archive-reports.print-dpa');

    Route::get('/archive-reports/berita-acara', [ArchiveReportController::class, 'printBeritaAcara'])
        ->name('archive-reports.print-berita-acara');

    Route::get('/archive-files/{archiveFile}/pdf', [ArchiveFileController::class, 'download'])
        ->name('archive-files.download-pdf');
});

Route::redirect('/admin/scan-qr-page', '/admin/scan-qr-code');
