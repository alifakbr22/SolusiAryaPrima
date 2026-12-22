<?php

namespace App\Filament\Resources\Permissions\Pages;

use App\Filament\Resources\Permissions\PermissionResource;
use App\Support\RbacPermissions;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EditPermission extends EditRecord
{
    protected static string $resource = PermissionResource::class;

    /** @var list<string> */
    protected array $previousRoles = [];

    protected function beforeSave(): void
    {
        $this->previousRoles = $this->record->roles()->pluck('name')->values()->all();
    }

    protected function afterSave(): void
    {
        // Pastikan super_admin selalu memiliki seluruh permission
        $superAdminRole = Role::where('name', RbacPermissions::ROLE_SUPER_ADMIN)->where('guard_name', 'web')->first();
        if ($superAdminRole && ! $superAdminRole->hasPermissionTo($this->record->name)) {
            $superAdminRole->givePermissionTo($this->record->name);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $currentRoles = $this->record->fresh()->roles()->pluck('name')->values()->all();

        sort($this->previousRoles);
        sort($currentRoles);

        if ($this->previousRoles !== $currentRoles) {
            activity('rbac')
                ->causedBy(auth()->user())
                ->performedOn($this->record)
                ->event('permission_roles_updated')
                ->withProperties([
                    'permission' => $this->record->name,
                    'old_roles' => $this->previousRoles,
                    'new_roles' => $currentRoles,
                ])
                ->log("Role untuk permission {$this->record->name} diperbarui");
        }
    }
}
