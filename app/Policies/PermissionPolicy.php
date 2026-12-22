<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->can('view_permissions');
    }

    public function view(User $user, Model $record): bool
    {
        return (bool) $user->is_active && $user->can('view_permissions');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return (bool) $user->is_active && $user->can('manage_permissions');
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
