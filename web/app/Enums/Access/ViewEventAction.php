<?php

namespace App\Enums\Access;

/**
 * What a viewer did, logged in view_events (DOMAIN 3.4).
 */
enum ViewEventAction: string
{
    case OpenedReport = 'opened_report';
    case OpenedItem = 'opened_item';
    case DownloadedPdf = 'downloaded_pdf';
    case DownloadedWord = 'downloaded_word';
}
