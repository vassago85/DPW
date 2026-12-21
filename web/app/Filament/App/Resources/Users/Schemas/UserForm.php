<?php

namespace App\Filament\App\Resources\Users\Schemas;

use App\Enums\People\TenantRole;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $currentUser = Filament::auth()->user();
        $isPlatformAdmin = $currentUser instanceof User && $currentUser->is_platform_admin;

        return $schema
            ->components([
                Section::make('Identity')
                    ->description('Name and sign-in email. The email becomes the user name they type to sign in; make it the one they actually read.')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(190),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(190),
                        TextInput::make('password')
                            ->label(fn (?User $record) => $record === null ? 'Password' : 'New password')
                            ->password()
                            ->revealable()
                            ->minLength(10)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make((string) $state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context) => $context === 'create')
                            ->helperText('At least 10 characters. Leave blank to keep the current password.'),
                    ])->columns(2),

                Section::make('Role')
                    ->description('Tenant staff work inside one tenant. Tenant admins can manage their tenant\'s users and library. Only platform admins can see the Tenants list or move users between tenants.')
                    ->icon('heroicon-o-shield-check')
                    ->schema([
                        Select::make('tenant_id')
                            ->label('Tenant')
                            ->relationship('tenant', 'name')
                            ->searchable()
                            ->preload()
                            ->visible($isPlatformAdmin)
                            ->default(fn () => $currentUser instanceof User ? $currentUser->tenant_id : null)
                            ->nullable(),
                        Select::make('tenant_role')
                            ->label('Tenant role')
                            ->options(collect(TenantRole::cases())->mapWithKeys(fn (TenantRole $r) => [
                                $r->value => match ($r) {
                                    TenantRole::TenantAdmin => 'Tenant admin',
                                    TenantRole::Staff => 'Staff',
                                },
                            ])->all())
                            ->native(false)
                            ->default(TenantRole::Staff->value)
                            ->nullable(),
                        Toggle::make('is_platform_admin')
                            ->label('Platform administrator')
                            ->helperText('Can manage every tenant. Reserved for Charsley Digital staff.')
                            ->visible($isPlatformAdmin)
                            ->default(false),
                    ])->columns(2),

                Section::make('Security')
                    ->description('Read-only status for the admin screens. Clear the lockout from the Unlock action in the list view.')
                    ->icon('heroicon-o-lock-closed')
                    ->schema([
                        TextInput::make('failed_logins')
                            ->label('Failed sign-ins (consecutive)')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('locked_until')
                            ->label('Locked until')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('—'),
                    ])->columns(2)
                    ->hiddenOn('create'),
            ]);
    }
}
