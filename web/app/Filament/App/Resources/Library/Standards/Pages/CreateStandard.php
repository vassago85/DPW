<?php

namespace App\Filament\App\Resources\Library\Standards\Pages;

use App\Filament\App\Resources\Library\Standards\StandardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStandard extends CreateRecord
{
    protected static string $resource = StandardResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
