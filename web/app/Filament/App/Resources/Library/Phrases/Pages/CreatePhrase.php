<?php

namespace App\Filament\App\Resources\Library\Phrases\Pages;

use App\Filament\App\Resources\Library\Phrases\PhraseResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePhrase extends CreateRecord
{
    protected static string $resource = PhraseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
