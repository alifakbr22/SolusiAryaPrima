<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->can('view_activity_logs');
    }

    public function view(User $user, Model $record): bool
    {
        return (bool) $user->is_active && $user->can('view_activity_logs');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
