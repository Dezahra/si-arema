<?php

namespace App\Services;

use App\Models\ArchiveBox;
use App\Models\ArchiveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BulkPdfArchiveService
{
    /**
     * Process multiple PDF files uploaded globally.
     * Expected filenames: BOKS-1_BERKAS-1.pdf, B1_F1.pdf, 1_1.pdf, or Box1_File1.pdf
     *
     * @param  array<int, string|UploadedFile>  $uploadedItems  Stored paths or UploadedFile instances
     * @return array{matched: int, failed: int, details: array<int, string>}
     */
    public function processGlobalUploads(array $uploadedItems): array
    {
        $matched = 0;
        $failed = 0;
        $details = [];

        foreach ($uploadedItems as $item) {
            $filePath = $item instanceof UploadedFile ? $item->getRealPath() : Storage::disk('local')->path($item);
            $origName = $item instanceof UploadedFile ? $item->getClientOriginalName() : basename((string) $item);

            if (strtolower(pathinfo($origName, PATHINFO_EXTENSION)) === 'zip') {
                $zipResult = $this->extractAndProcessZip($filePath);
                $matched += $zipResult['matched'];
                $failed += $zipResult['failed'];
                $details = array_merge($details, $zipResult['details']);

                continue;
            }

            $res = $this->matchAndStoreSinglePdf($filePath, $origName);
            if ($res['success']) {
                $matched++;
                $details[] = "✅ {$origName} -> Boks {$res['box']}, Berkas {$res['file']}";
            } else {
                $failed++;
                $details[] = "⚠️ {$origName}: {$res['message']}";
            }

            // Clean up temporary uploaded file
            if (! ($item instanceof UploadedFile) && Storage::disk('local')->exists($item)) {
                Storage::disk('local')->delete($item);
            }
        }

        return [
            'matched' => $matched,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    /**
     * Process multiple PDF files uploaded specifically for one ArchiveBox.
     * Filenames can be simply: 1.pdf, Berkas-1.pdf, SPM 00001.pdf
     *
     * @param  array<int, string|UploadedFile>  $uploadedItems
     * @return array{matched: int, failed: int, details: array<int, string>}
     */
    public function processBoxUploads(ArchiveBox $box, array $uploadedItems): array
    {
        $matched = 0;
        $failed = 0;
        $details = [];

        foreach ($uploadedItems as $item) {
            $filePath = $item instanceof UploadedFile ? $item->getRealPath() : Storage::disk('local')->path($item);
            $origName = $item instanceof UploadedFile ? $item->getClientOriginalName() : basename((string) $item);

            $fileNumber = $this->parseFileNumberOnly($origName);
            $targetFile = null;

            if ($fileNumber !== null) {
                $targetFile = ArchiveFile::where('archive_box_id', $box->id)
                    ->where('file_number', $fileNumber)
                    ->first();
            }

            // Fallback: search description by keywords in filename (e.g. SPM 00001)
            if (! $targetFile) {
                $cleanBase = pathinfo($origName, PATHINFO_FILENAME);
                $targetFile = ArchiveFile::where('archive_box_id', $box->id)
                    ->where('description', 'like', "%{$cleanBase}%")
                    ->first();
            }

            if ($targetFile) {
                $destinationName = "boks_{$box->box_number}_berkas_{$targetFile->file_number}_".time().'.pdf';
                $storedPath = "archive-files/{$box->id}/{$destinationName}";

                Storage::disk('local')->put($storedPath, file_get_contents($filePath));
                $targetFile->update(['file_path' => $storedPath]);

                $matched++;
                $details[] = "✅ {$origName} -> Berkas No. {$targetFile->file_number}";
            } else {
                $failed++;
                $details[] = "⚠️ {$origName}: Tidak cocok dengan nomor berkas di boks ini";
            }

            // Clean up temporary uploaded file
            if (! ($item instanceof UploadedFile) && Storage::disk('local')->exists($item)) {
                Storage::disk('local')->delete($item);
            }
        }

        return [
            'matched' => $matched,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    /**
     * Extract a ZIP archive and process each contained PDF.
     *
     * @return array{matched: int, failed: int, details: array<int, string>}
     */
    protected function extractAndProcessZip(string $zipPath): array
    {
        $matched = 0;
        $failed = 0;
        $details = [];

        $zip = new ZipArchive;
        if ($zip->open($zipPath) === true) {
            $tempDir = storage_path('app/temp-zip-'.uniqid());
            File::makeDirectory($tempDir, 0755, true, true);
            $zip->extractTo($tempDir);
            $zip->close();

            $files = File::allFiles($tempDir);
            foreach ($files as $file) {
                if (strtolower($file->getExtension()) === 'pdf') {
                    $res = $this->matchAndStoreSinglePdf($file->getRealPath(), $file->getFilename());
                    if ($res['success']) {
                        $matched++;
                        $details[] = "✅ {$file->getFilename()} -> Boks {$res['box']}, Berkas {$res['file']}";
                    } else {
                        $failed++;
                        $details[] = "⚠️ {$file->getFilename()}: {$res['message']}";
                    }
                }
            }

            File::deleteDirectory($tempDir);
        }

        return [
            'matched' => $matched,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    /**
     * Parse and match a single PDF filename to box and file numbers.
     *
     * @return array{success: bool, box?: string, file?: int, message?: string}
     */
    protected function matchAndStoreSinglePdf(string $filePath, string $filename): array
    {
        $parsed = $this->parseBoxAndFileNumber($filename);
        if (! $parsed) {
            return [
                'success' => false,
                'message' => 'Format nama file harus: BOKS-1_BERKAS-1.pdf atau 1_1.pdf',
            ];
        }

        $boxNumber = $parsed['box'];
        $fileNumber = $parsed['file'];

        // Find box
        $box = ArchiveBox::where('box_number', $boxNumber)->first();
        if (! $box) {
            return [
                'success' => false,
                'message' => "Boks nomor '{$boxNumber}' tidak ditemukan di database",
            ];
        }

        // Find file
        $archiveFile = ArchiveFile::where('archive_box_id', $box->id)
            ->where('file_number', $fileNumber)
            ->first();

        if (! $archiveFile) {
            return [
                'success' => false,
                'message' => "Berkas nomor {$fileNumber} tidak ditemukan di Boks {$boxNumber}",
            ];
        }

        $destinationName = "boks_{$boxNumber}_berkas_{$fileNumber}_".time().'.pdf';
        $storedPath = "archive-files/{$box->id}/{$destinationName}";

        Storage::disk('local')->put($storedPath, file_get_contents($filePath));
        $archiveFile->update(['file_path' => $storedPath]);

        return [
            'success' => true,
            'box' => $boxNumber,
            'file' => $fileNumber,
        ];
    }

    /**
     * Parse box and file numbers from filename string.
     * Matches:
     * - BOKS-1_BERKAS-15.pdf
     * - Boks 1 - Berkas 15.pdf
     * - B1_F15.pdf
     * - 1_15.pdf
     *
     * @return array{box: string, file: int}|null
     */
    public function parseBoxAndFileNumber(string $filename): ?array
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);

        // Pattern 1: BOKS-1_BERKAS-15 or BOKS 1 BERKAS 15
        if (preg_match('/(?:boks|box|b)?\s*[-_]?\s*([a-zA-Z0-9]+)\s*[-_]\s*(?:berkas|file|f)?\s*[-_]?\s*(\d+)/i', $base, $m)) {
            return [
                'box' => trim($m[1]),
                'file' => (int) $m[2],
            ];
        }

        // Pattern 2: 1-15 or 1_15
        if (preg_match('/^([a-zA-Z0-9]+)[-_](\d+)$/', $base, $m)) {
            return [
                'box' => trim($m[1]),
                'file' => (int) $m[2],
            ];
        }

        return null;
    }

    /**
     * Parse single file number from filename string.
     * Matches: 15.pdf, Berkas-15.pdf, Berkas 15.pdf
     */
    public function parseFileNumberOnly(string $filename): ?int
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);

        if (preg_match('/(?:berkas|file|f)?\s*[-_]?\s*(\d+)$/i', $base, $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
