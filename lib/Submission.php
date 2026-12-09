<?php

namespace Withdrawal;

/**
 * A statement as sent from the page, before it is stored (see Withdrawals::submit).
 * Text values are already cleaned (Input) and within the length limits.
 */
final class Submission
{
    const MAX_NAME = 200;
    const MAX_EMAIL = 254;
    const MAX_SHORT = 100;
    const MAX_DETAILS = 2000;

    /**
     * @param array[] $orders selected orders as stored (Eligibility::select); [] for guests
     * @param array $identification see Statement
     * @param string $captcha Captcha::RESULT_*
     */
    private function __construct(
        public readonly Source $source,
        public readonly int $clientId,
        public readonly int $userId,
        public readonly int $adminId,
        public readonly string $name,
        public readonly string $email,
        public readonly string $language,
        public readonly array $orders,
        public readonly array $identification,
        public readonly string $ip,
        public readonly string $userAgent,
        public readonly string $captcha,
    ) {
    }

    /** The logged-in account holder (or staff logged in as the client: $adminId). */
    public static function client(int $clientId, int $userId, int $adminId, string $name, string $email, string $language, array $orders, string $otherContract, string $ip, string $userAgent): self
    {
        $identification = $otherContract !== '' ? ['details' => $otherContract, 'client' => true] : [];
        return new self(Source::Client, $clientId, $userId, $adminId, $name, $email, Lang::normalize($language), $orders, $identification, $ip, $userAgent, Captcha::RESULT_OK);
    }

    /** The guest form ($userId: a logged-in user who does not own the account). */
    public static function guest(int $userId, string $name, string $email, string $language, array $identification, string $ip, string $userAgent, string $captcha): self
    {
        return new self(Source::Guest, 0, $userId, 0, $name, $email, Lang::normalize($language), [], array_filter($identification, 'strlen'), $ip, $userAgent, $captcha);
    }

    /** Staff look at it before anything is mailed (see Receipt::Held). */
    public function isHeld(): bool
    {
        return $this->captcha === Captcha::RESULT_MISSING;
    }

    public function actor(): string
    {
        if ($this->source === Source::Guest) {
            return 'guest';
        }
        return 'client #' . $this->clientId . ($this->adminId ? ' (admin #' . $this->adminId . ' logged in as the client)' : '');
    }
}
