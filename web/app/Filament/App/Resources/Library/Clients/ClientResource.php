<?php

namespace App\Filament\App\Resources\Library\Clients;

use App\Filament\App\Resources\Library\Clients\Pages\CreateClient;
use App\Filament\App\Resources\Library\Clients\Pages\EditClient;
use App\Filament\App\Resources\Library\Clients\Pages\ListClients;
use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Models\Client;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClientResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Client')
                ->icon('heroicon-o-building-office-2')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190),
                ]),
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
                    ->icon('heroicon-o-building-office-2'),
                TextColumn::make('sites_count')
                    ->label('Sites')
                    ->counts('sites')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('audits_count')
                    ->label('Audits')
                    ->counts('audits')
                    ->badge()
                    ->color('info'),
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
            'index' => ListClients::route('/'),
            'create' => CreateClient::route('/create'),
            'edit' => EditClient::route('/{record}/edit'),
        ];
    }
}
