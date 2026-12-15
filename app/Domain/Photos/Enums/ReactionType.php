<?php

namespace App\Domain\Photos\Enums;

enum ReactionType: string
{
    case Tree = 'tree';
    case Toast = 'toast';
    case Heart = 'heart';
    case Laugh = 'laugh';

    public function emoji(): string
    {
        return match ($this) {
            self::Tree => '🎄',
            self::Toast => '🥂',
            self::Heart => '❤️',
            self::Laugh => '😂',
        };
    }

    /** Columna contador en la tabla photos. */
    public function column(): string
    {
        return 'reactions_'.$this->value;
    }
}
