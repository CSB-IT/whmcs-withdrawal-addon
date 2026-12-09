<?php

namespace Withdrawal;

/**
 * Request input. Text fields are decoded from WHMCS's input encoding (see Html) and cleaned so
 * that they can always be stored: valid UTF-8, no control characters, no 4-byte characters
 * (the WHMCS tables use the 3-byte utf8 character set, where those would fail the insert).
 */
final class Input
{
    public static function post(string $field): string
    {
        $value = $_POST[$field] ?? '';
        return is_string($value) ? Html::decode($value) : '';
    }

    public static function get(string $field): string
    {
        $value = $_GET[$field] ?? '';
        return is_string($value) ? Html::decode($value) : '';
    }

    /** @return string[] the string values of a posted list (items[]) */
    public static function postList(string $field): array
    {
        $values = $_POST[$field] ?? [];
        return is_array($values) ? array_values(array_map([Html::class, 'decode'], array_filter($values, 'is_string'))) : [];
    }

    public static function clean(string $value, bool $multiline = false): string
    {
        $value = mb_scrub($value, 'UTF-8');
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        // control characters out; line breaks only where allowed
        $value = preg_replace($multiline ? '/[^\P{C}\n]/u' : '/\p{C}/u', '', $value) ?? '';
        $value = preg_replace('/[\x{10000}-\x{10FFFF}]/u', "\u{FFFD}", $value) ?? '';
        return trim($value);
    }

    public static function userAgent(): string
    {
        return mb_substr(self::clean((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 500);
    }

    /** The visitor's address, as WHMCS determines it (it knows the portal's trusted proxies). */
    public static function ip(): string
    {
        $ip = '';
        try {
            if (is_callable(['\WHMCS\Utility\Environment\CurrentRequest', 'getIP'])) {
                $ip = (string) \WHMCS\Utility\Environment\CurrentRequest::getIP();
            }
        } catch (\Throwable $e) {
            $ip = '';
        }
        if ($ip === '') {
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}
