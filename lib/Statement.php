<?php

namespace Withdrawal;

/**
 * The text of a withdrawal statement, in the consumer's language. The plain text is stored with
 * the statement and goes into the ticket and the receipt.
 *
 * Identification: what the consumer typed to identify the contract (order, invoice, domain,
 * details), plus 'client' => true when the details are a logged-in client's "Other contract".
 */
final class Statement
{
    const IDENTIFICATION_FIELDS = ['order' => 'field_order', 'invoice' => 'field_invoice', 'domain' => 'field_domain', 'details' => 'field_details'];

    /** @param array[] $orders selected orders as stored (see Eligibility) */
    public static function text(string $language, string $name, string $email, array $orders, array $identification, string $submitted, string $reference): string
    {
        $lines = [Lang::t($language, 'statement_intro', $name)];
        foreach (self::itemLines($language, $orders) as $line) {
            $lines[] = '- ' . $line;
        }

        $idLines = self::identificationLines($language, $identification);
        if ($idLines) {
            $lines[] = Lang::t($language, 'statement_guest_ids');
            foreach ($idLines as $line) {
                $lines[] = '- ' . $line;
            }
        }

        $lines[] = Lang::t($language, 'statement_email', $email);
        $lines[] = Lang::t($language, 'statement_submitted', $submitted);
        $lines[] = Lang::t($language, 'statement_reference', $reference);

        return implode("\n", $lines);
    }

    /** @return string[] one line per withdrawn order or item */
    public static function itemLines(string $language, array $orders): array
    {
        $lines = [];
        foreach ($orders as $order) {
            if (!empty($order['whole'])) {
                $lines[] = Lang::t($language, 'statement_whole_order', $order['ordernum']);
            }
            foreach ($order['items'] as $item) {
                $lines[] = Lang::t($language, 'statement_item', Lang::t($language, 'type_' . $item['type']), $item['label'], $order['ordernum']);
            }
        }
        return $lines;
    }

    /**
     * @param bool $withDetails false: leave out the free text (for the account holder's
     *                          confirmation: it may have been written by anyone)
     * @return string[]
     */
    public static function identificationLines(string $language, array $identification, bool $withDetails = true): array
    {
        $lines = [];
        foreach (self::IDENTIFICATION_FIELDS as $field => $labelKey) {
            $value = trim((string) ($identification[$field] ?? ''));
            if ($value === '' || ($field === 'details' && !$withDetails)) {
                continue;
            }
            $label = Lang::t($language, $field === 'details' && !empty($identification['client']) ? 'other_contract_short' : $labelKey);
            $lines[] = $label . ': ' . preg_replace('/\s*\n\s*/', ' / ', $value);
        }
        return $lines;
    }

    public static function hasDetails(array $identification): bool
    {
        return trim((string) ($identification['details'] ?? '')) !== '';
    }

    /** @return array[] the stored orders of a statement */
    public static function orders(object $declaration): array
    {
        return json_decode((string) $declaration->items, true) ?: [];
    }

    public static function identification(object $declaration): array
    {
        return json_decode((string) $declaration->identification, true) ?: [];
    }
}
