<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @var list<string> */
    protected array $selectedPermissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedPermissions = $this->extractPermissions($data);
        unset($data['permission_groups']);

        $data['guard_name'] = 'web';

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Role {
            /** @var Role $role */
            $role = Role::create($data);
            $validPermissions = Permission::whereIn('name', $this->selectedPermissions)
                ->where('guard_name', 'web')
                ->pluck('name')
                ->all();

            $role->syncPermissions($validPermissions);

            return $role;
        });
    }

    protected function afterCreate(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        activity('rbac')
            ->causedBy(auth()->user())
            ->performedOn($this->record)
            ->event('role_created')
            ->withProperties([
                'role' => $this->record->name,
                'permissions' => $this->record->permissions()->pluck('name')->values()->all(),
            ])
            ->log("Role {$this->record->name} dibuat");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function extractPermissions(array $data): array
    {
        $groups = $data['permission_groups'] ?? [];
        $names = [];

        foreach ($groups as $items) {
            if (is_array($items)) {
                foreach ($items as $name) {
                    if (is_string($name) && $name !== '') {
                        $names[] = $name;
                    }
                }
            }
        }

        return array_values(array_unique($names));
    }
}
