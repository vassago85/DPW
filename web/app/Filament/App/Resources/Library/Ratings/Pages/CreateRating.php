<?php

namespace App\Filament\App\Resources\Library\Ratings\Pages;

use App\Filament\App\Resources\Library\Ratings\RatingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRating extends CreateRecord
{
    protected static string $resource = RatingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()?->tenant_id;

        return $data;
    }
}
