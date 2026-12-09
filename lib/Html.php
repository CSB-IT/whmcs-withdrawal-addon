<?php

namespace Withdrawal;

/**
 * HTML output and WHMCS's input encoding.
 *
 * WHMCS runs every request variable through htmlspecialchars before any module sees it, and
 * stores names (client, product) that way too. The module therefore decodes such text once where
 * it comes in (Input, decode()) and escapes it once where it goes out (e()).
 */
final class Html
{
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Text from WHMCS (request or database) as the person typed it: "R&amp;D" becomes "R&D". */
    public static function decode($value): string
    {
        return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML401, 'UTF-8');
    }

    /** Plain text with line breaks. */
    public static function text(string $text): string
    {
        return nl2br(self::e($text), false);
    }

    /** @param string[] $lines plain text; '' when there are none */
    public static function list(array $lines): string
    {
        if (!$lines) {
            return '';
        }
        return '<ul>' . implode('', array_map(fn ($line) => '<li>' . self::e($line) . '</li>', $lines)) . '</ul>';
    }
}
