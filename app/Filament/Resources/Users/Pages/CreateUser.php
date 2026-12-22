<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = $this->record->getRoleNames()->values()->all();

        activity('rbac')
            ->causedBy(auth()->user())
            ->performedOn($this->record)
            ->event('roles_assigned')
            ->withProperties([
                'roles' => $roles,
            ])
            ->log('Role ditetapkan kepada pengguna baru');
    }
}
