<?php

namespace App\Filament\App\Resources\Library\Subcontractors\Pages;

use App\Filament\App\Resources\Library\Subcontractors\SubcontractorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSubcontractor extends CreateRecord
{
    protected static string $resource = SubcontractorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
