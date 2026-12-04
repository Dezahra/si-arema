<?php

namespace App\Http\Controllers;

use App\Models\ArchiveFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArchiveFileController extends Controller
{
    /**
     * Serve an archive file PDF only to authenticated and authorized users.
     */
    public function download(ArchiveFile $archiveFile): BinaryFileResponse
    {
        Gate::authorize('view', $archiveFile);

        $path = $archiveFile->file_path;

        if (empty($path)) {
            abort(404, 'Berkas PDF tidak tersedia.');
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return response()->file(Storage::disk($disk)->path($path), [
                    'Content-Type' => 'application/pdf',
                ]);
            }
        }

        abort(404, 'Berkas PDF tidak ditemukan di server.');
    }
}
