<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ArchiveBoxController extends Controller
{
    /**
     * Display the printable box label (16cm x 8cm).
     */
    public function printLabel(string $uuid): View
    {
        $box = ArchiveBox::where('uuid', $uuid)
            ->with('files')
            ->firstOrFail();

        $minFileNumber = $box->files->min('file_number') ?? '-';
        $maxFileNumber = $box->files->max('file_number') ?? '-';

        $scanUrl = route('archive-boxes.scan', $box->uuid);
        $qrCode = QrCode::size(58)->margin(0)->generate($scanUrl);

        return view('print-label', compact('box', 'minFileNumber', 'maxFileNumber', 'qrCode'));
    }

    /**
     * Display printable box labels in bulk (multiple 16cm x 8cm labels).
     */
    public function printBulkLabels(Request $request): View
    {
        $rawIds = (string) $request->query('ids', '');
        $ids = array_filter(array_map('trim', explode(',', $rawIds)));

        $boxes = ArchiveBox::whereIn('id', $ids)
            ->orWhereIn('uuid', $ids)
            ->with(['files', 'divisionRelation'])
            ->orderBy('year', 'desc')
            ->orderByRaw('CAST(box_number AS UNSIGNED) ASC, box_number ASC')
            ->get();

        $labelsData = $boxes->map(function ($box) {
            $minFileNumber = $box->files->min('file_number') ?? '-';
            $maxFileNumber = $box->files->max('file_number') ?? '-';
            $scanUrl = route('archive-boxes.scan', $box->uuid);
            $qrCode = QrCode::size(58)->margin(0)->generate($scanUrl);

            return [
                'box' => $box,
                'minFileNumber' => $minFileNumber,
                'maxFileNumber' => $maxFileNumber,
                'qrCode' => $qrCode,
            ];
        });

        return view('print-bulk-labels', compact('labelsData'));
    }

    /**
     * Display the public scan page for an archive box.
     */
    public function scan(string $uuid): View
    {
        $box = ArchiveBox::where('uuid', $uuid)
            ->with(['files' => fn ($query) => $query->orderBy('file_number', 'asc')])
            ->firstOrFail();

        return view('scan-box', compact('box'));
    }
}
