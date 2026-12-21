<?php

namespace App\Filament\App\Resources\Library\Standards\Pages;

use App\Filament\App\Resources\Library\Standards\StandardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStandards extends ListRecords
{
    protected static string $resource = StandardResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
