<?php

namespace App\Filament\App\Resources\Library\SectionTemplates\Pages;

use App\Filament\App\Resources\Library\SectionTemplates\SectionTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSectionTemplates extends ListRecords
{
    protected static string $resource = SectionTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
