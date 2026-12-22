<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\RbacPermissions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $previousRoles = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        /** @var User $record */
        $record = $this->record;
        $this->previousRoles = $record->getRoleNames()->values()->all();

        $incomingRoleIds = $this->data['roles'] ?? [];
        $incomingRoleNames = Role::whereIn('id', $incomingRoleIds)->pluck('name')->all();
        $incomingActive = (bool) ($this->data['is_active'] ?? $record->is_active);

        // Cegah menonaktifkan akun sendiri
        if (auth()->user()?->is($record) && ! $incomingActive) {
            Notification::make()
                ->danger()
                ->title('Aksi ditolak')
                ->body('Anda tidak dapat menonaktifkan akun Anda sendiri.')
                ->send();

            throw ValidationException::withMessages([
                'data.is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        // Cegah mencabut role super_admin dari super_admin terakhir
        $hadSuperAdmin = in_array(RbacPermissions::ROLE_SUPER_ADMIN, $this->previousRoles, true);
        $keepsSuperAdmin = in_array(RbacPermissions::ROLE_SUPER_ADMIN, $incomingRoleNames, true);

        if ($hadSuperAdmin && (! $keepsSuperAdmin || ! $incomingActive)) {
            $otherActiveSuperAdmins = User::role(RbacPermissions::ROLE_SUPER_ADMIN)
                ->where('id', '!=', $record->id)
                ->where('is_active', true)
                ->count();

            if ($otherActiveSuperAdmins === 0) {
                Notification::make()
                    ->danger()
                    ->title('Aksi ditolak')
                    ->body('Sistem harus memiliki minimal satu Super Admin aktif.')
                    ->send();

                throw ValidationException::withMessages([
                    'data.roles' => 'Sistem harus memiliki minimal satu Super Admin aktif.',
                ]);
            }
        }
    }

    protected function afterSave(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $currentRoles = $this->record->fresh()->getRoleNames()->values()->all();

        sort($this->previousRoles);
        sort($currentRoles);

        if ($this->previousRoles !== $currentRoles) {
            activity('rbac')
                ->causedBy(auth()->user())
                ->performedOn($this->record)
                ->event('roles_updated')
                ->withProperties([
                    'old_roles' => $this->previousRoles,
                    'new_roles' => $currentRoles,
                ])
                ->log('Role pengguna diperbarui');
        }
    }
}
