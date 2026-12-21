<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Tenant-level dropdown options for a {placeholder} token. For example
 * key "severity" -> ["Low","Moderate","HIGH","SEVERE"]. The auditor
 * picks one when they use any phrase that contains {severity}.
 */
class PhrasePlaceholder extends TenantModel
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }
}
