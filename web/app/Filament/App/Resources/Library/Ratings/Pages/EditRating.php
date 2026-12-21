<?php

namespace App\Filament\App\Resources\Library\Ratings\Pages;

use App\Filament\App\Resources\Library\Ratings\RatingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRating extends EditRecord
{
    protected static string $resource = RatingResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
