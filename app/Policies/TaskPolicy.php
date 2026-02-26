<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Models\Project;

class TaskPolicy
{
    public function create(User $user)
    {
        return true;
    }

    public function view(User $user, Task $task)
    {
        return (int) $task->project->user_id === (int) $user->id;
    }

    public function update(User $user, Task $task)
    {
        return optional($task->project)->user_id === $user->id;
    }

    public function delete(User $user, Task $task)
    {
        return (int) $task->project->user_id === (int) $user->id;
    }
}
