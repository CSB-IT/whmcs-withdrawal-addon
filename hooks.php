<?php
/**
 * Where the withdrawal function shows up: menu, footer, service page, checkout (with the
 * acknowledgement for products without a right of withdrawal and the domain registration
 * warning), order complete page and the Order Confirmation e-mail. Also does the daily housekeeping.
 *
 * Every hook is wrapped so that an error here can never break a portal page.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/autoload.php';

use Withdrawal\CartNotice;
use Withdrawal\Clock;
use Withdrawal\Config;
use Withdrawal\Eligibility;
use Withdrawal\EmailTemplates;
use Withdrawal\Html;
use Withdrawal\Lang;
use Withdrawal\RateLimiter;
use Withdrawal\Withdrawals;
use WHMCS\Database\Capsule;
use WHMCS\View\Menu\Item as MenuItem;

/** Logs a hook error once per request and returns $fallback. */
function withdrawal_hook_error(string $hook, \Throwable $e, $fallback = null)
{
    static $logged = [];
    if (empty($logged[$hook])) {
        $logged[$hook] = true;
        logActivity('Withdrawal hook ' . $hook . ' error: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
    return $fallback;
}

/** The pre-contractual notice: where and how the withdrawal function can be used. */
function withdrawal_notice_html(string $language): string
{
    $url = Html::e(Config::publicUrl());
    return Lang::t($language, 'checkout_notice', '<a href="' . $url . '">' . $url . '</a>');
}

/** The order of an Order Confirmation e-mail: {$order_id}, failing that {$order_number}; 0 when unknown. */
function withdrawal_mail_order_id(array $mergeFields): int
{
    $orderId = (int) ($mergeFields['order_id'] ?? 0);
    if (!$orderId && ($mergeFields['order_number'] ?? '') !== '') {
        $orderId = (int) Capsule::table('tblorders')->where('ordernum', (string) $mergeFields['order_number'])->value('id');
    }
    return $orderId;
}

/** The "withdraw" box on a service page, while the service is within the period. */
function withdrawal_item_box(int $clientId, string $key): string
{
    $language = Lang::current();
    $item = Eligibility::findItem($clientId, $key, $language);
    if (!$item) {
        return '';
    }
    $deadline = Clock::fromUtc($item['deadline']);
    $help = $deadline
        ? Lang::t($language, 'button_item_help', Clock::formatLocal($deadline, $language, false))
        : Lang::t($language, 'button_item_help_pending');
    return '<div class="card withdrawal-item-box"><div class="card-body d-flex flex-wrap align-items-center justify-content-between">'
        . '<span class="mr-3 my-1">' . Html::e($help) . '</span>'
        . '<a href="' . Html::e(Config::pageUrl(['item' => $key])) . '" class="btn btn-outline-primary my-1">'
        . Html::e(Lang::t($language, 'button_item')) . '</a>'
        . '</div></div>';
}

// Menu: under "Support" for clients and visitors alike (top level if a theme has no Support menu).
add_hook('ClientAreaPrimaryNavbar', 50, function (MenuItem $navbar) {
    try {
        $item = [
            'label' => Lang::t(Lang::current(), 'nav_label'),
            'uri' => Config::pageUrl(),
            'order' => 200,
        ];

        $parent = $navbar->getChild('Support');
        if ($parent) {
            $parent->addChild('withdrawal', $item);
        } else {
            $item['order'] = 90;
            $navbar->addChild('withdrawal', $item);
        }
    } catch (\Throwable $e) {
        withdrawal_hook_error('ClientAreaPrimaryNavbar', $e);
    }
});

// Footer: a link next to "Contact us" on every page.
add_hook('ClientAreaFooterOutput', 50, function ($vars) {
    try {
        $label = Lang::t(Lang::current(), 'nav_label');
        $url = Config::pageUrl();
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
        return '<script>(function(){var l=' . json_encode($label, $flags) . ',u=' . json_encode($url, $flags) . ';'
            . 'var a=document.createElement("a");a.className="nav-link";a.href=u;a.textContent=l;'
            . 'var ul=document.querySelector("#footer ul.nav");'
            . 'if(ul){var li=document.createElement("li");li.className="nav-item";li.appendChild(a);ul.appendChild(li);return;}'
            . 'var f=document.getElementById("footer")||document.body;var p=document.createElement("p");p.className="text-center mt-2";p.appendChild(a);f.appendChild(p);'
            . '})();</script>'
            . '<noscript><p class="text-center"><a href="' . Html::e($url) . '">' . Html::e($label) . '</a></p></noscript>';
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ClientAreaFooterOutput', $e, '');
    }
});

// Service page: the button while the service is within the period.
add_hook('ClientAreaProductDetailsOutput', 50, function ($vars) {
    try {
        $service = $vars['service'] ?? null;
        $serviceId = is_object($service) ? (int) $service->id : (int) ($vars['serviceid'] ?? 0);
        if (!$serviceId) {
            return '';
        }
        $clientId = (int) Capsule::table('tblhosting')->where('id', $serviceId)->value('userid');
        return $clientId ? withdrawal_item_box($clientId, Eligibility::itemKey('service', $serviceId)) : '';
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ClientAreaProductDetailsOutput', $e, '');
    }
});

// Checkout: pre-contractual information about the withdrawal function and where it is
// (not when the cart holds only products without a right of withdrawal or domains).
add_hook('ShoppingCartCheckoutOutput', 50, function ($vars) {
    try {
        if (!CartNotice::cartHasWithdrawable()) {
            return '';
        }
        return '<div class="alert alert-info" role="note">' . withdrawal_notice_html(Lang::current()) . '</div>';
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ShoppingCartCheckoutOutput', $e, '');
    }
});

// Checkout: products without a right of withdrawal in the cart need a ticked acknowledgement.
add_hook('ShoppingCartCheckoutOutput', 51, function ($vars) {
    try {
        return CartNotice::html(Lang::current());
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ShoppingCartCheckoutOutput (excluded products)', $e, '');
    }
});

// Checkout: domain registration is performed in full in real time, so the right of withdrawal is lost.
add_hook('ShoppingCartCheckoutOutput', 52, function ($vars) {
    try {
        return CartNotice::domainHtml(Lang::current());
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ShoppingCartCheckoutOutput (domains)', $e, '');
    }
});

add_hook('ShoppingCartValidateCheckout', 50, function ($vars) {
    try {
        return CartNotice::errors(Lang::current());
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ShoppingCartValidateCheckout', $e, []);
    }
});

add_hook('AfterShoppingCartCheckout', 50, function ($vars) {
    try {
        CartNotice::logOrder((int) ($vars['OrderID'] ?? 0));
    } catch (\Throwable $e) {
        withdrawal_hook_error('AfterShoppingCartCheckout', $e);
    }
});

// Order complete page: the same notice, on the same condition.
add_hook('ShoppingCartCheckoutCompletePage', 50, function ($vars) {
    try {
        if (!CartNotice::orderHasWithdrawable((int) ($vars['orderid'] ?? 0))) {
            return '';
        }
        return '<div class="alert alert-info text-left" role="note">' . withdrawal_notice_html(Lang::current()) . '</div>';
    } catch (\Throwable $e) {
        return withdrawal_hook_error('ShoppingCartCheckoutCompletePage', $e, '');
    }
});

// Order Confirmation e-mail: the notice and {$withdrawal_url} merge fields
// (the addon page adds the notice to the template with one click). The notice is empty when the
// order holds only products without a right of withdrawal or domains.
add_hook('EmailPreSend', 50, function ($vars) {
    try {
        if (($vars['messagename'] ?? '') !== EmailTemplates::ORDER_CONFIRMATION) {
            return [];
        }
        $clientId = (int) ($vars['mergefields']['client_id'] ?? $vars['relid'] ?? 0);
        return [
            'withdrawal_url' => Html::e(Config::publicUrl()),
            EmailTemplates::NOTICE_FIELD => CartNotice::orderHasWithdrawable(withdrawal_mail_order_id((array) ($vars['mergefields'] ?? [])))
                ? withdrawal_notice_html(Lang::forClient($clientId))
                : '',
        ];
    } catch (\Throwable $e) {
        return withdrawal_hook_error('EmailPreSend', $e, []);
    }
});

// Daily: expire unused confirmation links, forget old rate-limit entries.
// The statements themselves are kept: nothing is deleted.
add_hook('DailyCronJob', 50, function ($vars) {
    try {
        $expired = Withdrawals::expirePending();
        RateLimiter::purge();
        if ($expired) {
            logActivity('Withdrawal: ' . $expired . ' confirmation link(s) expired unused');
        }
    } catch (\Throwable $e) {
        withdrawal_hook_error('DailyCronJob', $e);
    }
});
