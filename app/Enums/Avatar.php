<?php

namespace App\Enums;

/**
 * The only pictures a child profile can have: our own drawings, never an
 * uploaded photo. Drawn in resources/views/components/avatar.blade.php.
 */
enum Avatar: string
{
    case Tiger = 'tiger';
    case Elephant = 'elephant';
    case Doel = 'doel';
    case Fish = 'fish';
    case Turtle = 'turtle';
    case Butterfly = 'butterfly';

    public function label(): string
    {
        return __('parents.avatars.'.$this->value);
    }
}
