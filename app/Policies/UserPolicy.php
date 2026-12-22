<?php

namespace App\Policies;

use App\Models\User;
use App\Support\RbacPermissions;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'users';
    }

    public function delete(User $user, Model $record): bool
    {
        if (! $record instanceof User) {
            return false;
        }

        if ($user->is($record)) {
            return false;
        }

        if ($record->hasRole(RbacPermissions::ROLE_SUPER_ADMIN)) {
            $superAdminCount = User::role(RbacPermissions::ROLE_SUPER_ADMIN)->count();
            if ($superAdminCount <= 1) {
                return false;
            }
        }

        return parent::delete($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $this->delete($user, $record);
    }
}
