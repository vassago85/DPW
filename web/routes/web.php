<?php

use Illuminate\Support\Facades\Route;

// Bare domain sends you to the Filament sign in. DPW is an internal
// tool; the public landing page belongs to Blue Consult's own site.
Route::redirect('/', '/app');
