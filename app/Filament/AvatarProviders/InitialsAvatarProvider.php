<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Draws the first letter of the name as an inline SVG, so no name is sent
 * to an outside avatar service.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $name = trim(Filament::getNameForDefaultAvatar($record));
        $initial = $name === '' ? '?' : (grapheme_substr($name, 0, 1) ?: mb_substr($name, 0, 1));
        $initial = htmlspecialchars($initial, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#047857"/>'
            .'<text x="32" y="42" font-size="28" text-anchor="middle" fill="#ffffff" font-family="sans-serif">'.$initial.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
