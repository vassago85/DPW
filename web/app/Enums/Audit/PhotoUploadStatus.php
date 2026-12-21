<?php

namespace App\Enums\Audit;

/**
 * Where a photo file is on its journey from phone to object storage
 * (DOMAIN 3.2 and 6). Metadata rows exist as 'pending' before the bytes
 * are uploaded, flip to 'uploading' during a resumable upload, and
 * 'stored' once the server has the file plus matching sha256.
 */
enum PhotoUploadStatus: string
{
    case Pending = 'pending';
    case Uploading = 'uploading';
    case Stored = 'stored';
}
