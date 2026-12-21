<?php

namespace App\Filament\App\Resources\Library\SectionTemplates\RelationManagers;

use App\Domain\Audit\FractionalIndex;
use App\Models\SectionTemplate;
use App\Models\Unit;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = 'Units';

    public function isReadOnly(): bool
    {
        $user = auth()->user();

        return ! ($user instanceof User && ($user->is_platform_admin || $user->isTenantAdmin()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')
                ->numeric()
                ->required()
                ->minValue(1),
            TextInput::make('label')
                ->required()
                ->maxLength(80)
                ->placeholder('Mill 1'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('label')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
            ])
            ->defaultSort('number')
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        /** @var SectionTemplate $template */
                        $template = $this->getOwnerRecord();
                        $data['tenant_id'] = $template->tenant_id;
                        $last = Unit::query()
                            ->where('section_template_id', $template->id)
                            ->orderByDesc('position')
                            ->value('position');
                        $data['position'] = FractionalIndex::between(is_string($last) ? $last : null, null);

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
