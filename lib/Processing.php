<?php

namespace Withdrawal;

/** Where staff are with a statement (column processing_status), set on the addon page. */
enum Processing: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rejected = 'rejected';

    /** These mean cancelling and refunding: only for a verified statement. */
    public function requiresVerification(): bool
    {
        return $this === self::InProgress || $this === self::Completed;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InProgress => 'In progress',
            self::Completed => 'Completed (cancelled and refunded)',
            self::Rejected => 'Rejected / no action',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 'info',
            self::InProgress => 'warning',
            self::Completed => 'success',
            self::Rejected => 'default',
        };
    }
}
