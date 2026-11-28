<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Support\AttachmentStream;
use App\Support\ProjectAttachmentStore;
use App\Support\ProjectWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectAttachmentController extends Controller
{
    /**
     * Stream a signed attachment link inline, with range support for video playback.
     */
    public function stream(Project $project, ProjectAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->project_id === $project->getKey(), 404);

        return AttachmentStream::response($attachment->path, $attachment->mime_type);
    }

    /**
     * Upload one or more attachments for the project.
     */
    public function store(Request $request, Project $project, ProjectWriter $writer): JsonResponse
    {
        $this->authorizeView($request, $project);

        $request->validate([
            'attachments' => ['required', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf,mp4,webm,ogv,mov', 'max:51200'],
        ], [
            'attachments.required' => 'Choose at least one image, video or PDF to upload.',
            'attachments.max' => 'You may upload at most 10 attachments at once.',
            'attachments.*.mimes' => 'Each attachment must be an image, a video (MP4, WebM, OGG, MOV) or a PDF.',
            'attachments.*.max' => 'Each attachment may not be larger than 50 MB.',
        ]);

        $stored = [];

        foreach ((array) $request->file('attachments', []) as $file) {
            $attachment = $writer->storeAttachment($project, $file, $request->user());

            $stored[] = [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'url' => $attachment->signedStreamUrl(),
            ];
        }

        return response()->json([
            'message' => count($stored).' '.Str::plural('attachment', count($stored)).' uploaded.',
            'data' => $stored,
        ], 201);
    }

    /**
     * Delete an attachment and its stored file.
     */
    public function destroy(Request $request, Project $project, ProjectAttachment $attachment): JsonResponse
    {
        $this->authorizeView($request, $project);
        abort_unless($attachment->project_id === $project->getKey(), 404);

        $name = $attachment->original_name;

        ProjectAttachmentStore::delete($attachment);

        $project->recordActivity('attachment_deleted', 'Attachment "'.$name.'" deleted', ['attachment' => $name]);

        return response()->json(null, 204);
    }

    /**
     * Abort unless the employee may open the project.
     */
    private function authorizeView(Request $request, Project $project): void
    {
        abort_unless(
            $project->canBeViewedBy($request->user()),
            403,
            'You do not have access to this project.'
        );
    }
}
