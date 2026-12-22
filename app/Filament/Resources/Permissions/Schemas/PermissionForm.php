<?php

namespace App\Filament\Resources\Permissions\Schemas;

use App\Support\RbacPermissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionForm
{
    public static function configure(Schema $schema): Schema
    {
        $roleLabels = RbacPermissions::roleLabels();
        $permissionLabels = RbacPermissions::labels();

        return $schema
            ->components([
                Section::make('Detail Permission')
                    ->schema([
                        TextInput::make('name')
                            ->label('Kode Permission')
                            ->disabled()
                            ->dehydrated(false),
                        Placeholder::make('module_label')
                            ->label('Modul')
                            ->content(fn (?Permission $record): string => $record ? RbacPermissions::groupFor($record->name) : '-'),
                        Placeholder::make('human_label')
                            ->label('Deskripsi')
                            ->content(fn (?Permission $record): string => $record ? ($permissionLabels[$record->name] ?? $record->name) : '-'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
                Section::make('Role yang Memiliki Permission Ini')
                    ->schema([
                        CheckboxList::make('roles')
                            ->hiddenLabel()
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => $roleLabels[$record->name] ?? ucwords(str_replace('_', ' ', $record->name)))
                            ->disableOptionWhen(fn (string $value): bool => Role::find($value)?->name === RbacPermissions::ROLE_SUPER_ADMIN)
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->helperText('Super Admin selalu memiliki seluruh permission secara permanen.'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
