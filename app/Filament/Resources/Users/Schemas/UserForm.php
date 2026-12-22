<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\RbacPermissions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $roleLabels = RbacPermissions::roleLabels();

        return $schema
            ->components([
                Section::make('Informasi Pengguna')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(User::class, 'email', ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter.'),
                        Toggle::make('is_active')
                            ->label('Akun Aktif')
                            ->default(true)
                            ->helperText('Nonaktifkan untuk mencabut akses login tanpa menghapus akun.')
                            ->disabled(fn (?User $record): bool => $record !== null && auth()->user()?->is($record)),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Role & Hak Akses')
                    ->schema([
                        CheckboxList::make('roles')
                            ->label('Tetapkan Role')
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                            )
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => $roleLabels[$record->name] ?? ucwords(str_replace('_', ' ', $record->name)))
                            ->columns(3)
                            ->required()
                            ->helperText('Pilih satu atau lebih role untuk pengguna ini.'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
