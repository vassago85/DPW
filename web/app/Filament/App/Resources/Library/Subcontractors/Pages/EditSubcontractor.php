<?php

namespace App\Filament\App\Resources\Library\Subcontractors\Pages;

use App\Filament\App\Resources\Library\Subcontractors\SubcontractorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubcontractor extends EditRecord
{
    protected static string $resource = SubcontractorResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
