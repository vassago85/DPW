<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the approve-and-publish screen (wireframe
 * web-17-Web-Publish.png, built in phase W8).
 */
class Publish extends PlaceholderPage
{
    protected static ?string $slug = 'publish';

    protected static ?string $navigationLabel = 'Publish';

    protected static ?string $title = 'Publish';

    protected static ?int $navigationSort = 40;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected string $phase = 'W8';
}
