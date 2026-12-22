<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Support\RbacPermissions;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        $roleLabels = RbacPermissions::roleLabels();

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Role')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => $roleLabels[$state] ?? ucwords(str_replace('_', ' ', $state)))
                    ->description(fn (Role $record): string => $record->name),
                TextColumn::make('guard_name')
                    ->label('Guard')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('permissions_count')
                    ->label('Jumlah Permission')
                    ->counts('permissions')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('users_count')
                    ->label('Jumlah Pengguna')
                    ->counts('users')
                    ->badge()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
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
            ]);
    }
}
