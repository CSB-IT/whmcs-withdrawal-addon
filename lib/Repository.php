<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Storage of the withdrawal statements. A statement, once stored, is never changed: only the
 * STATE_COLUMNS can be updated (through Withdrawals, which also writes the event log).
 *
 * The content hash covers CONTENT_COLUMNS. It is not keyed: it shows that a row was changed in
 * the database after submission (by mistake, or by a careless edit), but whoever can write the
 * table can also recompute it. The receipt e-mail the consumer holds is the stronger evidence.
 */
final class Repository
{
    const STATE_COLUMNS = [
        'matched_client_id', 'match_info',
        'verification_status', 'verification_email', 'verification_token_hash',
        'verification_expires_at', 'verified_at', 'verified_by',
        'ticket_id', 'ticket_tid',
        'receipt_status', 'receipt_sent_at', 'receipt_error',
        'processing_status', 'admin_notes',
    ];

    /** What the consumer submitted, and when. */
    const CONTENT_COLUMNS = [
        'reference', 'source', 'client_id', 'user_id', 'admin_id', 'name', 'email', 'language',
        'items', 'identification', 'statement', 'submitted_at', 'ip', 'user_agent',
    ];

    const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function newReference(): string
    {
        do {
            $reference = 'EL-';
            for ($i = 0; $i < 8; $i++) {
                $reference .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }
        } while (Capsule::table(Schema::T_DECLARATIONS)->where('reference', $reference)->exists());
        return $reference;
    }

    /** @param array<string, mixed> $content the CONTENT_COLUMNS; $state the initial state */
    public static function create(array $content, array $state): int
    {
        $row = [];
        foreach (self::CONTENT_COLUMNS as $column) {
            $row[$column] = $content[$column] ?? null;
        }
        $row['content_hash'] = self::contentHash($row);
        $row += array_intersect_key($state, array_flip(self::STATE_COLUMNS));
        $row['updated_at'] = Clock::nowUtcString();
        return (int) Capsule::table(Schema::T_DECLARATIONS)->insertGetId($row);
    }

    public static function find(int $id): ?object
    {
        return Capsule::table(Schema::T_DECLARATIONS)->where('id', $id)->first() ?: null;
    }

    public static function findPendingByToken(string $token): ?object
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = Capsule::table(Schema::T_DECLARATIONS)
            ->where('verification_token_hash', self::tokenHash($token))
            ->where('verification_status', Verification::Pending->value)
            ->first();
        if (!$row) {
            return null;
        }
        $expires = Clock::fromUtc($row->verification_expires_at);
        return ($expires && $expires >= Clock::now()) ? $row : null;
    }

    public static function tokenHash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function isIntact(object $row): bool
    {
        return hash_equals((string) $row->content_hash, self::contentHash((array) $row));
    }

    /** The client account of a statement: the logged-in client, or the one identified for a guest. */
    public static function clientId(object $row): int
    {
        return (int) ($row->client_id ?: $row->matched_client_id);
    }

    /**
     * Updates state columns only (anything else is ignored), and only while the columns in
     * $expect still hold the given values (null: IS NULL). Returns the number of rows changed:
     * 0 means someone else changed the statement in the meantime.
     */
    public static function updateState(int $id, array $changes, array $expect = []): int
    {
        $update = array_intersect_key($changes, array_flip(self::STATE_COLUMNS));
        if (!$update) {
            return 0;
        }
        $update['updated_at'] = Clock::nowUtcString();
        $query = Capsule::table(Schema::T_DECLARATIONS)->where('id', $id);
        foreach ($expect as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }
        return $query->update($update);
    }

    public static function addEvent(int $declarationId, string $actor, string $event, string $details = ''): void
    {
        Capsule::table(Schema::T_EVENTS)->insert([
            'declaration_id' => $declarationId,
            'created_at' => Clock::nowUtcString(),
            'actor' => mb_substr($actor, 0, 100),
            'event' => mb_substr($event, 0, 50),
            'details' => $details,
        ]);
    }

    /** @return object[] */
    public static function events(int $declarationId): array
    {
        return Capsule::table(Schema::T_EVENTS)
            ->where('declaration_id', $declarationId)
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @param array{processing?: ?Processing, verification?: ?Verification, source?: ?Source, from?: string, to?: string, q?: string} $filters
     * @return array{0: object[], 1: int} rows of the page, total count
     */
    public static function search(array $filters, int $page, int $perPage): array
    {
        $query = Capsule::table(Schema::T_DECLARATIONS);

        foreach (['processing' => 'processing_status', 'verification' => 'verification_status', 'source' => 'source'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $query->where($column, $filters[$filter]->value);
            }
        }
        if (!empty($filters['from'])) {
            $query->where('submitted_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->where('submitted_at', '<=', $filters['to']);
        }
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $term = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
            $query->where(function ($where) use ($term, $q) {
                $where->where('reference', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
                if (ctype_digit($q)) {
                    $where->orWhere('client_id', (int) $q)
                        ->orWhere('matched_client_id', (int) $q);
                }
            });
        }

        $total = (clone $query)->count();
        $rows = $query->orderBy('id', 'desc')
            ->offset(max(0, $page) * $perPage)
            ->limit($perPage)
            ->get()
            ->all();

        return [$rows, $total];
    }

    private static function contentHash(array $row): string
    {
        $content = [];
        foreach (self::CONTENT_COLUMNS as $column) {
            $value = $row[$column] ?? null;
            $content[$column] = $value === null ? null : (string) $value;
        }
        return hash('sha256', json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
