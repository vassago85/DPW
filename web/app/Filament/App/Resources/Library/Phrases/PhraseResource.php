<?php

namespace App\Filament\App\Resources\Library\Phrases;

use App\Enums\Library\PhraseCategory;
use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\Phrases\Pages\CreatePhrase;
use App\Filament\App\Resources\Library\Phrases\Pages\EditPhrase;
use App\Filament\App\Resources\Library\Phrases\Pages\ListPhrases;
use App\Models\Phrase;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PhraseResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Phrase::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Phrase')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->description('Phrases are picked on item lines. Use {placeholder} tokens to insert values; set the dropdowns on the Phrase placeholders page.')
                ->schema([
                    Select::make('category')
                        ->options(collect(PhraseCategory::cases())->mapWithKeys(fn (PhraseCategory $c) => [
                            $c->value => ucfirst($c->value),
                        ])->all())
                        ->native(false)
                        ->required(),
                    Select::make('standard_id')
                        ->label('Standard (optional)')
                        ->relationship('standard', 'code')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Textarea::make('text')
                        ->rows(4)
                        ->required()
                        ->maxLength(1000)
                        ->columnSpanFull(),
                    Toggle::make('active')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category')
                    ->badge()
                    ->color(fn (PhraseCategory $state) => match ($state) {
                        PhraseCategory::Defect => 'danger',
                        PhraseCategory::Risk => 'warning',
                        PhraseCategory::Action => 'info',
                        PhraseCategory::Recommendation => 'success',
                        PhraseCategory::Standard => 'gray',
                    })
                    ->icon(fn (PhraseCategory $state) => match ($state) {
                        PhraseCategory::Defect => 'heroicon-o-exclamation-triangle',
                        PhraseCategory::Risk => 'heroicon-o-shield-exclamation',
                        PhraseCategory::Action => 'heroicon-o-bolt',
                        PhraseCategory::Recommendation => 'heroicon-o-light-bulb',
                        PhraseCategory::Standard => 'heroicon-o-book-open',
                    }),
                TextColumn::make('text')
                    ->searchable()
                    ->limit(100)
                    ->tooltip(fn (Phrase $p) => $p->text),
                TextColumn::make('usage_count')
                    ->label('Used')
                    ->numeric()
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                IconColumn::make('active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-no-symbol')
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->defaultSort('usage_count', 'desc')
            ->filters([
                SelectFilter::make('category')
                    ->options(collect(PhraseCategory::cases())->mapWithKeys(fn (PhraseCategory $c) => [
                        $c->value => ucfirst($c->value),
                    ])->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPhrases::route('/'),
            'create' => CreatePhrase::route('/create'),
            'edit' => EditPhrase::route('/{record}/edit'),
        ];
    }
}
