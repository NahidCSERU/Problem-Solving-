<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentStream
{
    /**
     * Build an inline file response that supports range requests for video playback.
     */
    public static function response(?string $path, ?string $mimeType = null): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        abort_unless(filled($path) && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $mimeType ?: ($disk->mimeType($path) ?: 'application/octet-stream'),
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
