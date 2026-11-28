<?php

namespace App\Http\Controllers;

use App\Models\Problem;
use App\Models\ProblemAttachment;
use App\Support\AttachmentStream;
use App\Support\ProblemAttachmentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProblemAttachmentController extends Controller
{
    /**
     * Stream an attachment inline so images render and videos can be played.
     */
    public function stream(Request $request, Problem $problem, ProblemAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->problem_id === $problem->getKey(), 404);

        return AttachmentStream::response($attachment->path, $attachment->mime_type);
    }

    /**
     * Delete an attachment and its stored file.
     */
    public function destroy(Request $request, Problem $problem, ProblemAttachment $attachment): RedirectResponse
    {
        abort_unless($attachment->problem_id === $problem->getKey(), 404);

        $name = $attachment->original_name;

        ProblemAttachmentStore::delete($attachment);

        return back()->with('success', 'The attachment "'.$name.'" was deleted.');
    }
}
