<?php

namespace Withdrawal;

/** The acknowledgement of receipt (column receipt_status). */
enum Receipt: string
{
    /** being sent right now */
    case Pending = 'pending';
    case Sent = 'sent';
    /** sending failed: staff send it by hand or with "Send the receipt again" */
    case Failed = 'failed';
    /**
     * Not sent automatically: the guest form came without a captcha answer (the browser did not
     * load the captcha, or a bot). Mailing it would let anyone send mail to any address, so
     * staff look at the statement first and send the receipt from the addon page.
     */
    case Held = 'held';

    public static function of(object $declaration): self
    {
        return self::from((string) $declaration->receipt_status);
    }
}
