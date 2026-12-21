<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the close-out tracker (wireframe
 * closeout-28-Web-Closeout.png, built in phase W9).
 */
class Closeout extends PlaceholderPage
{
    protected static ?string $slug = 'closeout';

    protected static ?string $navigationLabel = 'Close-out';

    protected static ?string $title = 'Close-out';

    protected static ?int $navigationSort = 60;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected string $phase = 'W9';
}
