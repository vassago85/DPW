<?php

namespace App\Filament\App\Resources\Library\Standards\RelationManagers;

use App\Models\Standard;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClausesRelationManager extends RelationManager
{
    protected static string $relationship = 'clauses';

    protected static ?string $title = 'Clauses';

    public function isReadOnly(): bool
    {
        $user = auth()->user();

        return ! ($user instanceof User && ($user->is_platform_admin || $user->isTenantAdmin()));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ref')
                ->label('Clause')
                ->required()
                ->maxLength(40)
                ->placeholder('4.1.2'),
            Textarea::make('text')
                ->required()
                ->rows(4)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ref')
                    ->label('Clause')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('text')
                    ->limit(80)
                    ->wrap(),
            ])
            ->defaultSort('ref')
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        /** @var Standard $standard */
                        $standard = $this->getOwnerRecord();
                        $data['tenant_id'] = $standard->tenant_id;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
