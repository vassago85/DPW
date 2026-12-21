<?php

namespace App\Filament\App\Resources\Library\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Shared behaviour for Library resources. Platform admins and tenant
 * admins can CRUD; staff can view but not modify. The TenantContext
 * middleware already scopes queries by tenant via the global
 * BelongsToTenant scope, so individual resources don't repeat that
 * where clause.
 */
trait LibraryResource
{
    public static function canViewAny(): bool
    {
        return Filament::auth()->user() !== null;
    }

    public static function canCreate(): bool
    {
        return self::currentUserIsAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return self::currentUserIsAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return self::currentUserIsAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    private static function currentUserIsAdmin(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ($user->is_platform_admin || $user->isTenantAdmin());
    }
}
