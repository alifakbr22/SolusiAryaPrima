<?php

namespace App\Policies;

use App\Models\User;
use App\Support\RbacPermissions;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModulePolicy
{
    abstract protected function module(): string;

    protected function can(User $user, string $permission): bool
    {
        return (bool) $user->is_active && $user->can($permission);
    }

    public function viewAny(User $user): bool
    {
        return $this->can($user, "view_{$this->module()}");
    }

    public function view(User $user, Model $record): bool
    {
        return $this->can($user, "view_{$this->module()}");
    }

    public function create(User $user): bool
    {
        return $this->can($user, "create_{$this->module()}");
    }

    public function update(User $user, Model $record): bool
    {
        return $this->can($user, "edit_{$this->module()}");
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->can($user, "delete_{$this->module()}");
    }

    public function deleteAny(User $user): bool
    {
        return $this->can($user, "delete_{$this->module()}");
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->can($user, "delete_{$this->module()}");
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->can($user, "delete_{$this->module()}");
    }

    public function isProtectedSuperAdminRole(?string $roleName): bool
    {
        return in_array($roleName, RbacPermissions::protectedRoles(), true);
    }
}
