<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Support\RbacPermissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        $permissionSections = [];

        foreach (RbacPermissions::grouped() as $groupKey => $group) {
            $permissionSections[] = Section::make($group['label'])
                ->schema([
                    CheckboxList::make("permission_groups.{$groupKey}")
                        ->hiddenLabel()
                        ->options($group['permissions'])
                        ->bulkToggleable()
                        ->columns(['default' => 1, 'sm' => 2, 'lg' => 4]),
                ])
                ->collapsible()
                ->compact();
        }

        return $schema
            ->components([
                Section::make('Informasi Role')
                    ->schema([
                        TextInput::make('name')
                            ->label('Kode Role')
                            ->required()
                            ->maxLength(100)
                            ->regex('/^[a-z0-9_]+$/')
                            ->helperText('Gunakan huruf kecil, angka, dan underscore. Contoh: editor_berita')
                            ->unique(Role::class, 'name', ignoreRecord: true)
                            ->disabled(fn (?Role $record): bool => $record !== null && in_array($record->name, RbacPermissions::protectedRoles(), true)),
                        Hidden::make('guard_name')
                            ->default('web'),
                    ])
                    ->columnSpanFull(),
                Section::make('Hak Akses (Permissions) per Modul')
                    ->description('Centang permission yang diizinkan untuk role ini. Perubahan berlaku langsung untuk semua pengguna dengan role tersebut.')
                    ->schema($permissionSections)
                    ->columnSpanFull(),
            ]);
    }
}
