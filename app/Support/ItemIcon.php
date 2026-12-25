<?php

namespace App\Support;

/**
 * Maps a diagram item name (as written in the lesson) to a cartoon icon.
 */
class ItemIcon
{
    private const ICONS = [
        'আম' => 'mango',
        'কলা' => 'banana',
        'রুটি' => 'roti',
        'বল' => 'ball',
    ];

    public static function for(string $item): string
    {
        return 'item-'.(self::ICONS[trim($item)] ?? 'dot');
    }
}
