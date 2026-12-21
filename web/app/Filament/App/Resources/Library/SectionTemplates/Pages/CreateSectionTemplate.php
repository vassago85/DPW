<?php

namespace App\Filament\App\Resources\Library\SectionTemplates\Pages;

use App\Filament\App\Resources\Library\SectionTemplates\SectionTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSectionTemplate extends CreateRecord
{
    protected static string $resource = SectionTemplateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
