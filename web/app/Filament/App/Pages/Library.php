<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the Library section (ratings, phrases, standards,
 * templates, subcontractors, site contacts; built in phase W3).
 */
class Library extends PlaceholderPage
{
    protected static ?string $slug = 'library';

    protected static ?string $navigationLabel = 'Library';

    protected static ?string $title = 'Library';

    protected static ?int $navigationSort = 70;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected string $phase = 'W3';
}
