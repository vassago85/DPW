<?php

namespace App\Filament\App\Resources\Audits\Pages;

use App\Filament\App\Resources\Audits\AuditResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAudit extends EditRecord
{
    protected static string $resource = AuditResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
