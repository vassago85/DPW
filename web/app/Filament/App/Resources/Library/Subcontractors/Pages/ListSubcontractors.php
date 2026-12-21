<?php

namespace App\Filament\App\Resources\Library\Subcontractors\Pages;

use App\Filament\App\Resources\Library\Subcontractors\SubcontractorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubcontractors extends ListRecords
{
    protected static string $resource = SubcontractorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
