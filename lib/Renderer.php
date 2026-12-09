<?php

namespace Withdrawal;

/**
 * Renders an e-mail template (Smarty syntax, as in Setup > Email Templates) for the mails the
 * module sends without the SendEmail API. User-supplied data only ever arrives as assigned
 * variables, never as template source, so it cannot inject Smarty code.
 */
final class Renderer
{
    public static function render(string $template, array $vars): string
    {
        if (class_exists('\Smarty')) {
            try {
                $smarty = new \Smarty();
                $dir = rtrim(sys_get_temp_dir(), '/\\') . '/withdrawal_smarty';
                $smarty->setCompileDir($dir);
                $smarty->setCacheDir($dir);
                $smarty->caching = 0;
                $smarty->assign($vars);
                // "eval:" templates are compiled in memory, nothing is written to disk
                return (string) $smarty->fetch('eval:' . $template);
            } catch (\Throwable $e) {
                logActivity('Withdrawal: Smarty could not render an e-mail, using the simple renderer: ' . $e->getMessage());
            }
        }
        return self::simple($template, $vars);
    }

    /** Fallback: replaces {$name} only; {if $x}…{else}…{/if} keeps the first branch when $x is set. */
    private static function simple(string $template, array $vars): string
    {
        $template = preg_replace_callback(
            '/\{if \$(\w+)\}(.*?)(?:\{else\}(.*?))?\{\/if\}/s',
            fn ($m) => !empty($vars[$m[1]]) ? $m[2] : ($m[3] ?? ''),
            $template
        );
        return (string) preg_replace_callback(
            '/\{\$(\w+)\}/',
            fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : '',
            $template
        );
    }
}
