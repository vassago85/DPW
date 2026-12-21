<?php

namespace App\Filament\App\Resources\Tenants;

use App\Filament\App\Resources\Tenants\Pages\CreateTenant;
use App\Filament\App\Resources\Tenants\Pages\EditTenant;
use App\Filament\App\Resources\Tenants\Pages\ListTenants;
use App\Models\Tenant;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tenant')
                ->icon('heroicon-o-building-library')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(80)
                        ->unique(ignoreRecord: true)
                        ->alphaDash(),
                    ColorPicker::make('primary_colour')
                        ->label('Primary colour'),
                    TextInput::make('logo_path')
                        ->label('Logo path')
                        ->maxLength(255),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->icon('heroicon-o-building-library'),
                TextColumn::make('slug')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->badge()
                    ->color('info'),
                TextColumn::make('clients_count')
                    ->label('Clients')
                    ->counts('clients')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTenants::route('/'),
            'create' => CreateTenant::route('/create'),
            'edit' => EditTenant::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->is_platform_admin;
    }

    public static function canCreate(): bool
    {
        return self::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canViewAny();
    }
}
