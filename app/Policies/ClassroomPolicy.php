<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function manage(User $user, Classroom $classroom): bool
    {
        return $classroom->user_id === $user->id;
    }
}
