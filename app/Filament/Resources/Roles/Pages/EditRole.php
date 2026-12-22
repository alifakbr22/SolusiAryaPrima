<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\RbacPermissions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var list<string> */
    protected array $selectedPermissions = [];

    /** @var list<string> */
    protected array $previousPermissions = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (Role $record): void {
                    activity('rbac')
                        ->causedBy(auth()->user())
                        ->event('role_deleted')
                        ->withProperties([
                            'role' => $record->name,
                            'permissions' => $record->permissions()->pluck('name')->values()->all(),
                        ])
                        ->log("Role {$record->name} dihapus");
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;
        $assigned = $role->permissions()->pluck('name')->all();

        $groups = [];
        foreach (RbacPermissions::grouped() as $groupKey => $group) {
            $groupNames = array_keys($group['permissions']);
            $groups[$groupKey] = array_values(array_intersect($groupNames, $assigned));
        }

        $data['permission_groups'] = $groups;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;
        $this->previousPermissions = $role->permissions()->pluck('name')->values()->all();
        $this->selectedPermissions = $this->extractPermissions($data);

        unset($data['permission_groups']);

        if (in_array($role->name, RbacPermissions::protectedRoles(), true)) {
            $data['name'] = $role->name;
        }

        $data['guard_name'] = 'web';

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Role {
            /** @var Role $record */
            $record->update($data);

            $validPermissions = Permission::whereIn('name', $this->selectedPermissions)
                ->where('guard_name', 'web')
                ->pluck('name')
                ->all();

            // Pastikan super_admin selalu memiliki seluruh permission
            if ($record->name === RbacPermissions::ROLE_SUPER_ADMIN) {
                $validPermissions = Permission::where('guard_name', 'web')->pluck('name')->all();
            }

            $record->syncPermissions($validPermissions);

            return $record;
        });
    }

    protected function afterSave(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $currentPermissions = $this->record->fresh()->permissions()->pluck('name')->values()->all();

        sort($this->previousPermissions);
        sort($currentPermissions);

        if ($this->previousPermissions !== $currentPermissions) {
            $added = array_values(array_diff($currentPermissions, $this->previousPermissions));
            $removed = array_values(array_diff($this->previousPermissions, $currentPermissions));

            activity('rbac')
                ->causedBy(auth()->user())
                ->performedOn($this->record)
                ->event('role_permissions_updated')
                ->withProperties([
                    'role' => $this->record->name,
                    'added' => $added,
                    'removed' => $removed,
                ])
                ->log("Permission role {$this->record->name} diperbarui");
        }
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
