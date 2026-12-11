<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Checkout: when the cart holds products or addons from the "Products without a right of
 * withdrawal" setting, a warning naming them and a checkbox the customer must tick to place the
 * order (the express request for immediate performance and the acknowledgement that the right
 * of withdrawal does not apply). The acknowledgement is written to the activity log of the order.
 *
 * Domain registrations get a checkbox of their own: registration is performed in full in real
 * time, after which the right of withdrawal is lost; the customer must tick that they request
 * immediate performance and know this. Also written to the activity log of the order.
 *
 * Both are shown in one card with a heading (the look of the order form's terms of service box),
 * each with its own checkbox, under the withdrawal notice (where and how to withdraw; no checkbox,
 * only when the cart holds something with a right of withdrawal). The card carries the
 * withdrawal-ack class, so a cart template can place it apart from the rest of the hook output.
 *
 * Also decides whether the withdrawal notice belongs to a cart or order at all: only when it holds
 * at least one product or addon with a right of withdrawal (not only excluded items or domains).
 */
final class CartNotice
{
    /** Name of the checkbox in the checkout form. */
    const FIELD = 'withdrawal_ack';

    /** Name of the domain registration checkbox in the checkout form. */
    const DOMAIN_FIELD = 'withdrawal_domain_ack';

    /** Names acknowledged in this request, for the activity log after checkout. */
    private static array $acknowledged = [];

    /** Domain names acknowledged in this request, for the activity log after checkout. */
    private static array $acknowledgedDomains = [];

    /**
     * Product and addon ids in the cart.
     *
     * Cart session (not documented by WHMCS): products[] with pid and addons (either
     * [['addonid' => 1, 'qty' => 1], ...] or [1, ...]); addons[] (addons ordered for an
     * existing service) with id.
     *
     * @return array{products: int[], addons: int[]}
     */
    private static function cartIds(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        $productIds = [];
        $addonIds = [];
        foreach ((array) ($cart['products'] ?? []) as $product) {
            $productIds[] = (int) ($product['pid'] ?? 0);
            foreach ((array) ($product['addons'] ?? []) as $addon) {
                $addonIds[] = (int) (is_array($addon) ? ($addon['addonid'] ?? $addon['id'] ?? 0) : $addon);
            }
        }
        foreach ((array) ($cart['addons'] ?? []) as $addon) {
            $addonIds[] = (int) (is_array($addon) ? ($addon['id'] ?? $addon['addonid'] ?? 0) : $addon);
        }
        return [
            'products' => array_values(array_filter($productIds)),
            'addons' => array_values(array_filter($addonIds)),
        ];
    }

    /** True when some of the products and addons are not in the excluded list. */
    private static function anyWithdrawable(array $productIds, array $addonIds): bool
    {
        $excluded = Config::idList('excluded_product_ids');
        return (bool) array_diff($productIds, $excluded['products'])
            || (bool) array_diff($addonIds, $excluded['addons']);
    }

    /** Whether the cart holds a product or addon with a right of withdrawal. */
    public static function cartHasWithdrawable(): bool
    {
        $ids = self::cartIds();
        return self::anyWithdrawable($ids['products'], $ids['addons']);
    }

    /** Whether a placed order holds a product or addon with a right of withdrawal; true when unknown. */
    public static function orderHasWithdrawable(int $orderId): bool
    {
        if ($orderId <= 0) {
            return true;
        }
        $productIds = Capsule::table('tblhosting')->where('orderid', $orderId)->pluck('packageid')->all();
        $addonIds = Capsule::table('tblhostingaddons')->where('orderid', $orderId)->pluck('addonid')->all();
        return self::anyWithdrawable(array_map('intval', $productIds), array_map('intval', $addonIds));
    }

    /**
     * Names of the cart items without a right of withdrawal, in the given language.
     *
     * @return string[]
     */
    public static function excludedItems(string $language): array
    {
        $excluded = Config::idList('excluded_product_ids');
        if (!$excluded['products'] && !$excluded['addons']) {
            return [];
        }
        $ids = self::cartIds();
        $productIds = $ids['products'];
        $addonIds = $ids['addons'];

        $productIds = array_values(array_unique(array_intersect($productIds, $excluded['products'])));
        $addonIds = array_values(array_unique(array_intersect($addonIds, $excluded['addons'])));
        $names = [];
        if ($productIds) {
            $stored = Capsule::table('tblproducts')->whereIn('id', $productIds)->pluck('name', 'id')->all();
            foreach ($productIds as $id) {
                $names[] = Html::decode(Eligibility::productName($id, (string) ($stored[$id] ?? ''), $language));
            }
        }
        if ($addonIds) {
            $stored = Capsule::table('tbladdons')->whereIn('id', $addonIds)->pluck('name', 'id')->all();
            foreach ($addonIds as $id) {
                $names[] = Html::decode(Eligibility::addonName($id, (string) ($stored[$id] ?? ''), $language));
            }
        }
        return array_values(array_unique($names));
    }

    /**
     * The domain names registered with the cart (cart session: domains[] with type "register" and
     * domain).
     *
     * @return string[]
     */
    public static function cartDomainRegistrations(): array
    {
        $names = [];
        foreach ((array) ($_SESSION['cart']['domains'] ?? []) as $domain) {
            if (is_array($domain) && ($domain['type'] ?? '') === 'register') {
                $names[] = (string) ($domain['domain'] ?? '');
            }
        }
        return $names;
    }

    /** Whether the cart holds a domain registration. */
    public static function cartHasDomainRegistration(): bool
    {
        return (bool) self::cartDomainRegistrations();
    }

    /** The pre-contractual notice: where and how the withdrawal function can be used (the menu name is the link). */
    public static function noticeHtml(string $language): string
    {
        return Lang::t($language, 'checkout_notice', '<a href="' . Html::e(Config::publicUrl()) . '">', '</a>');
    }

    /** A notice paragraph and the checkbox the customer must tick under it. */
    private static function ackSection(string $class, string $field, string $notice, string $label): string
    {
        $checked = !empty($_POST[$field]) ? ' checked' : '';
        return '<div class="' . $class . '">'
            . '<p>' . Html::e($notice) . '</p>'
            . '<label class="checkbox mb-0"><input type="checkbox" name="' . $field . '" value="1" required' . $checked . '> '
            . Html::e($label) . '</label>'
            . '</div>';
    }

    /**
     * The checkout card with a heading, like the terms of service box of the order form: the
     * withdrawal notice when the cart holds something with a right of withdrawal, then the
     * acknowledgements for products without a right of withdrawal and for domain registrations,
     * each with its own checkbox; '' when none of them applies.
     */
    public static function html(string $language): string
    {
        $sections = [];
        if (self::cartHasWithdrawable()) {
            $sections[] = '<div class="withdrawal-notice"><p class="mb-0">' . self::noticeHtml($language) . '</p></div>';
        }
        $names = self::excludedItems($language);
        if ($names) {
            $sections[] = self::ackSection(
                'withdrawal-cart-notice',
                self::FIELD,
                Lang::t($language, 'cart_excluded_notice', implode(', ', $names)),
                Lang::t($language, 'cart_excluded_ack')
            );
        }
        if (self::cartHasDomainRegistration()) {
            $sections[] = self::ackSection(
                'withdrawal-domain-notice',
                self::DOMAIN_FIELD,
                Lang::t($language, 'cart_domain_notice'),
                Lang::t($language, 'cart_domain_ack')
            );
        }
        if (!$sections) {
            return '';
        }
        return '<div class="card mb-4 panel-danger withdrawal-ack">'
            . '<div class="card-header"><h3 class="card-title m-0"><span class="fas fa-exclamation-triangle"></span> &nbsp; '
            . Html::e(Lang::t($language, 'cart_ack_title')) . '</h3></div>'
            . '<div class="card-body p-4">' . implode('<hr>', $sections) . '</div>'
            . '</div>';
    }

    /**
     * Errors for ShoppingCartValidateCheckout: the checkbox must be ticked when the cart holds
     * excluded items, and the domain checkbox when it holds a domain registration.
     *
     * @return string[]
     */
    public static function errors(string $language): array
    {
        $errors = [];
        $names = self::excludedItems($language);
        if ($names) {
            if (empty($_POST[self::FIELD])) {
                $errors[] = Lang::t($language, 'cart_excluded_error');
            } else {
                self::$acknowledged = $names;
            }
        }
        $domains = self::cartDomainRegistrations();
        if ($domains) {
            if (empty($_POST[self::DOMAIN_FIELD])) {
                $errors[] = Lang::t($language, 'cart_domain_error');
            } else {
                self::$acknowledgedDomains = $domains;
            }
        }
        return $errors;
    }

    /** After checkout: the acknowledgements into the activity log, with the order. */
    public static function logOrder(int $orderId): void
    {
        if ((!self::$acknowledged && !self::$acknowledgedDomains) || !$orderId) {
            return;
        }
        $clientId = (int) Capsule::table('tblorders')->where('id', $orderId)->value('userid');
        if (self::$acknowledged) {
            logActivity('Withdrawal: order ' . $orderId . ' placed with the acknowledgement that the right of withdrawal'
                . ' does not apply to: ' . implode(', ', self::$acknowledged), $clientId);
        }
        if (self::$acknowledgedDomains) {
            logActivity('Withdrawal: order ' . $orderId . ' placed with the request for immediate registration and the'
                . ' acknowledgement that the right of withdrawal is lost once registered: '
                . implode(', ', array_filter(self::$acknowledgedDomains)), $clientId);
        }
        self::$acknowledged = [];
        self::$acknowledgedDomains = [];
    }
}
