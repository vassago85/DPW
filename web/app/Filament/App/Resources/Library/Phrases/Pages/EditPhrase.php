<?php

namespace App\Filament\App\Resources\Library\Phrases\Pages;

use App\Filament\App\Resources\Library\Phrases\PhraseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPhrase extends EditRecord
{
    protected static string $resource = PhraseResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
