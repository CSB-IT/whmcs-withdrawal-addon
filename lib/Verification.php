<?php

namespace Withdrawal;

/** Whether the statement is proven to come from the account holder (column verification_status). */
enum Verification: string
{
    /** logged-in account holder, receipt to the account's own address */
    case NotRequired = 'not_required';
    /** confirmation request sent to the account's registered address, not used yet */
    case Pending = 'pending';
    /** confirmed with the link, or marked as verified by staff */
    case Verified = 'verified';
    /** the confirmation link expired unused */
    case Expired = 'expired';
    /** no account identified with enough certainty: staff identify it by hand */
    case Unmatched = 'unmatched';

    public static function of(object $declaration): self
    {
        return self::from((string) $declaration->verification_status);
    }

    /** Staff may cancel and refund only after this. */
    public function allowsProcessing(): bool
    {
        return $this === self::NotRequired || $this === self::Verified;
    }

    public function label(): string
    {
        return match ($this) {
            self::NotRequired => 'Not needed',
            self::Pending => 'Pending',
            self::Verified => 'Verified',
            self::Expired => 'Expired',
            self::Unmatched => 'No account found',
        };
    }

    /** Bootstrap label class on the admin page. */
    public function badge(): string
    {
        return match ($this) {
            self::NotRequired, self::Verified => 'success',
            self::Pending => 'warning',
            self::Expired, self::Unmatched => 'danger',
        };
    }
}
