<?php

namespace App\Enums;

enum OrderSource: string
{
    case Pos = 'pos';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Pos => 'POS',
            self::Online => 'Online pickup',
        };
    }
}
