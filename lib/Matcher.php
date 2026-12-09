<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Finds the client account a guest statement belongs to. The result is only used internally
 * (confirmation request, admin page): the guest never learns whether anything matched.
 *
 * The confirmation request goes out automatically only when the match is strong: at least two
 * different details (e-mail, order number, invoice number, domain) point to the same single
 * account. One detail alone is easy to know or guess for a stranger (a domain is public, an
 * e-mail address is often known), and a confirmation request must not become a way to send the
 * company's mail to any customer. A weak match is shown to staff, who can send the link by hand.
 */
final class Matcher
{
    /**
     * @return array{client_id: int|null, by: string[], strong: bool, candidates: int[]}
     *   client_id: the only account found; by: which details matched it
     */
    public static function match(string $email, array $identification): array
    {
        $found = []; // client id => [how => true]
        $add = function ($clientIds, string $how) use (&$found) {
            foreach ($clientIds as $clientId) {
                if ((int) $clientId > 0) {
                    $found[(int) $clientId][$how] = true;
                }
            }
        };

        // the order number customers see (ordernum), not the internal, sequential order id
        $order = self::digits($identification['order'] ?? '');
        if ($order !== '') {
            $add(Capsule::table('tblorders')->where('ordernum', $order)->pluck('userid'), 'order');
        }

        // proformas show their id, invoices their invoice number
        $invoice = ltrim(trim((string) ($identification['invoice'] ?? '')), '#');
        if ($invoice !== '') {
            $query = Capsule::table('tblinvoices')->where('invoicenum', $invoice);
            if (ctype_digit($invoice)) {
                $query->orWhere('id', (int) $invoice);
            }
            $add($query->pluck('userid'), 'invoice');
        }

        $domain = self::domain($identification['domain'] ?? '');
        if ($domain !== '') {
            $add(Capsule::table('tbldomains')->where('domain', $domain)->pluck('userid'), 'domain');
            $add(Capsule::table('tblhosting')->where('domain', $domain)->pluck('userid'), 'domain');
        }

        if ($email !== '') {
            $add(Capsule::table('tblclients')->where('email', $email)->pluck('id'), 'email');
            try {
                // WHMCS 8 user logins: the accounts the user owns
                $add(Capsule::table('tblusers')
                    ->join('tblusers_clients', 'tblusers_clients.auth_user_id', '=', 'tblusers.id')
                    ->where('tblusers.email', $email)
                    ->where('tblusers_clients.owner', 1)
                    ->pluck('tblusers_clients.client_id'), 'email');
            } catch (\Throwable $e) {
                // no user tables
            }
        }

        $candidates = array_keys($found);
        $clientId = count($candidates) === 1 ? $candidates[0] : null;
        $by = $clientId ? array_keys($found[$clientId]) : [];

        return [
            'client_id' => $clientId,
            'by' => $by,
            'strong' => count($by) >= 2,
            'candidates' => $candidates,
        ];
    }

    private static function digits($value): string
    {
        $value = ltrim(trim((string) $value), '#');
        return ctype_digit($value) ? $value : '';
    }

    private static function domain($value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('#^[a-z]+://#', '', $value);
        $value = preg_replace('#[/?\#].*$#', '', $value);
        // accented names are stored as typed in WHMCS ("példa.hu"), so they are matched as typed
        return (string) preg_replace('/^www\./', '', $value);
    }
}
