<?php

namespace App\Filament\App\Resources\Devices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Read-only view of a device. Devices are registered by the Android app
 * and the only panel-side action is Revoke (from the list), so the form
 * is for reference only.
 */
class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Device')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->schema([
                        TextInput::make('model')
                            ->disabled(),
                        TextInput::make('os_version')
                            ->label('Android version')
                            ->disabled(),
                        TextInput::make('app_version')
                            ->label('DPW app version')
                            ->disabled(),
                        TextInput::make('device_uuid')
                            ->label('Device identifier')
                            ->disabled(),
                    ])->columns(2),
                Section::make('Pairing')
                    ->icon('heroicon-o-link')
                    ->schema([
                        TextInput::make('user.name')
                            ->label('Signed in as')
                            ->disabled(),
                        TextInput::make('registered_at')
                            ->label('Registered')
                            ->disabled(),
                        TextInput::make('last_seen_at')
                            ->label('Last seen')
                            ->disabled(),
                        TextInput::make('revoked_at')
                            ->label('Revoked')
                            ->disabled()
                            ->placeholder('—'),
                    ])->columns(2),
            ]);
    }
}
