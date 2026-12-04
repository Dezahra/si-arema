<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ArchiveReportController extends Controller
{
    /**
     * Display printable Daftar Pertelaan Arsip (DPA).
     */
    public function printDpa(Request $request): View
    {
        $status = (string) $request->query('status', 'inaktif');
        $year = $request->query('year');
        $division = $request->query('division');

        $query = ArchiveFile::query()->with(['box.divisionRelation']);

        if ($status === 'musnah') {
            $query->dueForDisposal();
            $reportTitle = 'DAFTAR PERTELAAN ARSIP USUL MUSNAH';
        } elseif ($status === 'aktif') {
            $query->active();
            $reportTitle = 'DAFTAR PERTELAAN ARSIP AKTIF';
        } elseif ($status === 'permanen') {
            $query->permanent();
            $reportTitle = 'DAFTAR PERTELAAN ARSIP PERMANEN';
        } elseif ($status === 'semua') {
            $reportTitle = 'DAFTAR PERTELAAN ARSIP INDUK';
        } else {
            $query->inactive();
            $reportTitle = 'DAFTAR PERTELAAN ARSIP INAKTIF';
        }

        if ($year) {
            $query->where('created_year', (int) $year);
        }

        if ($division) {
            $query->whereHas('box', fn ($q) => $q->where('division', $division));
        }

        $targetBox = null;
        if ($request->filled('box_id')) {
            $boxId = $request->query('box_id');
            $query->where('archive_box_id', $boxId);
            $targetBox = ArchiveBox::find($boxId);
            if ($targetBox) {
                $reportTitle = "DAFTAR PERTELAAN ARSIP BOKS {$targetBox->box_number}";
            }
        }

        if ($request->filled('ids')) {
            $ids = explode(',', (string) $request->query('ids'));
            $query->whereIn('id', $ids);
        }

        $files = $query->orderBy('created_year', 'asc')
            ->orderBy('archive_box_id', 'asc')
            ->orderBy('file_number', 'asc')
            ->get();

        $divisionTitle = $targetBox?->division ?? ($division ?: 'SEMUA BIDANG / UNIT PENGOLAH');
        $minYear = $files->min('created_year');
        $maxYear = $files->max('created_year');
        $periodTitle = ($minYear && $maxYear)
            ? ($minYear === $maxYear ? "TAHUN {$minYear}" : "TAHUN {$minYear} - {$maxYear}")
            : 'SEMUA TAHUN';

        $totalBoxes = $files->pluck('archive_box_id')->unique()->count();

        return view('reports.print-dpa', compact(
            'files',
            'reportTitle',
            'divisionTitle',
            'periodTitle',
            'status',
            'totalBoxes',
            'targetBox'
        ));
    }

    /**
     * Display printable Berita Acara Penilaian / Pemusnahan Arsip.
     */
    public function printBeritaAcara(Request $request): View
    {
        $type = (string) $request->query('type', 'pemusnahan');
        $year = $request->query('year');
        $division = $request->query('division');

        $query = ArchiveFile::query()->with(['box']);
        if ($year) {
            $query->where('created_year', (int) $year);
        }
        if ($division) {
            $query->whereHas('box', fn ($q) => $q->where('division', $division));
        }

        $totalFiles = $query->count();
        $totalBoxes = $query->pluck('archive_box_id')->unique()->count();
        $minYear = $query->min('created_year') ?: 2017;
        $maxYear = $query->max('created_year') ?: 2022;

        return view('reports.print-berita-acara', compact(
            'type',
            'year',
            'division',
            'totalFiles',
            'totalBoxes',
            'minYear',
            'maxYear'
        ));
    }
}
