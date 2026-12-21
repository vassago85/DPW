<?php

namespace App\Filament\App\Resources\Library\PhrasePlaceholders\Pages;

use App\Filament\App\Resources\Library\PhrasePlaceholders\PhrasePlaceholderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPhrasePlaceholder extends EditRecord
{
    protected static string $resource = PhrasePlaceholderResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
