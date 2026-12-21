<?php

namespace App\Filament\App\Avatar;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Draw staff initials locally. Filament's default provider fetches
 * ui-avatars.com, which DPW's CSP blocks and which would send names
 * to a third party.
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $initials = $this->initials(Filament::getNameForDefaultAvatar($record));
        $safe = htmlspecialchars($initials, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="32" fill="#0B2545"/>'
            .'<text x="32" y="33" text-anchor="middle" dominant-baseline="middle" '
            .'fill="#FFFFFF" font-family="Arial, Helvetica, sans-serif" font-size="24" font-weight="700">'
            .$safe
            .'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = [];
        $cleaned = [];

        foreach ($parts as $part) {
            $clean = preg_replace('/^[^\p{L}\p{N}]+/u', '', $part) ?? '';
            if ($clean === '') {
                continue;
            }
            $cleaned[] = $clean;
            $letters[] = mb_strtoupper(mb_substr($clean, 0, 1));
        }

        if ($letters === []) {
            return '?';
        }

        if (count($letters) === 1) {
            return mb_strtoupper(mb_substr($cleaned[0], 0, 2));
        }

        return $letters[0].$letters[count($letters) - 1];
    }
}
