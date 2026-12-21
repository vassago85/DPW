<?php

namespace App\Enums\Publishing;

/**
 * What a report_builds row is producing (DOMAIN 3.5). Preview builds
 * are throwaway. Publish and rectification builds leave bytes in MinIO
 * and freeze.
 */
enum ReportBuildKind: string
{
    case PreviewPdf = 'preview_pdf';
    case PreviewDocx = 'preview_docx';
    case PublishPdf = 'publish_pdf';
    case PublishDocx = 'publish_docx';
    case RectificationPdf = 'rectification_pdf';
    case RectificationDocx = 'rectification_docx';
}
