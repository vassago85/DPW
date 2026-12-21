<?php

namespace App\Models;

use App\Enums\Audit\MarkColour;
use App\Enums\Audit\MarkOutline;
use App\Enums\Audit\MarkShape;
use App\Enums\Audit\MarkStroke;
use App\Models\Concerns\AuditSyncableModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One drawn shape on top of a photo (circle, arrow, polygon, etc.).
 * Geometry stored as a normalised JSON blob so the viewer renders
 * at any zoom.
 *
 * @property string $id
 * @property string $photo_id
 * @property MarkShape $shape
 * @property MarkColour $colour
 * @property MarkOutline $outline
 * @property array<string, mixed> $geometry
 * @property MarkStroke $stroke
 * @property string|null $line_id
 * @property string $position
 */
class Mark extends AuditSyncableModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'shape' => MarkShape::class,
            'geometry' => 'array',
            'colour' => MarkColour::class,
            'outline' => MarkOutline::class,
            'stroke' => MarkStroke::class,
            'z' => 'integer',
            'version' => 'integer',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }
}
