<?php

namespace App\Filament\App\Pages;

use Filament\Pages\Page;

/**
 * Base class for the W1 placeholder pages.
 *
 * Each subclass sets its own `$slug`, `$navigationLabel`, `$navigationIcon`,
 * `$navigationSort` and `$phase` (the later phase that will replace the
 * placeholder with real functionality). All share one Blade view that
 * explains what is coming and where it is specified.
 */
abstract class PlaceholderPage extends Page
{
    protected string $view = 'filament.app.pages.placeholder';

    /**
     * The later phase (W2..W10) that implements this screen for real.
     */
    protected string $phase = '';

    public function getPhase(): string
    {
        return $this->phase;
    }
}
