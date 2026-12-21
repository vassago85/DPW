<?php

namespace App\Filament\App\Resources\Library\Phrases\Pages;

use App\Filament\App\Resources\Library\Phrases\PhraseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhrases extends ListRecords
{
    protected static string $resource = PhraseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
