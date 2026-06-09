<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum VerificationLimit: string implements HasLabel
{
    case ThreeMonths = 'three_months';
    case SixMonths = 'six_months';
    case Yearly = 'yearly';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ThreeMonths => '3 Months',
            self::SixMonths => '6 Months',
            self::Yearly => 'Yearly',
        };
    }

    public function toMonths(): int
    {
        return match ($this) {
            self::ThreeMonths => 3,
            self::SixMonths => 6,
            self::Yearly => 12,
        };
    }
}
