<?php

namespace App\Domain\Auth;

enum GrantLevel: string
{
    case View = 'view';
    case Integrate = 'integrate';
    case Admin = 'admin';
    case Owner = 'owner';

    public function atLeast(GrantLevel $required): bool
    {
        return $this->rank() >= $required->rank();
    }

    private function rank(): int
    {
        return match ($this) {
            self::View => 1,
            self::Integrate => 2,
            self::Admin => 3,
            self::Owner => 4,
        };
    }
}
