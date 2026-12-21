<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for Users and devices (built in phase W3 — user roles,
 * MFA, device registration, revoke and wipe).
 */
class UsersAndDevices extends PlaceholderPage
{
    protected static ?string $slug = 'users-and-devices';

    protected static ?string $navigationLabel = 'Users and devices';

    protected static ?string $title = 'Users and devices';

    protected static ?int $navigationSort = 80;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected string $phase = 'W3';
}
