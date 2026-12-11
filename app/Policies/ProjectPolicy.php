<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    public function view(User $user, Project $project): Response
    {
        return $this->owns($user, $project);
    }

    public function update(User $user, Project $project): Response
    {
        return $this->owns($user, $project);
    }

    public function delete(User $user, Project $project): Response
    {
        return $this->owns($user, $project);
    }

    /** Respond with 404 instead of 403 so other users' project IDs can't be discovered. */
    private function owns(User $user, Project $project): Response
    {
        return $project->owner()->is($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
