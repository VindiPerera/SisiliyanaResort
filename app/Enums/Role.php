<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case FrontOffice = 'front_office';
    case Restaurant = 'restaurant';
    case Events = 'events';
    case Accounts = 'accounts';
    case Housekeeping = 'housekeeping';

    /** Booking types this role can see. */
    public function bookingTypes(): array
    {
        return match ($this) {
            self::Owner, self::Accounts => ['room', 'dayout', 'wedding', 'table'],
            self::FrontOffice => ['room'],
            self::Restaurant => ['table'],
            self::Events => ['dayout', 'wedding'],
            self::Housekeeping => [],
        };
    }

    /** Accounts can look but not change bookings. */
    public function canChange(string $type): bool
    {
        return $this !== self::Accounts && in_array($type, $this->bookingTypes(), true);
    }

    public function managesPrices(): bool
    {
        return $this === self::Owner;
    }
}
