<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\AddCommentAction;
use App\Actions\Tasks\DeleteCommentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Task;
use App\Support\Tasks\TaskDetailBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CommentApiController extends Controller
{
    /**
     * List a task's comments, oldest first.
     */
    public function index(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $comments = $task->comments()
            ->with(['user:id,name,email', 'mentionedUsers:id,name,email', 'attachments'])
            ->oldest()
            ->get();

        return response()->json([
            'data' => $comments
                ->map(fn (Comment $comment): array => TaskDetailBuilder::commentPayload($comment))
                ->all(),
        ]);
    }

    /**
     * Post a comment with optional mentions and one attachment.
     */
    public function store(StoreCommentRequest $request, Task $task, AddCommentAction $addComment): JsonResponse
    {
        $comment = $addComment->execute($task, $request->user(), $request->validated(), $request->file('file'));

        $comment->load(['user:id,name,email', 'mentionedUsers:id,name,email', 'attachments']);

        return response()->json(['data' => TaskDetailBuilder::commentPayload($comment)], 201);
    }

    /**
     * Delete a comment (authors, task creator or project admin).
     */
    public function destroy(Request $request, Comment $comment, DeleteCommentAction $deleteComment): Response
    {
        $this->authorize('delete', $comment);

        $deleteComment->execute($comment, $request->user());

        return response()->noContent();
    }
}
