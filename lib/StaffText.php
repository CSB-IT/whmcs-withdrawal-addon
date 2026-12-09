<?php

namespace Withdrawal;

/**
 * Texts for staff (English): the internal ticket note, and the parts the addon page shows too.
 *
 * Ticket notes are Markdown. Everything that came from the consumer (name, e-mail, what they
 * typed, the browser string) and item labels go in as inline code (literal()), so that nothing
 * they typed is rendered as a link, an image or formatting.
 */
final class StaffText
{
    /** The full ticket note of a statement. */
    public static function internalNote(object $declaration): string
    {
        $submitted = Clock::fromUtc($declaration->submitted_at);
        $source = Source::of($declaration);

        $lines = [];
        $lines[] = '**Withdrawal statement ' . $declaration->reference . '** (online withdrawal function, ' . strtolower($source->label()) . ')';
        $lines[] = '';
        $lines[] = '- Submitted: ' . Clock::formatAdmin($submitted) . ' ' . Clock::zoneName() . ' (' . $declaration->submitted_at . ' UTC). This is the time that counts for the deadline, also when the confirmation comes later.';
        $lines[] = '- From: ' . self::literal($declaration->name) . ', ' . self::literal($declaration->email);
        $lines[] = '- Verification: ' . self::verification($declaration, true);
        $lines[] = '- Receipt: ' . self::receipt($declaration);
        $lines[] = '- Refund due: by ' . Clock::formatAdmin(Withdrawals::refundDue($declaration), false) . ', to the original payment method.';

        $orders = Statement::orders($declaration);
        if ($orders) {
            $lines[] = '';
            $lines[] = '**Items**';
            foreach ($orders as $order) {
                $lines[] = '- Order #' . $order['ordernum'] . (empty($order['whole']) ? '' : ' (WHOLE ORDER)');
                foreach ($order['items'] as $item) {
                    $lines[] = '    - ' . ucfirst($item['type']) . ' #' . (int) $item['id'] . ': ' . self::literal($item['label'])
                        . ' — ' . self::period($item)
                        . (Withdrawals::inTime($declaration, $item) === false ? ' **LATE**' : '');
                }
            }
        }

        $ids = Statement::identificationLines('english', Statement::identification($declaration));
        if ($ids) {
            $lines[] = '';
            $lines[] = '**Given by the consumer**';
            foreach ($ids as $line) {
                $lines[] = '- ' . self::literal($line);
            }
        }

        $lines[] = '';
        $lines[] = '- IP: ' . self::literal($declaration->ip);
        $lines[] = '- Browser: ' . self::literal($declaration->user_agent);
        $lines[] = '- Admin page: ' . Config::adminUrl(['action' => 'view', 'id' => (int) $declaration->id]);
        $lines[] = '';
        $lines[] = 'Nothing was cancelled, suspended or refunded automatically. ' . (Verification::of($declaration)->allowsProcessing()
            ? 'Cancel the items and refund the payment by hand.'
            : 'Do not process it until the statement is confirmed (see Verification).');

        return implode("\n", $lines);
    }

    /** "started 2026-11-30 (log), deadline 2026-12-14" */
    public static function period(array $item): string
    {
        if (empty($item['started_at'])) {
            return 'not started yet, in time';
        }
        return 'started ' . Clock::formatAdmin(Clock::fromUtc($item['started_at']))
            . ' (' . ($item['start_source'] ?? '?') . '), deadline ' . Clock::formatAdmin(Clock::fromUtc($item['deadline']), false);
    }

    /**
     * The verification state with what staff should do.
     *
     * @param bool $markdown true: Markdown for a ticket note; false: HTML for the addon page
     */
    public static function verification(object $declaration, bool $markdown): string
    {
        $bold = fn (string $text) => $markdown ? '**' . $text . '**' : '<strong>' . Html::e($text) . '</strong>';
        $value = fn ($text) => $markdown ? self::literal($text) : Html::e($text);
        $plain = fn (string $text) => $markdown ? $text : Html::e($text);
        $match = json_decode((string) $declaration->match_info, true) ?: [];

        switch (Verification::of($declaration)) {
            case Verification::NotRequired:
                return $plain('not needed (logged-in account holder, receipt to the account address)');
            case Verification::Pending:
                return $bold('pending') . $plain(': confirmation request sent to the account address ') . $value($declaration->verification_email)
                    . $plain(' (client #' . (int) $declaration->matched_client_id . '), valid until '
                        . Clock::formatAdmin(Clock::fromUtc($declaration->verification_expires_at)) . '. Do not process before it is confirmed.');
            case Verification::Verified:
                return $plain('confirmed (') . $value($declaration->verified_by) . $plain(', ' . Clock::formatAdmin(Clock::fromUtc($declaration->verified_at)) . ')');
            case Verification::Expired:
                return $bold('expired') . $plain(': the confirmation link was not used.');
            case Verification::Unmatched:
                if (Receipt::of($declaration) === Receipt::Held) {
                    $why = 'sent without a captcha answer, so no confirmation request was sent';
                } elseif (!empty($match['client_id'])) {
                    $why = 'one possible client, #' . (int) $match['client_id'] . ', found by ' . implode(', ', $match['by'] ?? [])
                        . ' only: not enough to send a confirmation request automatically';
                } elseif (!empty($match['candidates'])) {
                    $why = 'several possible clients: #' . implode(', #', array_map('intval', $match['candidates']));
                } else {
                    $why = 'no client found from the data given';
                }
                return $bold('not confirmed') . $plain(' (' . $why . '). Identify the contract and the client, then send a confirmation link or mark it as verified on the addon page.');
        }
        return $plain((string) $declaration->verification_status);
    }

    private static function receipt(object $declaration): string
    {
        $email = self::literal($declaration->email);
        switch (Receipt::of($declaration)) {
            case Receipt::Sent:
                return 'sent to ' . $email;
            case Receipt::Held:
                return '**HELD**: the guest form came without a captcha answer (the browser did not load the captcha, or a bot). If the statement is genuine, send the receipt to ' . $email . ' with "Send the receipt again" on the addon page.';
            case Receipt::Failed:
                return '**NOT SENT** to ' . $email . ' (' . self::literal($declaration->receipt_error) . '). Send the receipt by hand or with "Send the receipt again" on the addon page.';
            default:
                return 'being sent to ' . $email;
        }
    }

    /** Inline code: shown as typed, never interpreted as Markdown or HTML. */
    private static function literal($text): string
    {
        $text = trim((string) preg_replace('/\s*\R\s*/u', ' / ', (string) $text));
        if ($text === '') {
            return '-';
        }
        preg_match_all('/`+/', $text, $runs);
        $fence = str_repeat('`', max(array_map('strlen', $runs[0] ?: [''])) + 1);
        return $fence . ' ' . $text . ' ' . $fence;
    }
}
