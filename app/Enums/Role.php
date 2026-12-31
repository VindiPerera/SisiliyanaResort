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
            self::Owner, self::Accounts => ['room', 'dayout', 'pool', 'wedding', 'table'],
            self::FrontOffice => ['room', 'pool'],
            self::Restaurant => ['table'],
            self::Events => ['dayout', 'pool', 'wedding'],
            self::Housekeeping => [],
        };
    }

    /** Accounts can look but not change bookings. */
    public function canChange(string $type): bool
    {
        return $this !== self::Accounts && in_array($type, $this->bookingTypes(), true);
    }

    /** Taking money. Accounts may bill even though they cannot change a booking. */
    public function canBill(string $type): bool
    {
        return in_array($type, $this->bookingTypes(), true);
    }

    /** Room calendar blocks, room numbers and guests' ID documents. */
    public function handlesRooms(): bool
    {
        return $this === self::Owner || $this === self::FrontOffice;
    }

    public function cleansRooms(): bool
    {
        return $this->handlesRooms() || $this === self::Housekeeping;
    }

    /** Reports, expenses and the overview of all money. */
    public function seesAccounts(): bool
    {
        return $this === self::Owner || $this === self::Accounts;
    }

    public function managesPrices(): bool
    {
        return $this === self::Owner;
    }
}
