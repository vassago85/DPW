<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the audit setup screen (web wireframe web-14-Web-Setup.png,
 * built in phase W4). W1 only wires the sidebar entry.
 */
class AuditSetup extends PlaceholderPage
{
    protected static ?string $slug = 'audit-setup';

    protected static ?string $navigationLabel = 'Audit setup';

    protected static ?string $title = 'Audit setup';

    protected static ?int $navigationSort = 20;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected string $phase = 'W4';
}
