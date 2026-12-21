<?php

namespace App\Filament\App\Resources\Devices\Tables;

use App\Models\Device;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Signed in as')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Device $r) => $r->user?->email),
                TextColumn::make('model')
                    ->label('Device')
                    ->searchable()
                    ->description(fn (Device $r) => trim('Android '.(string) $r->os_version)),
                TextColumn::make('app_version')
                    ->label('App')
                    ->badge()
                    ->color('gray')
                    ->icon('heroicon-o-device-phone-mobile'),
                TextColumn::make('last_seen_at')
                    ->label('Last seen')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (Device $r) => $r->last_seen_at?->toDayDateTimeString() ?? 'Never'),
                TextColumn::make('revoked_at')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state, Device $r) => $r->revoked_at ? 'Revoked' : 'Active')
                    ->color(fn ($state, Device $r) => $r->revoked_at ? 'danger' : 'success')
                    ->icon(fn ($state, Device $r) => $r->revoked_at ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle'),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->filters([
                Filter::make('active')
                    ->label('Active only')
                    ->default()
                    ->query(fn (Builder $q) => $q->whereNull('revoked_at')),
                Filter::make('seen_recently')
                    ->label('Seen in the last 7 days')
                    ->query(fn (Builder $q) => $q->where('last_seen_at', '>=', Carbon::now()->subDays(7))),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->icon('heroicon-o-eye'),
                    Action::make('revoke')
                        ->label('Revoke')
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('The phone will be signed out on its next sync attempt. The audit trail stays intact. The user can pair a new device by signing in again.')
                        ->visible(fn (Device $r): bool => $r->revoked_at === null)
                        ->action(function (Device $r): void {
                            $r->revoked_at = Carbon::now();
                            $r->revoked_by = auth()->id();
                            $r->save();

                            // Scrap every Sanctum token this device had.
                            $r->user?->tokens()
                                ->where('name', (string) $r->device_uuid)
                                ->delete();

                            Notification::make()
                                ->title('Device revoked')
                                ->body('The phone will be signed out on its next sync.')
                                ->success()
                                ->send();
                        }),
                    Action::make('revoke_and_wipe')
                        ->label('Revoke and wipe')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Revoke device and wipe local data')
                        ->modalDescription('The phone will be signed out on its next sync and prompted to delete every DPW draft, photo and token held on the device. This cannot be undone. Use it when a phone is lost or stolen.')
                        ->modalSubmitActionLabel('Revoke and wipe')
                        ->visible(fn (Device $r): bool => $r->revoked_at === null)
                        ->action(function (Device $r): void {
                            $now = Carbon::now();
                            $r->revoked_at = $now;
                            $r->wipe_confirmed_at = $now;
                            $r->revoked_by = auth()->id();
                            $r->save();

                            $r->user?->tokens()
                                ->where('name', (string) $r->device_uuid)
                                ->delete();

                            Notification::make()
                                ->title('Device revoked and wipe queued')
                                ->body('The phone will clear its local DPW data on the next sync attempt.')
                                ->success()
                                ->send();
                        }),
                ])
                    ->button()
                    ->label('Actions')
                    ->icon('heroicon-o-ellipsis-horizontal')
                    ->color('gray'),
            ])
            ->toolbarActions([]);
    }
}
