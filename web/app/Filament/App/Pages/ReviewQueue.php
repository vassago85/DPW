<?php

namespace App\Filament\App\Pages;

/**
 * Placeholder for the review queue (wireframe web-15-Web-Review.png,
 * built in phase W7).
 */
class ReviewQueue extends PlaceholderPage
{
    protected static ?string $slug = 'review-queue';

    protected static ?string $navigationLabel = 'Review queue';

    protected static ?string $title = 'Review queue';

    protected static ?int $navigationSort = 30;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected string $phase = 'W7';
}
