<?php

namespace Withdrawal;

use WHMCS\Database\Capsule;

/**
 * Checkout: when the cart holds products or addons from the "Products without a right of
 * withdrawal" setting, a warning naming them and a checkbox the customer must tick to place the
 * order (the express request for immediate performance and the acknowledgement that the right
 * of withdrawal does not apply). The acknowledgement is written to the activity log of the order.
 */
final class CartNotice
{
    /** Name of the checkbox in the checkout form. */
    const FIELD = 'withdrawal_ack';

    /** Names acknowledged in this request, for the activity log after checkout. */
    private static array $acknowledged = [];

    /**
     * Names of the cart items without a right of withdrawal, in the given language.
     *
     * Cart session (not documented by WHMCS): products[] with pid and addons (either
     * [['addonid' => 1, 'qty' => 1], ...] or [1, ...]); addons[] (addons ordered for an
     * existing service) with id.
     *
     * @return string[]
     */
    public static function excludedItems(string $language): array
    {
        $excluded = Config::idList('excluded_product_ids');
        if (!$excluded['products'] && !$excluded['addons']) {
            return [];
        }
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
