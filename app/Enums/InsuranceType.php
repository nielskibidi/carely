<?php

namespace App\Enums;

enum InsuranceType: string
{
    case None = 'none';

    case Bpjs = 'bpjs';

    case Insurance = 'insurance';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Umum',
            self::Bpjs => 'BPJS',
            self::Insurance => 'Asuransi',
        };
    }

    public function requiresNumber(): bool
    {
        return $this !== self::None;
    }
}
