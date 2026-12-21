<?php

namespace App\Filament\App\Resources\Library\SiteContacts\Pages;

use App\Filament\App\Resources\Library\SiteContacts\SiteContactResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSiteContact extends EditRecord
{
    protected static string $resource = SiteContactResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
