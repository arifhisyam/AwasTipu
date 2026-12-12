<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportEvidence;
use App\Services\ReportService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /api/admin/evidences/{evidence} — streams an evidence image from the private
 * disk. Only reachable behind auth:sanctum + can:admin; there is no public URL.
 */
class EvidenceController extends Controller
{
    public function show(ReportEvidence $evidence): StreamedResponse
    {
        $disk = Storage::disk(ReportService::DISK);

        abort_unless($disk->exists($evidence->file_path), 404);

        return $disk->response($evidence->file_path, 'bukti-'.$evidence->id, [
            'Content-Type' => $evidence->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
