<?php

namespace App\Filament\App\Resources\Audits\Pages;

use App\Filament\App\Resources\Audits\AuditResource;
use App\Models\Audit;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAudit extends EditRecord
{
    protected static string $resource = AuditResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setup')
                ->label('Set up sections')
                ->url(function (): string {
                    /** @var Audit $audit */
                    $audit = $this->getRecord();
                    $section = $audit->sections()->orderBy('created_at')->first();
                    if ($section === null) {
                        return AuditResource::getUrl('index');
                    }

                    return AuditResource::getUrl('setup', ['record' => $audit, 'section' => $section->id]);
                }),
            DeleteAction::make(),
        ];
    }
}
