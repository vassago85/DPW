<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the report preview (wireframe web-18-Web-Preview.png,
 * built in phase W5).
 */
class ReportPreview extends PlaceholderPage
{
    protected static ?string $slug = 'report-preview';

    protected static ?string $navigationLabel = 'Report preview';

    protected static ?string $title = 'Report preview';

    protected static ?int $navigationSort = 50;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected string $phase = 'W5';
}
