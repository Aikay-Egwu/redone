<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Authorisation rules for tasks.
 */
class TaskPolicy
{
    /**
     * Creators, assignees and members of the owning project may view a task.
     */
    public function view(User $user, Task $task): bool
    {
        if ($task->created_by === $user->id) {
            return true;
        }

        if ($task->assignees()->where('users.id', $user->id)->exists()) {
            return true;
        }

        return $task->project !== null && $user->can('view', $task->project);
    }

    /**
     * Anyone who can see the task may edit it (status, checklist, assignees).
     */
    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * Deletion is restricted to the creator or a project admin.
     */
    public function delete(User $user, Task $task): bool
    {
        if ($task->created_by === $user->id) {
            return true;
        }

        return $task->project !== null && $user->can('update', $task->project);
    }
}
