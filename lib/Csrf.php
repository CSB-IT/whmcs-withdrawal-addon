<?php

namespace Withdrawal;

/**
 * The module's own CSRF token, one per session and area (client, admin). WHMCS's own token is
 * added to the forms as well, where WHMCS checks it.
 */
final class Csrf
{
    const FIELD = 'withdrawal_csrf';

    public static function token(string $sessionKey): string
    {
        if (empty($_SESSION[$sessionKey]) || !is_string($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
        }
        return $_SESSION[$sessionKey];
    }

    public static function check(string $sessionKey): bool
    {
        $sent = $_POST[self::FIELD] ?? '';
        $expected = $_SESSION[$sessionKey] ?? '';
        return is_string($sent) && is_string($expected) && $expected !== '' && hash_equals($expected, $sent);
    }

    public static function field(string $sessionKey): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . Html::e(self::token($sessionKey)) . '">';
    }
}
