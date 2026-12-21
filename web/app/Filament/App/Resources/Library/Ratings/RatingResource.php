<?php

namespace App\Filament\App\Resources\Library\Ratings;

use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\Ratings\Pages\CreateRating;
use App\Filament\App\Resources\Library\Ratings\Pages\EditRating;
use App\Filament\App\Resources\Library\Ratings\Pages\ListRatings;
use App\Models\Rating;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RatingResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = Rating::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rating')
                ->icon('heroicon-o-flag')
                ->description('The traffic-light that rates an item. AAA, A, B and OK are the Blue Consult defaults; keep the codes short.')
                ->schema([
                    TextInput::make('code')
                        ->required()
                        ->maxLength(4)
                        ->placeholder('AAA'),
                    TextInput::make('label')
                        ->required()
                        ->maxLength(120)
                        ->placeholder('Immediate action'),
                    Textarea::make('description')
                        ->rows(3)
                        ->required()
                        ->maxLength(500)
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make('Appearance and order')
                ->icon('heroicon-o-paint-brush')
                ->schema([
                    ColorPicker::make('colour')
                        ->default('#C8102E')
                        ->required(),
                    TextInput::make('severity_order')
                        ->label('Severity (higher = worse)')
                        ->numeric()
                        ->default(50)
                        ->required(),
                ])
                ->columns(2),
            Section::make('Behaviour')
                ->icon('heroicon-o-cog-6-tooth')
                ->schema([
                    Toggle::make('in_table_a')
                        ->label('Show in Table A')
                        ->default(true),
                    Toggle::make('needs_photo')
                        ->label('Photo required')
                        ->default(false),
                    Toggle::make('escalate')
                        ->label('Escalate on close-out')
                        ->helperText('Email site engineers when items with this rating are created.')
                        ->default(false),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->color(fn (Rating $r) => $r->colour ?? 'gray')
                    ->weight('bold'),
                TextColumn::make('label')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('severity_order')
                    ->label('Severity')
                    ->badge()
                    ->sortable(),
                IconColumn::make('in_table_a')
                    ->label('Table A')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-minus-circle'),
                IconColumn::make('needs_photo')
                    ->label('Photo')
                    ->boolean()
                    ->trueIcon('heroicon-o-camera')
                    ->falseIcon('heroicon-o-minus-circle'),
                IconColumn::make('escalate')
                    ->label('Escalate')
                    ->boolean()
                    ->trueIcon('heroicon-o-bell-alert')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-minus-circle'),
            ])
            ->defaultSort('severity_order', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRatings::route('/'),
            'create' => CreateRating::route('/create'),
            'edit' => EditRating::route('/{record}/edit'),
        ];
    }
}
