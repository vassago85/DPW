<?php

namespace App\Filament\App\Resources\Library\SiteContacts;

use App\Enums\People\SiteContactRole;
use App\Filament\App\Resources\Library\Concerns\LibraryResource as LibraryResourceConcern;
use App\Filament\App\Resources\Library\SiteContacts\Pages\CreateSiteContact;
use App\Filament\App\Resources\Library\SiteContacts\Pages\EditSiteContact;
use App\Filament\App\Resources\Library\SiteContacts\Pages\ListSiteContacts;
use App\Models\Site;
use App\Models\SiteContact;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteContactResource extends Resource
{
    use LibraryResourceConcern;

    protected static ?string $model = SiteContact::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Library';

    protected static ?int $navigationSort = 80;

    protected static ?string $modelLabel = 'Site contact';

    protected static ?string $pluralModelLabel = 'Site contacts';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')
                ->icon('heroicon-o-envelope')
                ->schema([
                    Select::make('site_id')
                        ->relationship('site', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            if ($state !== null) {
                                $site = Site::query()->find($state);
                                if ($site !== null) {
                                    $set('client_id', $site->client_id);
                                }
                            }
                        })
                        ->reactive(),
                    Select::make('client_id')
                        ->relationship('site.client', 'name')
                        ->disabled()
                        ->dehydrated(),
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190),
                    TextInput::make('email')
                        ->email()
                        ->required(),
                    Select::make('role')
                        ->options([
                            SiteContactRole::SiteEngineer->value => 'Site engineer',
                            SiteContactRole::Other->value => 'Other',
                        ])
                        ->native(false)
                        ->default(SiteContactRole::Other->value)
                        ->required(),
                ])
                ->columns(2),
            Section::make('Notifications')
                ->icon('heroicon-o-bell')
                ->schema([
                    Toggle::make('notify')
                        ->label('Include in regular notifications')
                        ->default(true),
                    Toggle::make('notify_escalations')
                        ->label('Escalation emails for serious findings')
                        ->helperText('Sends an alert when AAA or A items are recorded on this site.')
                        ->default(false),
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
                    ->description(fn (SiteContact $r) => $r->email)
                    ->icon('heroicon-o-user'),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (SiteContactRole $state) => match ($state) {
                        SiteContactRole::SiteEngineer => 'Site engineer',
                        SiteContactRole::Other => 'Other',
                    })
                    ->color(fn (SiteContactRole $state) => $state === SiteContactRole::SiteEngineer ? 'warning' : 'gray'),
                IconColumn::make('notify')
                    ->label('Notify')
                    ->boolean()
                    ->trueIcon('heroicon-o-bell')
                    ->falseIcon('heroicon-o-bell-slash'),
                IconColumn::make('notify_escalations')
                    ->label('Escalate')
                    ->boolean()
                    ->trueIcon('heroicon-o-bell-alert')
                    ->trueColor('warning')
                    ->falseIcon('heroicon-o-minus-circle'),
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
            'index' => ListSiteContacts::route('/'),
            'create' => CreateSiteContact::route('/create'),
            'edit' => EditSiteContact::route('/{record}/edit'),
        ];
    }
}
