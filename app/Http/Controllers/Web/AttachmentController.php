<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tasks\AttachFileAction;
use App\Actions\Tasks\DeleteAttachmentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Upload, download and delete task attachments.
 */
class AttachmentController extends Controller
{
    /**
     * Attach an uploaded file to a task.
     */
    public function store(StoreAttachmentRequest $request, Task $task, AttachFileAction $attachFile): RedirectResponse
    {
        $attachFile->execute($task, $request->user(), $request->file('file'));

        return back();
    }

    /**
     * Delete an attachment record and its stored file.
     */
    public function destroy(Request $request, Attachment $attachment, DeleteAttachmentAction $deleteAttachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        $deleteAttachment->execute($attachment, $request->user());

        return back();
    }

    /**
     * Stream a private attachment through its signed URL.
     *
     * The `signed` middleware validates the temporary signature, so this
     * route intentionally has no auth middleware: the URL itself is the
     * capability handed to the web UI and the mobile client.
     */
    public function download(Attachment $attachment): StreamedResponse
    {
        $disk = Storage::disk($attachment->disk);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->name);
    }
}
