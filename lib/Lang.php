<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * The supported languages and the module's own client-facing texts (lang/<language>.php).
 * WHMCS does not document which addon language file it loads in the client area, and hooks and
 * e-mails need a given language anyway, so the module loads them itself: English first, the
 * requested language over it.
 *
 * Adding a language: a row in LANGUAGES, lang/<language>.php and the two e-mail template files
 * email-templates/<template> - <file>.html.
 */
final class Lang
{
    /**
     * WHMCS language name => iso: captcha widget language; file: suffix of the e-mail template
     * files; template: the language of the WHMCS e-mail template ('' is the master template);
     * family_first: the order of names.
     */
    const LANGUAGES = [
        'hungarian' => ['iso' => 'hu', 'file' => 'HU', 'template' => '', 'family_first' => true],
        'english' => ['iso' => 'en', 'file' => 'EN', 'template' => 'english', 'family_first' => false],
        'german' => ['iso' => 'de', 'file' => 'DE', 'template' => 'german', 'family_first' => false],
        'slovenian' => ['iso' => 'sl', 'file' => 'SL', 'template' => 'slovenian', 'family_first' => false],
    ];
    /** The portal's default language, and the language of the master e-mail templates. */
    const MASTER = 'hungarian';
    /** Missing texts and unsupported languages fall back to this one. */
    const FALLBACK = 'english';

    /** @var array<string, array<string, string>> */
    private static array $loaded = [];

    public static function normalize(?string $language): string
    {
        $language = strtolower(trim((string) $language));
        return isset(self::LANGUAGES[$language]) ? $language : self::FALLBACK;
    }

    /** Language of the current client-area visitor. */
    public static function current(): string
    {
        try {
            $language = \Lang::getName();
        } catch (\Throwable $e) {
            $language = $_SESSION['Language'] ?? null;
        }
        return self::normalize($language ?: Config::system('Language', self::MASTER));
    }

    /** Language of a client account (its own setting, or the system default). */
    public static function forClient(int $clientId): string
    {
        $language = null;
        if ($clientId > 0) {
            try {
                $language = Capsule::table('tblclients')->where('id', $clientId)->value('language');
            } catch (\Throwable $e) {
                $language = null;
            }
        }
        return self::normalize($language ?: Config::system('Language', self::MASTER));
    }

    public static function iso(string $language): string
    {
        return self::LANGUAGES[self::normalize($language)]['iso'];
    }

    /** The language column of the WHMCS e-mail template for a language. */
    public static function templateLanguage(string $language): string
    {
        return self::LANGUAGES[self::normalize($language)]['template'];
    }

    /** "master (Hungarian)" or "german", for the admin page. */
    public static function templateLabel(string $templateLanguage): string
    {
        return $templateLanguage === '' ? 'master (' . ucfirst(self::MASTER) . ')' : $templateLanguage;
    }

    public static function personName(string $language, string $first, string $last): string
    {
        $first = trim($first);
        $last = trim($last);
        return trim(self::LANGUAGES[self::normalize($language)]['family_first'] ? $last . ' ' . $first : $first . ' ' . $last);
    }

    /** @return array<string, string> */
    public static function strings(string $language): array
    {
        $language = self::normalize($language);
        if (!isset(self::$loaded[$language])) {
            $strings = self::loadFile(self::FALLBACK);
            if ($language !== self::FALLBACK) {
                $strings = array_merge($strings, self::loadFile($language));
            }
            self::$loaded[$language] = $strings;
        }
        return self::$loaded[$language];
    }

    public static function t(string $language, string $key, ...$args): string
    {
        $text = self::strings($language)[$key] ?? $key;
        return $args ? vsprintf($text, $args) : $text;
    }

    /** @return array<string, string> */
    private static function loadFile(string $language): array
    {
        $_ADDONLANG = [];
        $file = dirname(__DIR__) . '/lang/' . $language . '.php';
        if (is_file($file)) {
            include $file;
        }
        return $_ADDONLANG;
    }
}
