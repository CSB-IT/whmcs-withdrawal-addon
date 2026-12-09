<?php
/**
 * Withdrawal from Contract: the online withdrawal function required by Article 11a of
 * Directive 2011/83/EU (inserted by Directive (EU) 2023/2673) and, in Hungary, by
 * 45/2014. (II. 26.) Korm. rendelet 22. § (1) c) and (1a)–(1c).
 *
 * Public page: index.php?m=withdrawal. The module receives, stores and acknowledges withdrawal
 * statements, opens a ticket and asks the account holder to confirm statements that did not
 * come from them while logged in. It never cancels, suspends, deletes or refunds anything.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/autoload.php';

use Withdrawal\AdminController;
use Withdrawal\ClientController;
use Withdrawal\EmailTemplates;
use Withdrawal\Schema;
use WHMCS\Database\Capsule;

/** Ticket departments for the settings dropdown (read directly: WHMCS loads this on many admin pages). */
function withdrawal_department_options()
{
    $options = [0 => 'None (no ticket)'];
    try {
        foreach (Capsule::table('tblticketdepartments')->orderBy('order')->get(['id', 'name']) as $department) {
            $options[(int) $department->id] = $department->name . ' (#' . (int) $department->id . ')';
        }
    } catch (\Throwable $e) {
        // leave only "None"
    }
    return $options;
}

function withdrawal_config()
{
    return [
        'name' => 'Withdrawal from Contract',
        'description' => 'Online withdrawal function (Directive 2011/83/EU Art. 11a, 45/2014. Korm. rendelet 22. §). Public page: index.php?m=withdrawal',
        'author' => 'CSB IT',
        'language' => 'english',
        'version' => '1.0.0',
        'fields' => [
            'department_id' => [
                'FriendlyName' => 'Ticket department',
                'Type' => 'dropdown',
                'Options' => withdrawal_department_options(),
                'Description' => 'Every statement opens a ticket here (the billing department).',
            ],
            'api_admin' => [
                'FriendlyName' => 'API admin user',
                'Type' => 'text',
                'Size' => '25',
                'Description' => 'Admin username the ticket and e-mail API calls run as. Empty: the WHMCS default.',
            ],
            'verification_days' => [
                'FriendlyName' => 'Confirmation link valid for',
                'Type' => 'text',
                'Size' => '3',
                'Default' => '7',
                'Description' => 'days. The link sent to the account\'s registered address when a statement comes from a guest or names another e-mail address.',
            ],
            'guest_rate_limit' => [
                'FriendlyName' => 'Guest statements per IP',
                'Type' => 'text',
                'Size' => '3',
                'Default' => '5',
                'Description' => 'per hour. 0 = no limit.',
            ],
            'excluded_product_ids' => [
                'FriendlyName' => 'Products without a right of withdrawal',
                'Type' => 'text',
                'Size' => '60',
                'Default' => '',
                'Description' => 'Product ids, comma separated (product addons: a12). Not listed on the withdrawal page; at checkout the customer must acknowledge that the right of withdrawal does not apply to them. Domains are never listed. Example: 24, 25, a12',
            ],
        ],
    ];
}

function withdrawal_activate()
{
    try {
        Schema::install();
        $added = EmailTemplates::install();
    } catch (\Throwable $e) {
        return [
            'status' => 'error',
            'description' => 'Could not create the tables or e-mail templates: ' . $e->getMessage(),
        ];
    }
    logActivity('Withdrawal module activated' . ($added ? '; e-mail templates added: ' . implode(', ', $added) : ''));
    return [
        'status' => 'success',
        'description' => 'Activated. Select the ticket department in the settings, give your admin role access, and check the addon page for anything still to do.',
    ];
}

function withdrawal_deactivate()
{
    // the statements must be kept: the tables and templates are never dropped
    return [
        'status' => 'success',
        'description' => 'Deactivated. The statements, their tables and the e-mail templates were kept. While the module is off, the withdrawal function is NOT available on the portal.',
    ];
}

function withdrawal_upgrade($vars)
{
    try {
        Schema::install();
        EmailTemplates::install();
    } catch (\Throwable $e) {
        logActivity('Withdrawal module upgrade error: ' . $e->getMessage());
    }
}

function withdrawal_output($vars)
{
    AdminController::output($vars);
}

function withdrawal_clientarea($vars)
{
    return ClientController::dispatch();
}
