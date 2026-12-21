<?php

namespace App\Filament\App\Resources\Users\Tables;

use App\Enums\People\TenantRole;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (User $r) => $r->email),
                TextColumn::make('tenant.name')
                    ->label('Tenant')
                    ->sortable()
                    ->toggleable()
                    ->visible(fn (): bool => self::currentUserIsPlatformAdmin()),
                TextColumn::make('tenant_role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (?TenantRole $state, User $r) => match (true) {
                        $r->is_platform_admin => 'Platform admin',
                        $state === TenantRole::TenantAdmin => 'Tenant admin',
                        $state === TenantRole::Staff => 'Staff',
                        default => '—',
                    })
                    ->color(fn (?TenantRole $state, User $r) => match (true) {
                        $r->is_platform_admin => 'info',
                        $state === TenantRole::TenantAdmin => 'warning',
                        default => 'gray',
                    })
                    ->icon(fn (?TenantRole $state, User $r) => match (true) {
                        $r->is_platform_admin => 'heroicon-o-building-library',
                        $state === TenantRole::TenantAdmin => 'heroicon-o-shield-check',
                        default => 'heroicon-o-user',
                    }),
                IconColumn::make('mfa_app_authentication_secret')
                    ->label('MFA')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-check')
                    ->falseIcon('heroicon-o-shield-exclamation')
                    ->trueColor('success')
                    ->falseColor('warning')
                    ->tooltip(fn (User $r) => $r->mfa_app_authentication_secret ? 'MFA enabled' : 'MFA not set up'),
                TextColumn::make('locked_until')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state, User $r) => match (true) {
                        $r->locked_until !== null && $r->locked_until->isFuture() => 'Locked',
                        ($r->failed_logins ?? 0) > 0 => "{$r->failed_logins} failed",
                        default => 'OK',
                    })
                    ->color(fn ($state, User $r) => match (true) {
                        $r->locked_until !== null && $r->locked_until->isFuture() => 'danger',
                        ($r->failed_logins ?? 0) > 0 => 'warning',
                        default => 'success',
                    })
                    ->icon(fn ($state, User $r) => match (true) {
                        $r->locked_until !== null && $r->locked_until->isFuture() => 'heroicon-o-lock-closed',
                        ($r->failed_logins ?? 0) > 0 => 'heroicon-o-exclamation-triangle',
                        default => 'heroicon-o-check-circle',
                    }),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('tenant_role')
                    ->label('Role')
                    ->options([
                        TenantRole::TenantAdmin->value => 'Tenant admin',
                        TenantRole::Staff->value => 'Staff',
                    ]),
                Filter::make('locked')
                    ->label('Locked only')
                    ->query(fn (Builder $q) => $q->whereNotNull('locked_until')->where('locked_until', '>', now())),
                Filter::make('no_mfa')
                    ->label('No MFA set up')
                    ->query(fn (Builder $q) => $q->whereNull('mfa_app_authentication_secret')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('unlock')
                    ->label('Unlock')
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Clears the lockout and resets the failed sign-in counter so the user can try again.')
                    ->visible(fn (User $r): bool => $r->locked_until !== null && $r->locked_until->isFuture())
                    ->action(function (User $r): void {
                        $r->locked_until = null;
                        $r->failed_logins = 0;
                        $r->save();

                        Notification::make()
                            ->title('Account unlocked')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function currentUserIsPlatformAdmin(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->is_platform_admin;
    }
}
