<?php

namespace App\Filament\App\Resources\Library\PhrasePlaceholders\Pages;

use App\Filament\App\Resources\Library\PhrasePlaceholders\PhrasePlaceholderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPhrasePlaceholders extends ListRecords
{
    protected static string $resource = PhrasePlaceholderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
