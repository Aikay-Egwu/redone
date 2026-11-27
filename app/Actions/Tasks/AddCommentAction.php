<?php

namespace App\Actions\Tasks;

use App\Models\Comment;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Notifications\MentionNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Posts a comment, links its @mentions, alerts the mentioned teammates and
 * records the discussion in the task audit trail.
 */
class AddCommentAction
{
    public function __construct(
        private readonly AttachFileAction $attachFile,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Task $task, User $actor, array $data, ?UploadedFile $file = null): Comment
    {
        return DB::transaction(function () use ($task, $actor, $data, $file): Comment {
            $comment = $task->comments()->create([
                'user_id' => $actor->id,
                'parent_id' => $data['parent_id'] ?? null,
                'body' => $data['body'],
            ]);

            $mentions = $data['mentioned_user_ids'] ?? [];

            $mentionedIds = collect(is_array($mentions) ? $mentions : [])
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->reject(fn (int $id): bool => $id === $actor->id)
                ->values();

            $comment->mentionedUsers()->sync($mentionedIds);

            if ($file !== null) {
                $this->attachFile->execute($comment, $actor, $file);
            }

            TaskActivity::record($task, $actor, 'commented', null, null, $comment->body);

            if ($mentionedIds->isNotEmpty()) {
                $recipients = User::query()->whereKey($mentionedIds)->get();
                Notification::send($recipients, new MentionNotification($comment));
            }

            return $comment;
        });
    }
}
