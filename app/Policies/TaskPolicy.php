<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * A user can view their own tasks. (The index itself is scoped by query;
     * this guards any single-task access.)
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Only the owner may view a task. Legacy unassigned tasks (user_id null)
     * belong to nobody, so no user can view them.
     */
    public function view(User $user, Task $task): bool
    {
        return (int) $task->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Task $task): bool
    {
        return (int) $task->user_id === (int) $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        return (int) $task->user_id === (int) $user->id;
    }
}
