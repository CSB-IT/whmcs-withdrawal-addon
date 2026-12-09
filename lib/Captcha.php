<?php

namespace Withdrawal;

/**
 * Captcha of the guest form, using the portal's own captcha settings (Setup > General Settings >
 * Security). WHMCS has no documented way to validate its captcha from an addon, so the module
 * reads the configured provider and keys and checks the token with the provider itself.
 *
 * Supported: reCAPTCHA v2 (checkbox and invisible), reCAPTCHA v3, hCaptcha (normal and
 * invisible). With the built-in image captcha, or with the captcha turned off, the form is
 * protected by the honeypot field and the rate limit only.
 *
 * A withdrawal must never be lost because of the captcha: when the provider cannot be reached
 * the statement is accepted (UNAVAILABLE), and when the browser sent no answer at all (the
 * captcha script was blocked or did not load) it is accepted but its receipt is held for staff
 * (MISSING, see Receipt::Held).
 */
final class Captcha
{
    const RECAPTCHA_VERIFY = 'https://www.google.com/recaptcha/api/siteverify';
    const HCAPTCHA_VERIFY = 'https://api.hcaptcha.com/siteverify';
    /** reCAPTCHA v3 action name, also used by the page script */
    const ACTION = 'withdrawal';

    const RESULT_OK = 'ok';
    const RESULT_INVALID = 'invalid';
    const RESULT_UNAVAILABLE = 'unavailable';
    const RESULT_MISSING = 'missing';

    /** @return array{provider: string, type: string, siteKey: string, secret: string, threshold: float}|null */
    private static function settings(): ?array
    {
        if (Config::system('CaptchaSetting') === '') {
            return null;
        }
        $type = Config::system('CaptchaType');
        if (in_array($type, ['recaptcha', 'invisible', 'recaptchav3'], true)) {
            $siteKey = Config::system('ReCAPTCHAPublicKey');
            $secret = Config::system('ReCAPTCHAPrivateKey');
            $threshold = (float) Config::system('ReCAPTCHAScoreThreshold', '0.5');
            $provider = 'recaptcha';
        } elseif (in_array($type, ['hcaptcha', 'hcaptcha-invisible'], true)) {
            $siteKey = Config::system('hCaptchaPublicKey');
            $secret = Config::system('hCaptchaPrivateKey');
            $threshold = (float) Config::system('hCaptchaScoreThreshold', '0.5');
            $provider = 'hcaptcha';
        } else {
            return null;
        }
        if ($siteKey === '' || $secret === '') {
            return null;
        }
        return [
            'provider' => $provider,
            'type' => $type,
            'siteKey' => $siteKey,
            'secret' => $secret,
            'threshold' => $threshold,
        ];
    }

    /** What the page script needs to render the widget; null when no captcha is shown. */
    public static function pageConfig(string $language, string $message): ?array
    {
        $settings = self::settings();
        if (!$settings) {
            return null;
        }
        return [
            'provider' => $settings['provider'],
            'mode' => in_array($settings['type'], ['invisible', 'hcaptcha-invisible'], true)
                ? 'invisible'
                : ($settings['type'] === 'recaptchav3' ? 'v3' : 'checkbox'),
            'siteKey' => $settings['siteKey'],
            'hl' => Lang::iso($language),
            'action' => self::ACTION,
            'message' => $message,
        ];
    }

    public static function verify(array $post, string $ip): string
    {
        $settings = self::settings();
        if (!$settings) {
            return self::RESULT_OK;
        }

        $field = $settings['provider'] === 'hcaptcha' ? 'h-captcha-response' : 'g-recaptcha-response';
        $token = trim(is_string($post[$field] ?? null) ? $post[$field] : '');
        if ($token === '') {
            return self::RESULT_MISSING;
        }
        if (strlen($token) > 10000) {
            return self::RESULT_INVALID;
        }

        $response = self::post($settings['provider'] === 'hcaptcha' ? self::HCAPTCHA_VERIFY : self::RECAPTCHA_VERIFY, [
            'secret' => $settings['secret'],
            'response' => $token,
            'remoteip' => $ip,
        ]);
        $data = $response === null ? null : json_decode($response, true);
        if (!is_array($data) || !array_key_exists('success', $data)) {
            return self::RESULT_UNAVAILABLE;
        }
        if (!$data['success']) {
            return self::RESULT_INVALID;
        }
        if ($settings['type'] === 'recaptchav3') {
            if (isset($data['score']) && (float) $data['score'] < $settings['threshold']) {
                return self::RESULT_INVALID;
            }
            if (isset($data['action']) && $data['action'] !== self::ACTION) {
                return self::RESULT_INVALID;
            }
        }
        return self::RESULT_OK;
    }

    private static function post(string $url, array $fields): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields, '', '&'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        return ($body === false || $status !== 200) ? null : (string) $body;
    }
}
