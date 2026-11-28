<?php

namespace App\Support;

use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProjectAttachmentStore
{
    /**
     * Store an uploaded file for the project and record it.
     */
    public static function store(Project $project, UploadedFile $file, ?User $uploader = null): ProjectAttachment
    {
        // Record the upload before encoding, so a slow or killed encode can never
        // leave a stored file without its database row.
        $attachment = $project->attachments()->create([
            'path' => $file->store('projects/'.$project->getKey(), 'public'),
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
    public static function delete(ProjectAttachment $attachment): void
    {
        if ($attachment->path !== null && $attachment->path !== '') {
            Storage::disk('public')->delete($attachment->path);
        }

        $attachment->delete();
    }
}
