<?php

namespace App\Support;

use App\Models\Problem;
use App\Models\ProblemAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProblemAttachmentStore
{
    /**
     * Store an uploaded image or video for one of the problem sections.
     */
    public static function store(
        Problem $problem,
        UploadedFile $file,
        string $section,
        ?User $uploader = null
    ): ProblemAttachment {
        // Record the upload before encoding, so a slow or killed encode can never
        // leave a stored file without its database row.
        $attachment = $problem->attachments()->create([
            'section' => $section,
            'path' => $file->store('problems/'.$problem->getKey(), 'public'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size' => (int) ($file->getSize() ?: 0),
            'uploaded_by' => $uploader?->getKey(),
        ]);

        if ($optimized = MediaCompressor::compress('public', $attachment->path, $attachment->mime_type)) {
            $attachment->forceFill([
                'path' => $optimized['path'],
                'mime_type' => $optimized['mime_type'],
                'size' => $optimized['size'],
                'original_name' => MediaCompressor::withExtension($attachment->original_name, $optimized['path']),
            ])->save();
        }

        return $attachment;
    }

    /**
     * Delete the stored file and its database record.
     */
    public static function delete(ProblemAttachment $attachment): void
    {
        if ($attachment->path !== null && $attachment->path !== '') {
            Storage::disk('public')->delete($attachment->path);
        }

        $attachment->delete();
    }
}
