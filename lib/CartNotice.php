<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Checkout: when the cart holds products or addons from the "Products without a right of
 * withdrawal" setting, a warning naming them and a checkbox the customer must tick to place the
 * order (the express request for immediate performance and the acknowledgement that the right
 * of withdrawal does not apply). The acknowledgement is written to the activity log of the order.
 *
 * Domain registrations get a warning of their own (no checkbox): registration is performed in
 * full in real time, after which the right of withdrawal is lost.
 *
 * Also decides whether the withdrawal notice belongs to a cart or order at all: only when it holds
 * at least one product or addon with a right of withdrawal (not only excluded items or domains).
 */
final class CartNotice
{
    /** Name of the checkbox in the checkout form. */
    const FIELD = 'withdrawal_ack';

    /** Names acknowledged in this request, for the activity log after checkout. */
    private static array $acknowledged = [];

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

    /** Whether the cart holds a domain registration (cart session: domains[] with type "register"). */
    public static function cartHasDomainRegistration(): bool
    {
        foreach ((array) ($_SESSION['cart']['domains'] ?? []) as $domain) {
            if (is_array($domain) && ($domain['type'] ?? '') === 'register') {
                return true;
            }
        }
        return false;
    }

    /** The domain registration warning for the checkout page; '' without a domain registration. */
    public static function domainHtml(string $language): string
    {
        if (!self::cartHasDomainRegistration()) {
            return '';
        }
        return '<div class="alert alert-warning withdrawal-domain-notice" role="alert">'
            . Html::e(Lang::t($language, 'cart_domain_notice')) . '</div>';
    }

    /** The warning and the checkbox for the checkout page; '' when nothing in the cart is excluded. */
    public static function html(string $language): string
    {
        $names = self::excludedItems($language);
        if (!$names) {
            return '';
        }
        $checked = !empty($_POST[self::FIELD]) ? ' checked' : '';
        return '<div class="alert alert-warning withdrawal-cart-notice" role="alert">'
            . '<p>' . Html::e(Lang::t($language, 'cart_excluded_notice', implode(', ', $names))) . '</p>'
            . '<label class="mb-0"><input type="checkbox" name="' . self::FIELD . '" value="1" required' . $checked . '> '
            . Html::e(Lang::t($language, 'cart_excluded_ack')) . '</label>'
            . '</div>';
    }

    /**
     * Errors for ShoppingCartValidateCheckout: the checkbox must be ticked when the cart holds
     * excluded items.
     *
     * @return string[]
     */
    public static function errors(string $language): array
    {
        $names = self::excludedItems($language);
        if (!$names) {
            return [];
        }
        if (empty($_POST[self::FIELD])) {
            return [Lang::t($language, 'cart_excluded_error')];
        }
        self::$acknowledged = $names;
        return [];
    }

    /** After checkout: the acknowledgement into the activity log, with the order. */
    public static function logOrder(int $orderId): void
    {
        if (!self::$acknowledged || !$orderId) {
            return;
        }
        $clientId = (int) Capsule::table('tblorders')->where('id', $orderId)->value('userid');
        logActivity('Withdrawal: order ' . $orderId . ' placed with the acknowledgement that the right of withdrawal'
            . ' does not apply to: ' . implode(', ', self::$acknowledged), $clientId);
        self::$acknowledged = [];
    }
}
