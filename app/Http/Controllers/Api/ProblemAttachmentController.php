<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Models\ProblemAttachment;
use App\Support\AttachmentStream;
use App\Support\ProblemAttachmentStore;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProblemAttachmentController extends Controller
{
    /**
     * Stream a signed attachment link inline, with range support for video playback.
     */
    public function stream(Problem $problem, ProblemAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->problem_id === $problem->getKey(), 404);

        return AttachmentStream::response($attachment->path, $attachment->mime_type);
    }

    /**
     * Delete an attachment and its stored file.
     */
    public function destroy(Problem $problem, ProblemAttachment $attachment): JsonResponse
    {
        abort_unless($attachment->problem_id === $problem->getKey(), 404);

        ProblemAttachmentStore::delete($attachment);

        return response()->json(null, 204);
    }
}
