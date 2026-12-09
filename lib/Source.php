<?php

namespace Withdrawal;

/** Where a statement came from (column source). */
enum Source: string
{
    /** the logged-in account holder (or staff logged in as the client) */
    case Client = 'client';
    /** the guest form: anyone, also a logged-in user who does not own the account */
    case Guest = 'guest';

    public static function of(object $declaration): self
    {
        return self::from((string) $declaration->source);
    }

    public function label(): string
    {
        return $this === self::Client ? 'Logged-in client' : 'Guest form';
    }
}
