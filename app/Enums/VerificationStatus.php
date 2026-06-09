<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VerificationStatus: string implements HasColor, HasLabel
{
    case Unverified = 'unverified';
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case Expired = 'expired';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Unverified => 'Unverified',
            self::PendingVerification => 'Pending Verification',
            self::Verified => 'Verified',
            self::Expired => 'Expired',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Unverified => 'gray',
            self::PendingVerification => 'warning',
            self::Verified => 'success',
            self::Expired => 'danger',
        };
    }
}
