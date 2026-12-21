<?php

namespace App\Filament\App\Resources\Audits\Pages;

use App\Filament\App\Resources\Audits\AuditResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAudits extends ListRecords
{
    protected static string $resource = AuditResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Create audit')->icon('heroicon-o-plus')];
    }
}
