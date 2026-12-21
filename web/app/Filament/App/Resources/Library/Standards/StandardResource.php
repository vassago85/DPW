<?php

namespace App\Filament\App\Resources\Library\Standards;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\Standards\Pages\CreateStandard;
use App\Filament\App\Resources\Library\Standards\Pages\EditStandard;
use App\Filament\App\Resources\Library\Standards\Pages\ListStandards;
use App\Filament\App\Resources\Library\Standards\RelationManagers\ClausesRelationManager;
use App\Models\Standard;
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

class StandardResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Standard::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Standard')
                ->icon('heroicon-o-book-open')
                ->schema([
                    TextInput::make('code')
                        ->placeholder('IMPS 007')
                        ->required()
                        ->maxLength(60),
                    TextInput::make('title')
                        ->required()
                        ->maxLength(190),
                    Select::make('client_id')
                        ->label('Client (optional)')
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('Leave blank for a standard that applies to every client.'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-o-hashtag'),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client.name')
                    ->label('Client')
                    ->placeholder('All clients')
                    ->sortable(),
                TextColumn::make('clauses_count')
                    ->label('Clauses')
                    ->counts('clauses')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('code')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ClausesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStandards::route('/'),
            'create' => CreateStandard::route('/create'),
            'edit' => EditStandard::route('/{record}/edit'),
        ];
    }
}
