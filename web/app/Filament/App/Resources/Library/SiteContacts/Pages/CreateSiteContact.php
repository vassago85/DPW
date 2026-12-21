<?php

namespace App\Filament\App\Resources\Library\SiteContacts\Pages;

use App\Filament\App\Resources\Library\SiteContacts\SiteContactResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSiteContact extends CreateRecord
{
    protected static string $resource = SiteContactResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
