<?php

namespace Withdrawal;

/** WHMCS localAPI calls, run as the admin user given in the module settings. */
final class Api
{
    /** @throws \RuntimeException with WHMCS's message when the call does not succeed */
    public static function call(string $command, array $params): array
    {
        $result = localAPI($command, $params, Config::apiAdmin() ?? '');
        if (!is_array($result) || ($result['result'] ?? '') !== 'success') {
            throw new \RuntimeException($command . ': ' . (string) ($result['message'] ?? 'unknown error'));
        }
        return $result;
    }
}
