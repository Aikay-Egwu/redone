<?php

namespace App\Actions\Tasks;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores an uploaded file on the configured attachments disk and links it to
 * a task or a comment.
 */
class AttachFileAction
{
    public function execute(Task|Comment $attachable, User $actor, UploadedFile $file): Attachment
    {
        $disk = (string) config('filesystems.attachments_disk', 'local');
        $extension = $file->getClientOriginalExtension() ?: $file->extension();
        $directory = 'attachments/'.Str::plural(Str::kebab(class_basename($attachable))).'/'.$attachable->getKey();
        $filename = (string) Str::uuid().($extension !== '' ? '.'.$extension : '');

        $path = (string) $file->storeAs($directory, $filename, $disk);

        if ($path === '') {
            throw new RuntimeException('The attachment could not be stored.');
        }

        /** @var Attachment $attachment */
        $attachment = $attachable->attachments()->create([
            'user_id' => $actor->id,
            'disk' => $disk,
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ]);

        $task = $attachable instanceof Task
            ? $attachable
            : ($attachable->commentable instanceof Task ? $attachable->commentable : null);

        if ($task !== null) {
            TaskActivity::record($task, $actor, 'attachment_added', null, null, $attachment->name);
        }

        return $attachment;
    }
}
