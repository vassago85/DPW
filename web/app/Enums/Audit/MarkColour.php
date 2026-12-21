<?php

namespace App\Enums\Audit;

/**
 * Photo mark fill/stroke colour, used by the SVG renderer (DOMAIN 3.2).
 * Deliberately a short list so the PDF, Word and viewer all render the
 * same shades.
 */
enum MarkColour: string
{
    case Red = 'red';
    case Yellow = 'yellow';
    case Blue = 'blue';
    case White = 'white';
}
