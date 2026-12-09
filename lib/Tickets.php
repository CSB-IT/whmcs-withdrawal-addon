<?php

namespace Withdrawal;

/**
 * The ticket of a statement, in the department chosen in the module settings. The ticket message
 * is the statement itself, as plain text (the client can see it); everything internal goes into
 * ticket notes (Markdown, see StaffText). No ticket e-mail is sent: the module sends its own
 * receipt.
 */
final class Tickets
{
    /**
     * @return array{0: int, 1: string} ticket id, ticket number
     * @throws \RuntimeException when no department is set or WHMCS refuses
     */
    public static function open(object $declaration): array
    {
        $departmentId = Config::departmentId();
        if ($departmentId <= 0) {
            throw new \RuntimeException('no ticket department is selected in the module settings');
        }

        $params = [
            'deptid' => $departmentId,
            'subject' => Lang::t((string) $declaration->language, 'ticket_subject', $declaration->reference),
            'message' => (string) $declaration->statement,
            'markdown' => false,
            'priority' => 'High',
            'noemail' => true,
        ];

        if (Source::of($declaration) === Source::Client) {
            $params['clientid'] = (int) $declaration->client_id;
            // link the ticket to the first withdrawn service
            foreach (Statement::orders($declaration) as $order) {
                foreach ($order['items'] as $item) {
                    if ($item['type'] === 'service') {
                        $params['serviceid'] = (int) $item['id'];
                        break 2;
                    }
                }
            }
        } else {
            $params['name'] = (string) $declaration->name;
            $params['email'] = (string) $declaration->email;
        }

        $result = Api::call('OpenTicket', $params);
        return [(int) $result['id'], (string) ($result['tid'] ?? '')];
    }

    /** Adds an internal note; best effort (a failure is logged, never thrown). */
    public static function addNote(object $declaration, string $markdown): void
    {
        if (!(int) $declaration->ticket_id) {
            return;
        }
        try {
            Api::call('AddTicketNote', [
                'ticketid' => (int) $declaration->ticket_id,
                'message' => $markdown,
                'markdown' => true,
            ]);
        } catch (\Throwable $e) {
            logActivity('Withdrawal: could not add a note to ticket #' . $declaration->ticket_tid . ': ' . $e->getMessage());
        }
    }
}
