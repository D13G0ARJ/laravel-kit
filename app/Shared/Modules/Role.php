<?php

declare(strict_types=1);

namespace App\Shared\Modules;

enum Role: string
{
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Member => 'Miembro',
        };
    }
}
