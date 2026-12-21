<?php

namespace App\Filament\App\Resources\Library\Subcontractors;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\Subcontractors\Pages\CreateSubcontractor;
use App\Filament\App\Resources\Library\Subcontractors\Pages\EditSubcontractor;
use App\Filament\App\Resources\Library\Subcontractors\Pages\ListSubcontractors;
use App\Models\Subcontractor;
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

class SubcontractorResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Subcontractor::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 70;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Subcontractor')
                ->icon('heroicon-o-wrench')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190),
                    Select::make('client_id')
                        ->label('Preferred for client (optional)')
                        ->relationship('client', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TextInput::make('contact_name')
                        ->label('Contact person'),
                    TextInput::make('email')
                        ->email(),
                    TextInput::make('phone')
                        ->tel(),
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
                    ->icon('heroicon-o-wrench'),
                TextColumn::make('contact_name')
                    ->label('Contact')
                    ->description(fn (Subcontractor $r) => trim(($r->email ?? '').'  '.($r->phone ?? ''))),
                TextColumn::make('client.name')
                    ->label('Preferred client')
                    ->placeholder('Any')
                    ->sortable(),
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
            'index' => ListSubcontractors::route('/'),
            'create' => CreateSubcontractor::route('/create'),
            'edit' => EditSubcontractor::route('/{record}/edit'),
        ];
    }
}
