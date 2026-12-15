<?php

namespace App\Domain\Photos\Enums;

enum PhotoTag: string
{
    case Toast = 'brindis';
    case Team = 'equipo';
    case BestOutfit = 'mejor_outfit';
    case DanceFloor = 'en_la_pista';

    public function label(): string
    {
        return match ($this) {
            self::Toast => '#Brindis',
            self::Team => '#Equipo',
            self::BestOutfit => '#MejorOutfit',
            self::DanceFloor => '#EnLaPista',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Toast => '🥂',
            self::Team => '🎄',
            self::BestOutfit => '✨',
            self::DanceFloor => '💃',
        };
    }
}
