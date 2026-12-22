<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SettingPolicy extends BaseModulePolicy
{
    protected function module(): string
    {
        return 'settings';
    }

    public function create(User $user): bool
    {
        return Setting::count() === 0 && $this->can($user, 'edit_settings');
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
