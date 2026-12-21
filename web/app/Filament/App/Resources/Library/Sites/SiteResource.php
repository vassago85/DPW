<?php

namespace App\Filament\App\Resources\Library\Sites;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\Sites\Pages\CreateSite;
use App\Filament\App\Resources\Library\Sites\Pages\EditSite;
use App\Filament\App\Resources\Library\Sites\Pages\ListSites;
use App\Models\Site;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Site::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Site')
                ->icon('heroicon-o-map-pin')
                ->schema([
                    Select::make('client_id')
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190),
                ])
                ->columns(2),
            Section::make('Location (optional)')
                ->icon('heroicon-o-globe-alt')
                ->schema([
                    TextInput::make('gps_lat')
                        ->label('Latitude')
                        ->numeric()
                        ->rules(['between:-90,90']),
                    TextInput::make('gps_lng')
                        ->label('Longitude')
                        ->numeric()
                        ->rules(['between:-180,180']),
                ])
                ->columns(2)
                ->collapsed(),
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
                    ->icon('heroicon-o-map-pin'),
                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('section_templates_count')
                    ->label('Section templates')
                    ->counts('sectionTemplates')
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
            'index' => ListSites::route('/'),
            'create' => CreateSite::route('/create'),
            'edit' => EditSite::route('/{record}/edit'),
        ];
    }
}
