<?php

namespace App\Filament\App\Resources\Library\SiteContacts\Pages;

use App\Filament\App\Resources\Library\SiteContacts\SiteContactResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSiteContacts extends ListRecords
{
    protected static string $resource = SiteContactResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
