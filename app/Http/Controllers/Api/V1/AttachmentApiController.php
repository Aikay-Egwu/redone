<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\AttachFileAction;
use App\Actions\Tasks\DeleteAttachmentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Task;
use App\Support\Tasks\TaskDetailBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AttachmentApiController extends Controller
{
    /**
     * Upload a file to a task; the response carries a signed download URL
     * that the mobile client can open without extra credentials.
     */
    public function store(StoreAttachmentRequest $request, Task $task, AttachFileAction $attachFile): JsonResponse
    {
        $attachment = $attachFile->execute($task, $request->user(), $request->file('file'));
        $attachment->load('user:id,name,email');

        return response()->json(['data' => TaskDetailBuilder::attachmentPayload($attachment)], 201);
    }

    /**
     * Delete an attachment record and its stored file.
     */
    public function destroy(Request $request, Attachment $attachment, DeleteAttachmentAction $deleteAttachment): Response
    {
        $this->authorize('delete', $attachment);

        $deleteAttachment->execute($attachment, $request->user());

        return response()->noContent();
    }
}
