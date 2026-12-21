<?php

namespace App\Filament\App\Resources\Library\SectionTemplates;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\SectionTemplates\Pages\CreateSectionTemplate;
use App\Filament\App\Resources\Library\SectionTemplates\Pages\EditSectionTemplate;
use App\Filament\App\Resources\Library\SectionTemplates\Pages\ListSectionTemplates;
use App\Filament\App\Resources\Library\SectionTemplates\RelationManagers\UnitsRelationManager;
use App\Models\SectionTemplate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SectionTemplateResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = SectionTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Section template';

    protected static ?string $pluralModelLabel = 'Section templates';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Template')
                ->icon('heroicon-o-rectangle-stack')
                ->schema([
                    Select::make('site_id')
                        ->relationship('site', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label('Section code')
                        ->helperText('e.g. C for the Milling section')
                        ->required()
                        ->maxLength(10),
                    TextInput::make('name')
                        ->label('Name')
                        ->placeholder('Milling, Mills 1 to 15')
                        ->required()
                        ->maxLength(190)
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make('Unit terminology')
                ->icon('heroicon-o-language')
                ->description('What this site calls the units inside the section — "mills", "lines", "kilns".')
                ->schema([
                    TextInput::make('unit_label_singular')
                        ->label('Unit (singular)')
                        ->placeholder('MILL')
                        ->required()
                        ->maxLength(50),
                    TextInput::make('unit_label_plural')
                        ->label('Units (plural)')
                        ->placeholder('MILLS')
                        ->required()
                        ->maxLength(50),
                ])
                ->columns(2),
            Section::make('Cross references')
                ->icon('heroicon-o-link')
                ->description('Related section references that appear on the report header.')
                ->schema([
                    TagsInput::make('cross_refs')
                        ->placeholder('SECTION P: CRAWL BEAMS')
                        ->splitKeys(['Enter', 'Tab'])
                        ->columnSpanFull(),
                ])
                ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->color('primary')
                    ->icon('heroicon-o-hashtag'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('units_count')
                    ->label('Units')
                    ->counts('units')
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
            UnitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSectionTemplates::route('/'),
            'create' => CreateSectionTemplate::route('/create'),
            'edit' => EditSectionTemplate::route('/{record}/edit'),
        ];
    }
}
