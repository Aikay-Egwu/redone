<?php

namespace App\Http\Controllers\Web;

use App\Actions\Tasks\AddCommentAction;
use App\Actions\Tasks\DeleteCommentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Task discussion endpoints used by the detail sheet.
 */
class CommentController extends Controller
{
    /**
     * Post a comment, optionally with @mentions and one attachment.
     */
    public function store(StoreCommentRequest $request, Task $task, AddCommentAction $addComment): RedirectResponse
    {
        $addComment->execute($task, $request->user(), $request->validated(), $request->file('file'));

        return back();
    }

    /**
     * Remove a comment together with the files uploaded with it.
     */
    public function destroy(Request $request, Comment $comment, DeleteCommentAction $deleteComment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $deleteComment->execute($comment, $request->user());

        return back();
    }
}
