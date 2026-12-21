<?php

namespace App\Filament\App\Resources\Library\PhrasePlaceholders;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\PhrasePlaceholders\Pages\CreatePhrasePlaceholder;
use App\Filament\App\Resources\Library\PhrasePlaceholders\Pages\EditPhrasePlaceholder;
use App\Filament\App\Resources\Library\PhrasePlaceholders\Pages\ListPhrasePlaceholders;
use App\Models\PhrasePlaceholder;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PhrasePlaceholderResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = PhrasePlaceholder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 55;

    protected static ?string $modelLabel = 'Phrase placeholder';

    protected static ?string $pluralModelLabel = 'Phrase placeholders';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Placeholder')
                ->icon('heroicon-o-code-bracket')
                ->description('The dropdown values for a {placeholder} token inside phrases. The auditor sees the options when they pick the phrase.')
                ->schema([
                    TextInput::make('key')
                        ->label('Token key')
                        ->placeholder('severity')
                        ->required()
                        ->maxLength(100)
                        ->regex('/^[a-z_][a-z0-9_]*$/')
                        ->helperText('Lower case, underscores. Used inside phrases as {token_key}.'),
                    TagsInput::make('options')
                        ->placeholder('Low, Moderate, HIGH, SEVERE')
                        ->splitKeys(['Enter', 'Tab', ','])
                        ->helperText('Shown as a dropdown in the order you add them.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state) => '{'.$state.'}')
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-o-code-bracket'),
                TextColumn::make('options')
                    ->label('Options')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(' · ', $state) : (string) $state),
            ])
            ->defaultSort('key')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhrasePlaceholders::route('/'),
            'create' => CreatePhrasePlaceholder::route('/create'),
            'edit' => EditPhrasePlaceholder::route('/{record}/edit'),
        ];
    }
}
