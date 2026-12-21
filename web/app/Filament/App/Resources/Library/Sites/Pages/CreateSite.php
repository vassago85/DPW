<?php

namespace App\Filament\App\Resources\Library\Sites\Pages;

use App\Filament\App\Resources\Library\Sites\SiteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSite extends CreateRecord
{
    protected static string $resource = SiteResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
