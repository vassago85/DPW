<?php

namespace App\Filament\App\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * DPW staff dashboard. Thin subclass so the navigation icon matches the
 * rest of the panel's hand-picked icon set. Widgets are added in W7.
 */
class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = 10;
}
