<?php

namespace App\Filament\App\Resources\Library\PhrasePlaceholders\Pages;

use App\Filament\App\Resources\Library\PhrasePlaceholders\PhrasePlaceholderResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePhrasePlaceholder extends CreateRecord
{
    protected static string $resource = PhrasePlaceholderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
