<?php

namespace App\Filament\Resources\Permissions\Tables;

use App\Support\RbacPermissions;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;

class PermissionsTable
{
    public static function configure(Table $table): Table
    {
        $roleLabels = RbacPermissions::roleLabels();
        $permissionLabels = RbacPermissions::labels();
        $moduleOptions = collect(RbacPermissions::grouped())
            ->mapWithKeys(fn (array $group, string $key): array => [$key => $group['label']])
            ->all();

        return $table
            ->columns([
                TextColumn::make('module')
                    ->label('Modul')
                    ->state(fn (Permission $record): string => RbacPermissions::groupFor($record->name))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('name')
                    ->label('Permission')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Permission $record): string => $permissionLabels[$record->name] ?? '-'),
                TextColumn::make('roles.name')
                    ->label('Role Terkait')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $roleLabels[$state] ?? ucwords(str_replace('_', ' ', $state)))
                    ->color(fn (string $state): string => match ($state) {
                        RbacPermissions::ROLE_SUPER_ADMIN => 'danger',
                        RbacPermissions::ROLE_ADMIN_KONTEN => 'warning',
                        RbacPermissions::ROLE_EDITOR => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->label('Modul')
                    ->options($moduleOptions)
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (! $value) {
                            return $query;
                        }

                        $names = array_keys(RbacPermissions::optionsForGroup($value));

                        return $query->whereIn('name', $names);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Atur Role'),
            ]);
    }
}
