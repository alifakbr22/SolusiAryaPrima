<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class RolePolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'roles';
    }

    public function delete(User $user, Model $record): bool
    {
        if (! $record instanceof Role) {
            return false;
        }

        if ($this->isProtectedSuperAdminRole($record->name)) {
            return false;
        }

        if ($record->users()->exists()) {
            return false;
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
