<?php

namespace App\Filament\App\Resources\Library\SectionTemplates\Pages;

use App\Filament\App\Resources\Library\SectionTemplates\SectionTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSectionTemplate extends EditRecord
{
    protected static string $resource = SectionTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
