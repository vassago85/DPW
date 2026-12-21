<?php

namespace App\Filament\App\Resources\Audits;

use App\Enums\Audit\AuditStatus;
use App\Filament\App\Resources\Audits\Pages\CreateAudit;
use App\Filament\App\Resources\Audits\Pages\EditAudit;
use App\Filament\App\Resources\Audits\Pages\ListAudits;
use App\Filament\App\Resources\Audits\Pages\SetupAuditSection;
use App\Models\Audit;
use App\Models\Client;
use App\Models\SectionTemplate;
use App\Models\Site;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditResource extends Resource
{
    protected static ?string $model = Audit::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Audit setup';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Audit';

    protected static ?string $pluralModelLabel = 'Audits';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Audit')
                ->icon('heroicon-o-clipboard-document-list')
                ->schema([
                    Select::make('client_id')
                        ->label('Client')
                        ->options(fn () => Client::query()->orderBy('name')->pluck('name', 'id'))
                        ->native(false)
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (callable $set) => $set('site_id', null)),
                    Select::make('site_id')
                        ->label('Site')
                        ->options(function (callable $get) {
                            $clientId = $get('client_id');
                            if (! $clientId) {
                                return [];
                            }

                            return Site::query()
                                ->where('client_id', $clientId)
                                ->orderBy('name')
                                ->pluck('name', 'id');
                        })
                        ->native(false)
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (callable $set) => $set('section_template_ids', [])),
                    TextInput::make('year')
                        ->numeric()
                        ->required()
                        ->default(fn () => (int) date('Y'))
                        ->minValue(2020)
                        ->maxValue(2100),
                    TextInput::make('name')
                        ->required()
                        ->maxLength(190)
                        ->placeholder('2026 structural safety audit')
                        ->columnSpanFull(),
                ])
                ->columns(3),
            Section::make('Sections and team')
                ->icon('heroicon-o-user-group')
                ->description('Pick the report sections that this audit will cover and the lead auditor who owns it.')
                ->schema([
                    Select::make('section_template_ids')
                        ->label('Report sections')
                        ->multiple()
                        ->options(function (callable $get) {
                            $siteId = $get('site_id');
                            if (! $siteId) {
                                return [];
                            }

                            return SectionTemplate::query()
                                ->where('site_id', $siteId)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (SectionTemplate $t) => [
                                    $t->id => $t->code.': '.$t->name,
                                ])
                                ->all();
                        })
                        ->required()
                        ->helperText('One audit section is created per template picked here.')
                        ->columnSpanFull()
                        ->visibleOn('create'),
                    Select::make('lead_user_id')
                        ->label('Lead auditor')
                        ->options(fn () => User::query()
                            ->whereNotNull('tenant_role')
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->native(false)
                        ->searchable()
                        ->required()
                        ->visibleOn('create')
                        ->helperText('Added to every section of the audit as lead auditor.'),
                    Select::make('previous_audit_id')
                        ->label('Previous audit (optional)')
                        ->options(function (callable $get, ?Audit $record) {
                            $siteId = $get('site_id') ?? $record?->site_id;
                            if (! $siteId) {
                                return [];
                            }

                            return Audit::query()
                                ->where('site_id', $siteId)
                                ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                                ->orderByDesc('year')
                                ->get()
                                ->mapWithKeys(fn (Audit $a) => [
                                    $a->id => $a->year.': '.$a->name,
                                ])
                                ->all();
                        })
                        ->native(false)
                        ->searchable()
                        ->nullable()
                        ->helperText('Enables "Copy structure from last year" on each section.'),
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
                    ->description(fn (Audit $a) => $a->site->client->name.', '.$a->site->name)
                    ->icon('heroicon-o-clipboard-document-list'),
                TextColumn::make('year')
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (AuditStatus $state) => match ($state) {
                        AuditStatus::Planning => 'gray',
                        AuditStatus::OnSite => 'info',
                        AuditStatus::InReview => 'warning',
                        AuditStatus::Published => 'success',
                        AuditStatus::Closed => 'primary',
                    })
                    ->icon(fn (AuditStatus $state) => match ($state) {
                        AuditStatus::Planning => 'heroicon-o-pencil-square',
                        AuditStatus::OnSite => 'heroicon-o-map',
                        AuditStatus::InReview => 'heroicon-o-eye',
                        AuditStatus::Published => 'heroicon-o-check-badge',
                        AuditStatus::Closed => 'heroicon-o-lock-closed',
                    })
                    ->formatStateUsing(fn (AuditStatus $state) => match ($state) {
                        AuditStatus::Planning => 'Planning',
                        AuditStatus::OnSite => 'On site',
                        AuditStatus::InReview => 'In review',
                        AuditStatus::Published => 'Published',
                        AuditStatus::Closed => 'Closed',
                    }),
                TextColumn::make('sections_count')
                    ->label('Sections')
                    ->counts('sections')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('members_count')
                    ->label('Team')
                    ->counts('members')
                    ->badge()
                    ->color('gray')
                    ->icon('heroicon-o-user-group'),
                TextColumn::make('previousAudit.year')
                    ->label('Previous')
                    ->placeholder('None')
                    ->sortable(),
            ])
            ->defaultSort('year', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(AuditStatus::cases())->mapWithKeys(fn (AuditStatus $c) => [
                        $c->value => ucfirst(str_replace('_', ' ', $c->value)),
                    ])->all()),
                SelectFilter::make('year')
                    ->options(fn () => Audit::query()
                        ->select('year')
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                        ->map(fn ($y) => (string) $y)
                        ->all()),
            ])
            ->recordUrl(function (Audit $record): string {
                $section = $record->sections()->orderBy('created_at')->first();
                if ($section === null) {
                    return static::getUrl('edit', ['record' => $record]);
                }

                return static::getUrl('setup', ['record' => $record, 'section' => $section->id]);
            })
            ->recordActions([
                Action::make('setup')
                    ->label('Set up')
                    ->icon('heroicon-o-queue-list')
                    ->url(function (Audit $record): string {
                        $section = $record->sections()->orderBy('created_at')->first();
                        if ($section === null) {
                            return static::getUrl('edit', ['record' => $record]);
                        }

                        return static::getUrl('setup', ['record' => $record, 'section' => $section->id]);
                    }),
                EditAction::make()->label('Details'),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAudits::route('/'),
            'create' => CreateAudit::route('/create'),
            'edit' => EditAudit::route('/{record}/edit'),
            'setup' => SetupAuditSection::route('/{record}/setup/{section}'),
        ];
    }
}
