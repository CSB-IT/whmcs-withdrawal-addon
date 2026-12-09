<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Rate limits per IP address and hour. Only a hash of the address is kept, for KEEP_HOURS.
 * A broken limiter never blocks a withdrawal.
 */
final class RateLimiter
{
    const KEEP_HOURS = 48;
    const WINDOW_SECONDS = 3600;

    /** Attempts per IP and hour. 'guest' comes from the module settings. */
    const LIMITS = [
        'client' => 10,       // logged-in statements
        'guest' => 5,         // guest statements (default of the setting)
        'verify' => 30,       // confirmation attempts
        'captcha_fail' => 30, // failed captchas and honeypot hits
        // guest statements without a captcha answer, all addresses together (ALL_ADDRESSES)
        'held' => 10,
    ];
    /** The "address" of the limits that count all visitors together. */
    const ALL_ADDRESSES = '*';

    public static function allowed(string $action, string $ip): bool
    {
        $limit = $action === 'guest' ? Config::int('guest_rate_limit', self::LIMITS['guest']) : self::LIMITS[$action];
        if ($limit <= 0) {
            return true;
        }
        $since = Clock::now()->modify('-' . self::WINDOW_SECONDS . ' seconds')->format(Clock::DB_FORMAT);
        try {
            $count = Capsule::table(Schema::T_ATTEMPTS)
                ->where('ip_hash', self::hash($ip))
                ->where('action', $action)
                ->where('created_at', '>=', $since)
                ->count();
        } catch (\Throwable $e) {
            logActivity('Withdrawal: rate limiter error: ' . $e->getMessage());
            return true;
        }
        return $count < $limit;
    }

    public static function record(string $action, string $ip): void
    {
        try {
            Capsule::table(Schema::T_ATTEMPTS)->insert([
                'ip_hash' => self::hash($ip),
                'action' => $action,
                'created_at' => Clock::nowUtcString(),
            ]);
        } catch (\Throwable $e) {
            logActivity('Withdrawal: rate limiter error: ' . $e->getMessage());
        }
    }

    public static function purge(): int
    {
        $before = Clock::now()->modify('-' . self::KEEP_HOURS . ' hours')->format(Clock::DB_FORMAT);
        return Capsule::table(Schema::T_ATTEMPTS)->where('created_at', '<', $before)->delete();
    }

    private static function hash(string $ip): string
    {
        return hash('sha256', 'withdrawal|' . $ip);
    }
}
