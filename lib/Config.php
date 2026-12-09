<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Module settings (Setup > Addon Modules), WHMCS system settings and the module's addresses.
 */
final class Config
{
    const MODULE = 'withdrawal';

    /** @var array<string, string|null> */
    private static array $cache = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (!array_key_exists($key, self::$cache)) {
            $value = null;
            try {
                $value = \WHMCS\Module\Addon\Setting::getSettingValueForModule(self::MODULE, $key);
            } catch (\Throwable $e) {
                // the documented class is missing: read the settings table directly
                try {
                    $value = Capsule::table('tbladdonmodules')
                        ->where('module', self::MODULE)
                        ->where('setting', $key)
                        ->value('value');
                } catch (\Throwable $e) {
                    $value = null;
                }
            }
            self::$cache[$key] = $value === null ? null : (string) $value;
        }

        $value = self::$cache[$key];
        return ($value === null || trim($value) === '') ? $default : trim($value);
    }

    public static function int(string $key, int $default, int $min = 0): int
    {
        $value = self::get($key);
        if ($value === null || !preg_match('/^\d+$/', $value)) {
            return $default;
        }
        return max($min, (int) $value);
    }

    /**
     * A comma separated list of ids, e.g. "24, 25". Entries starting with "a" are product addon
     * ids ("a3"), the others product ids.
     *
     * @return array{products: int[], addons: int[]}
     */
    public static function idList(string $key): array
    {
        $result = ['products' => [], 'addons' => []];
        foreach (preg_split('/[\s,;]+/', (string) self::get($key, ''), -1, PREG_SPLIT_NO_EMPTY) as $entry) {
            if (preg_match('/^a(\d+)$/i', $entry, $m)) {
                $result['addons'][] = (int) $m[1];
            } elseif (preg_match('/^\d+$/', $entry)) {
                $result['products'][] = (int) $entry;
            }
        }
        return $result;
    }

    public static function departmentId(): int
    {
        return self::int('department_id', 0);
    }

    /** Admin username the localAPI calls run as; null = the WHMCS default. */
    public static function apiAdmin(): ?string
    {
        return self::get('api_admin');
    }

    public static function system(string $setting, string $default = ''): string
    {
        try {
            $value = \WHMCS\Config\Setting::getValue($setting);
        } catch (\Throwable $e) {
            $value = null;
        }
        return ($value === null || $value === '') ? $default : (string) $value;
    }

    public static function systemUrl(): string
    {
        return rtrim(self::system('SystemURL'), '/') . '/';
    }

    /** The stable public address of the withdrawal function (goes into the terms of service). */
    public static function publicUrl(array $query = []): string
    {
        return self::systemUrl() . 'index.php?' . http_build_query(['m' => self::MODULE] + $query, '', '&');
    }

    /** The client area page, relative (for links and redirects within the portal). */
    public static function pageUrl(array $query = []): string
    {
        return 'index.php?' . http_build_query(['m' => self::MODULE] + $query, '', '&');
    }

    /** The addon page in the admin area, absolute (for ticket notes). */
    public static function adminUrl(array $query = []): string
    {
        return self::systemUrl() . self::adminFolder() . '/addonmodules.php?'
            . http_build_query(['module' => self::MODULE] + $query, '', '&');
    }

    /** The admin folder name (customisable in WHMCS). */
    private static function adminFolder(): string
    {
        try {
            if (class_exists('\App') && is_callable(['\App', 'get_admin_folder_name'])) {
                $folder = (string) \App::get_admin_folder_name();
                if ($folder !== '') {
                    return $folder;
                }
            }
        } catch (\Throwable $e) {
            // fall through
        }
        global $customadminpath;
        return !empty($customadminpath) ? (string) $customadminpath : 'admin';
    }
}
