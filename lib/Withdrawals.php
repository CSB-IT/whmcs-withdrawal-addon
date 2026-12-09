<?php

namespace Withdrawal;

use DateTimeImmutable;
use WHMCS\Database\Capsule;

/**
 * Everything that happens to a withdrawal statement. This is the only place that changes one:
 * each change updates the state columns and writes the event log in one transaction (record()),
 * guarded by the state it was based on, so two parallel requests cannot both apply.
 *
 * Errors: the staff actions throw \DomainException with a message for staff when they are not
 * allowed; after a statement is stored nothing may fail the consumer's request, so the steps
 * that follow it log their own failure (step()). Mails and ticket notes are best effort and say
 * so in the event log.
 *
 * Nothing here cancels, suspends or deletes a service, or refunds anything: staff do that by hand.
 */
final class Withdrawals
{
    /** The refund is due within this many days of the submission. */
    const REFUND_DAYS = 14;

    /**
     * Stores a statement and sends the receipt. Returns the statement id; the rest (confirmation
     * request, ticket) is afterSubmit(), run once the consumer has their answer.
     */
    public static function submit(Submission $s): int
    {
        $now = Clock::now();
        $reference = Repository::newReference();

        $statement = Statement::text(
            language: $s->language,
            name: $s->name,
            email: $s->email,
            orders: $s->orders,
            identification: $s->identification,
            submitted: Clock::formatLocal($now, $s->language),
            reference: $reference,
        );

        // who must confirm the statement
        $match = null;
        if ($s->source === Source::Client) {
            $matchedClientId = $s->clientId;
            $verification = Mailer::isAccountAddress($s->clientId, $s->email) ? Verification::NotRequired : Verification::Pending;
        } else {
            try {
                $match = Matcher::match($s->email, $s->identification);
            } catch (\Throwable $e) {
                $match = ['client_id' => null, 'by' => [], 'strong' => false, 'candidates' => [], 'error' => $e->getMessage()];
            }
            $matchedClientId = $match['client_id'];
            $verification = ($matchedClientId && $match['strong'] && !$s->isHeld()) ? Verification::Pending : Verification::Unmatched;
        }

        $id = Repository::create([
            'reference' => $reference,
            'source' => $s->source->value,
            'client_id' => $s->source === Source::Client ? $s->clientId : null,
            'user_id' => $s->userId ?: null,
            'admin_id' => $s->adminId ?: null,
            'name' => $s->name,
            'email' => $s->email,
            'language' => $s->language,
            'items' => json_encode($s->orders, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'identification' => $s->identification ? json_encode($s->identification, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'statement' => $statement,
            'submitted_at' => $now->format(Clock::DB_FORMAT),
            'ip' => $s->ip,
            'user_agent' => $s->userAgent,
        ], [
            'matched_client_id' => $matchedClientId,
            'match_info' => $match ? json_encode($match) : null,
            'verification_status' => $verification->value,
            'receipt_status' => ($s->isHeld() ? Receipt::Held : Receipt::Pending)->value,
            'processing_status' => Processing::New->value,
        ]);

        // The statement is stored: from here on nothing may fail the request, or the consumer
        // would send it again.
        self::step($id, 'event', function () use ($id, $s, $reference, $verification) {
            $notes = [
                Captcha::RESULT_UNAVAILABLE => '; the captcha provider could not be reached, the captcha was not checked',
                Captcha::RESULT_MISSING => '; sent without a captcha answer: the receipt is held for staff',
            ];
            Repository::addEvent($id, $s->actor(), 'submitted', 'Statement ' . $reference . ' received; verification: ' . $verification->value . ($notes[$s->captcha] ?? ''));
            logActivity('Withdrawal statement ' . $reference . ' received (' . strtolower($s->source->label()) . ')', $s->clientId);
        });
        if (!$s->isHeld()) {
            // acknowledgement of receipt, without undue delay
            self::step($id, 'receipt', fn () => self::deliverReceipt(Repository::find($id), $s->actor()));
        }
        return $id;
    }

    /** After submit(): the confirmation request and the ticket for staff. */
    public static function afterSubmit(int $id): void
    {
        self::step($id, 'verification', function () use ($id) {
            $declaration = Repository::find($id);
            if (Verification::of($declaration) === Verification::Pending) {
                self::requestVerification($declaration, (int) $declaration->matched_client_id, 'system');
            }
        });
        self::step($id, 'ticket', fn () => self::openTicket(Repository::find($id), 'system'));
    }

    // ------------------------------------------------------------------ steps of a statement

    public static function deliverReceipt(object $declaration, string $actor): bool
    {
        $result = Mailer::sendReceipt($declaration);
        if ($result['ok']) {
            self::record($declaration, $actor, [['receipt_sent', 'To ' . $declaration->email . ' via ' . $result['via']]], [
                'receipt_status' => Receipt::Sent->value,
                'receipt_sent_at' => Clock::nowUtcString(),
                'receipt_error' => null,
            ]);
            return true;
        }
        self::record($declaration, $actor, [['receipt_failed', 'To ' . $declaration->email . ' via ' . $result['via'] . ': ' . $result['error']]], [
            'receipt_status' => Receipt::Failed->value,
            'receipt_error' => $result['via'] . ': ' . $result['error'],
        ], [], 'Withdrawal statement ' . $declaration->reference . ': the receipt could NOT be sent to ' . $declaration->email
            . ' (' . $result['via'] . ': ' . $result['error'] . '). Send it by hand.');
        return false;
    }

    /** Creates a new one-time link and mails it to the account's registered address. */
    public static function requestVerification(object $declaration, int $clientId, string $actor): bool
    {
        $token = bin2hex(random_bytes(32));
        $expires = Clock::now()->modify('+' . Config::int('verification_days', 7, 1) . ' days');
        $accountEmail = (string) Capsule::table('tblclients')->where('id', $clientId)->value('email');

        $created = self::record($declaration, $actor, [['verification_requested', 'Confirmation link for the account address ' . $accountEmail
            . ' (client #' . $clientId . '), valid until ' . Clock::formatAdmin($expires) . ' ' . Clock::zoneName()]], [
            'matched_client_id' => $clientId,
            'verification_status' => Verification::Pending->value,
            'verification_email' => $accountEmail,
            'verification_token_hash' => Repository::tokenHash($token),
            'verification_expires_at' => Clock::toUtcString($expires),
        ], ['verification_status' => $declaration->verification_status, 'verification_token_hash' => $declaration->verification_token_hash]);
        if (!$created) {
            throw new \DomainException('The statement was changed in the meantime; reload the page and try again.');
        }

        $result = Mailer::sendVerification($declaration, $clientId, $token, $expires);
        if (!$result['ok']) {
            self::event((int) $declaration->id, $actor, 'verification_mail_failed', $result['via'] . ': ' . $result['error']);
            logActivity('Withdrawal statement ' . $declaration->reference . ': the confirmation request could not be sent: ' . $result['error'], $clientId);
        }
        return $result['ok'];
    }

    public static function openTicket(object $declaration, string $actor): void
    {
        if ((int) $declaration->ticket_id) {
            throw new \DomainException('The statement already has a ticket.');
        }
        [$ticketId, $tid] = Tickets::open($declaration);
        $recorded = self::record($declaration, $actor, [['ticket_opened', 'Ticket #' . $tid]],
            ['ticket_id' => $ticketId, 'ticket_tid' => $tid], ['ticket_id' => null]);
        if (!$recorded) {
            logActivity('Withdrawal statement ' . $declaration->reference . ': ticket #' . $tid . ' was opened, but the statement already had a ticket. Close the extra one.');
            return;
        }
        $declaration = Repository::find((int) $declaration->id);
        Tickets::addNote($declaration, StaffText::internalNote($declaration));
    }

    /** The account holder confirmed with the link (POST from the confirmation page). */
    public static function confirm(object $declaration, string $token): bool
    {
        return self::record($declaration, 'account holder', [['verified', 'Confirmed with the link sent to ' . $declaration->verification_email]], [
            'verification_status' => Verification::Verified->value,
            'verified_at' => Clock::nowUtcString(),
            'verified_by' => 'link',
            'verification_token_hash' => null,
        ], [
            'verification_status' => Verification::Pending->value,
            'verification_token_hash' => Repository::tokenHash($token),
        ], 'Withdrawal statement ' . $declaration->reference . ' confirmed by the account holder',
            '**' . $declaration->reference . ': confirmed by the account holder** with the link sent to the account address. The statement can be processed now.');
    }

    /** Daily: pending confirmation requests whose link expired. */
    public static function expirePending(): int
    {
        $rows = Capsule::table(Schema::T_DECLARATIONS)
            ->where('verification_status', Verification::Pending->value)
            ->where('verification_expires_at', '<', Clock::nowUtcString())
            ->get();
        $expired = 0;
        foreach ($rows as $row) {
            // a new link sent in the meantime changes the hash: then this one is left alone
            $expired += (int) self::record($row, 'system', [['verification_expired', 'The confirmation link expired unused']], [
                'verification_status' => Verification::Expired->value,
                'verification_token_hash' => null,
            ], [
                'verification_status' => Verification::Pending->value,
                'verification_token_hash' => $row->verification_token_hash,
            ], null, '**' . $row->reference . ': the confirmation link expired unused.** Contact the client, then mark the statement as verified by hand on the addon page, or send a new link from there.');
        }
        return $expired;
    }

    // ------------------------------------------------------------------ staff actions (addon page)

    /** @return bool whether anything changed */
    public static function setProcessing(object $declaration, Processing $status, string $notes, string $admin): bool
    {
        if ($status->requiresVerification() && !Verification::of($declaration)->allowsProcessing()) {
            throw new \DomainException('This statement is not verified yet: it cannot be processed. Wait for the confirmation, or mark it as verified by hand once you have identified the client.');
        }
        if ($status === Processing::Rejected && $notes === '') {
            throw new \DomainException('Write in the notes why the statement is rejected.');
        }

        $old = Processing::from((string) $declaration->processing_status);
        $changes = [];
        $events = [];
        if ($status !== $old) {
            $changes['processing_status'] = $status->value;
            $events[] = ['status', $old->value . ' → ' . $status->value];
        }
        if ($notes !== (string) $declaration->admin_notes) {
            $changes['admin_notes'] = $notes;
            $events[] = ['notes', $notes];
        }
        if (!$changes) {
            return false;
        }

        $statusChanged = isset($changes['processing_status']);
        $done = self::record($declaration, 'admin ' . $admin, $events, $changes,
            ['processing_status' => $old->value, 'admin_notes' => $declaration->admin_notes],
            $statusChanged ? 'Withdrawal statement ' . $declaration->reference . ': status ' . $status->value . ' (' . $admin . ')' : null,
            $statusChanged ? '**' . $declaration->reference . '**: status set to *' . $status->label() . '* by ' . $admin . ($notes !== '' ? "\n\n" . $notes : '') : null);
        if (!$done) {
            throw new \DomainException('The statement was changed in the meantime; reload the page and try again.');
        }
        return true;
    }

    public static function verifyManually(object $declaration, ?int $clientId, string $admin, string $reason): void
    {
        if ($reason === '') {
            throw new \DomainException('Write down how the client and the contract were identified.');
        }
        if (Verification::of($declaration)->allowsProcessing()) {
            throw new \DomainException('The statement is already verified.');
        }
        if ($clientId && !Capsule::table('tblclients')->where('id', $clientId)->exists()) {
            throw new \DomainException('Client #' . $clientId . ' does not exist.');
        }

        $state = [
            'verification_status' => Verification::Verified->value,
            'verified_at' => Clock::nowUtcString(),
            'verified_by' => mb_substr('admin ' . $admin, 0, 100),
            'verification_token_hash' => null,
        ] + ($clientId ? ['matched_client_id' => $clientId] : []);
        $details = 'Marked as verified by hand' . ($clientId ? ' (client #' . $clientId . ')' : '') . ': ' . $reason;

        $done = self::record($declaration, 'admin ' . $admin, [['verified', $details]], $state,
            ['verification_status' => $declaration->verification_status],
            'Withdrawal statement ' . $declaration->reference . ' marked as verified by hand: ' . $reason,
            '**' . $declaration->reference . ': marked as verified by ' . $admin . '.** ' . $reason);
        if (!$done) {
            throw new \DomainException('The statement was changed in the meantime; reload the page and try again.');
        }
    }

    public static function resendVerification(object $declaration, ?int $clientId, string $admin): void
    {
        if (Verification::of($declaration)->allowsProcessing()) {
            throw new \DomainException('The statement is already verified.');
        }
        $clientId = $clientId ?: (int) $declaration->matched_client_id;
        if ($clientId <= 0 || !Capsule::table('tblclients')->where('id', $clientId)->exists()) {
            throw new \DomainException('Give the id of the client account the confirmation request should go to.');
        }
        if (!self::requestVerification($declaration, $clientId, 'admin ' . $admin)) {
            throw new \DomainException('The confirmation request could not be sent; see the event log below.');
        }
        Tickets::addNote($declaration, '**' . $declaration->reference . '**: new confirmation request sent to client #' . $clientId . ' by ' . $admin . '.');
    }

    public static function resendReceipt(object $declaration, string $admin): void
    {
        if (!self::deliverReceipt($declaration, 'admin ' . $admin)) {
            throw new \DomainException('The receipt could not be sent; see the event log below. Send it by hand from your mailbox and note it here.');
        }
        Tickets::addNote($declaration, '**' . $declaration->reference . '**: receipt sent to the address in the statement by ' . $admin . '.');
    }

    // ------------------------------------------------------------------ facts

    public static function refundDue(object $declaration): ?DateTimeImmutable
    {
        $submitted = Clock::fromUtc($declaration->submitted_at);
        return $submitted ? $submitted->modify('+' . self::REFUND_DAYS . ' days') : null;
    }

    /** Per item: was the statement sent within the period? Items not started yet are always in time; null: unknown. */
    public static function inTime(object $declaration, array $item): ?bool
    {
        if (empty($item['deadline'])) {
            return true;
        }
        $deadline = Clock::fromUtc($item['deadline']);
        $submitted = Clock::fromUtc($declaration->submitted_at);
        return $deadline && $submitted ? $submitted <= $deadline : null;
    }

    // ------------------------------------------------------------------ internals

    /**
     * Applies a change: the state columns and the events in one transaction, only while the
     * columns in $expect still hold the values the change was based on. Then the activity log
     * line and the ticket note, best effort.
     *
     * @param array<array{0: string, 1: string}> $events event, details
     * @return bool false when the statement had changed in the meantime (nothing was done)
     */
    private static function record(object $declaration, string $actor, array $events, array $state = [], array $expect = [], ?string $activity = null, ?string $ticketNote = null): bool
    {
        $id = (int) $declaration->id;
        $applied = Capsule::connection()->transaction(function () use ($id, $actor, $events, $state, $expect) {
            if ($state && Repository::updateState($id, $state, $expect) === 0 && $expect) {
                return false;
            }
            foreach ($events as [$event, $details]) {
                Repository::addEvent($id, $actor, $event, $details);
            }
            return true;
        });
        if (!$applied) {
            return false;
        }
        if ($activity !== null) {
            logActivity($activity, (int) ($state['matched_client_id'] ?? Repository::clientId($declaration)));
        }
        if ($ticketNote !== null) {
            Tickets::addNote($declaration, $ticketNote);
        }
        return true;
    }

    /** One step after the statement was stored: a failure is logged, never thrown. */
    private static function step(int $id, string $name, callable $step): void
    {
        try {
            $step();
        } catch (\Throwable $e) {
            self::event($id, 'system', $name . '_error', $e->getMessage());
            logActivity('Withdrawal statement #' . $id . ': ' . $name . ' step failed: ' . $e->getMessage());
        }
    }

    /** An event outside a change (e.g. a failure): best effort. */
    private static function event(int $id, string $actor, string $event, string $details): void
    {
        try {
            Repository::addEvent($id, $actor, $event, $details);
        } catch (\Throwable $e) {
            logActivity('Withdrawal: could not write the event log of statement #' . $id . ': ' . $e->getMessage());
        }
    }
}
