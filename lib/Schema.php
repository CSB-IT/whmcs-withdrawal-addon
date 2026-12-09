<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * The module's tables. They are created only when missing, so activation and upgrades never touch
 * existing data, and nothing here ever drops a table: the statements are kept.
 */
final class Schema
{
    const T_DECLARATIONS = 'mod_withdrawal_declarations';
    const T_EVENTS = 'mod_withdrawal_events';
    const T_ITEM_STARTS = 'mod_withdrawal_item_starts';
    const T_ATTEMPTS = 'mod_withdrawal_attempts';

    /** Table prefix of the module's earlier id ("elallas"): its tables are taken over, see install(). */
    const LEGACY_PREFIX = 'mod_elallas_';

    public static function install(): void
    {
        $schema = Capsule::schema();

        // a portal that ran the module under its earlier id keeps its statements: rename those tables
        foreach ([self::T_DECLARATIONS, self::T_EVENTS, self::T_ITEM_STARTS, self::T_ATTEMPTS] as $table) {
            $legacy = self::LEGACY_PREFIX . substr($table, strlen('mod_withdrawal_'));
            if (!$schema->hasTable($table) && $schema->hasTable($legacy)) {
                $schema->rename($legacy, $table);
            }
        }

        if (!$schema->hasTable(self::T_DECLARATIONS)) {
            $schema->create(self::T_DECLARATIONS, function ($table) {
                $table->increments('id');
                $table->string('reference', 20)->unique();
                // the statement as submitted (Repository::CONTENT_COLUMNS): never updated
                $table->string('source', 10);
                $table->unsignedInteger('client_id')->nullable()->index();
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('admin_id')->nullable();
                $table->string('name', 255);
                $table->string('email', 255);
                $table->string('language', 32);
                $table->mediumText('items');
                $table->text('identification')->nullable();
                $table->mediumText('statement');
                $table->dateTime('submitted_at')->index();
                $table->string('ip', 45);
                $table->string('user_agent', 500);
                $table->char('content_hash', 64);
                // state (Repository::STATE_COLUMNS), changed by the module and by staff
                $table->unsignedInteger('matched_client_id')->nullable()->index();
                $table->text('match_info')->nullable();
                $table->string('verification_status', 20)->index();
                $table->string('verification_email', 255)->nullable();
                $table->char('verification_token_hash', 64)->nullable()->index();
                $table->dateTime('verification_expires_at')->nullable();
                $table->dateTime('verified_at')->nullable();
                $table->string('verified_by', 100)->nullable();
                $table->unsignedInteger('ticket_id')->nullable();
                $table->string('ticket_tid', 32)->nullable();
                $table->string('receipt_status', 20)->default(Receipt::Pending->value);
                $table->dateTime('receipt_sent_at')->nullable();
                $table->text('receipt_error')->nullable();
                $table->string('processing_status', 20)->default(Processing::New->value)->index();
                $table->text('admin_notes')->nullable();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (!$schema->hasTable(self::T_EVENTS)) {
            $schema->create(self::T_EVENTS, function ($table) {
                $table->increments('id');
                $table->unsignedInteger('declaration_id')->index();
                $table->dateTime('created_at');
                $table->string('actor', 100);
                $table->string('event', 50);
                $table->mediumText('details')->nullable();
            });
        }

        if (!$schema->hasTable(self::T_ITEM_STARTS)) {
            // when each service or addon was started (see Eligibility)
            $schema->create(self::T_ITEM_STARTS, function ($table) {
                $table->string('item_key', 32)->primary();
                $table->dateTime('started_at');
                $table->string('source', 20);
            });
        }

        if (!$schema->hasTable(self::T_ATTEMPTS)) {
            $schema->create(self::T_ATTEMPTS, function ($table) {
                $table->increments('id');
                $table->char('ip_hash', 64);
                $table->string('action', 20);
                $table->dateTime('created_at');
                $table->index(['ip_hash', 'action', 'created_at']);
            });
        }
    }
}
