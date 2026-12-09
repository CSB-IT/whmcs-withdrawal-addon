<?php

namespace Withdrawal;

use DateTimeImmutable;
use WHMCS\Database\Capsule;

/**
 * Which of a client's services and addons are within the withdrawal period.
 *
 * Not listed: domains (no right of withdrawal) and the products and addons given in the
 * "Products without a right of withdrawal" setting (e.g. Windows VPS).
 *
 * Under the terms of service the contract is concluded when the order is accepted, which is
 * signalled by starting the service. WHMCS's own "Accept Order" step is not that moment: staff
 * often accept orders in batches, weeks after the services started. So the period runs per item from
 * when it was started, as WHMCS logged it in the activity log:
 *
 * - service with a module:  "Module Create Successful - Service ID: N" (seconds after payment)
 * - anything else (manual products, addons): "Order Accepted - Order ID: N", since for these the
 *   acceptance is what activates them
 * - no log entry: the payment of the order's invoice, failing that the order date.
 *
 * The first entry after the order is used (a later re-create does not restart the period). Once
 * found, the start is stored in the module's table and the log is not searched again.
 *
 * Items not started yet (Pending) are always open, as long as the order is not older than
 * PENDING_MAX_DAYS.
 *
 * An item, as listed and as stored in a statement (the stored form is covered by the content
 * hash, so it must not change):
 *   key ("service:12", "addon:3"), type ("service", "addon"), id, label,
 *   started_at (UTC, null when not started), start_source, deadline (UTC end of the period, null when not started)
 * A selected order, as stored: order_id, ordernum, whole (bool), items (list of items).
 */
final class Eligibility
{
    /** The withdrawal period: 14 days after the day the contract was concluded. */
    const WINDOW_DAYS = 14;
    const PENDING_MAX_DAYS = 60;
    /** Orders placed this long ago are still looked at (an item may start late). */
    const LOOKBACK_DAYS = 120;

    const EXCLUDED_SERVICE_STATUSES = ['Cancelled', 'Terminated', 'Fraud'];
    const NOT_STARTED_STATUSES = ['Pending'];

    const LOG_PREFIXES = [
        'service' => 'Module Create Successful - Service ID: ',
        'order' => 'Order Accepted - Order ID: ',
    ];

    const ITEM_TYPES = ['service', 'addon'];

    /** @var array<string, array> */
    private static array $cache = [];

    public static function itemKey(string $type, int $id): string
    {
        return $type . ':' . $id;
    }

    public static function isItemKey(string $key): bool
    {
        return (bool) preg_match('/^(' . implode('|', self::ITEM_TYPES) . '):\d+$/', $key);
    }

    /**
     * The end of the withdrawal period: the end of the 14th day after the day the contract was
     * concluded (the day of conclusion is not counted), Budapest time.
     */
    public static function deadline(DateTimeImmutable $concludedAt): DateTimeImmutable
    {
        return $concludedAt->setTimezone(Clock::local())
            ->setTime(23, 59, 59)
            ->modify('+' . self::WINDOW_DAYS . ' days');
    }

    /**
     * Orders of the client with at least one item within the withdrawal period, for the page.
     *
     * @return array<int, array> keyed by order id; each order: order_id, ordernum,
     *   order_date (UTC), items => [key => item]
     */
    public static function forClient(int $clientId, string $language): array
    {
        $cacheKey = $clientId . '|' . $language;
        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        $now = Clock::now();
        $serverTz = new \DateTimeZone(date_default_timezone_get());
        $since = $now->modify('-' . self::LOOKBACK_DAYS . ' days')->setTimezone($serverTz)->format(Clock::DB_FORMAT);

        $orders = Capsule::table('tblorders')
            ->leftJoin('tblinvoices', 'tblinvoices.id', '=', 'tblorders.invoiceid')
            ->where('tblorders.userid', $clientId)
            ->whereIn('tblorders.status', ['Active', 'Pending'])
            ->where('tblorders.date', '>=', $since)
            ->orderBy('tblorders.id', 'desc')
            ->get(['tblorders.id', 'tblorders.ordernum', 'tblorders.date', 'tblinvoices.datepaid'])
            ->all();
        if (!$orders) {
            return self::$cache[$cacheKey] = [];
        }

        $byId = [];
        foreach ($orders as $order) {
            $byId[(int) $order->id] = $order;
        }
        $itemsByOrder = self::itemsOfOrders(array_keys($byId), $clientId, $language);

        $starts = self::startTimes($clientId, $byId, $itemsByOrder);
        $pendingLimit = $now->modify('-' . self::PENDING_MAX_DAYS . ' days');

        $result = [];
        foreach ($itemsByOrder as $orderId => $items) {
            $order = $byId[$orderId];
            $orderDate = Clock::fromWhmcs($order->date);
            if (!$orderDate) {
                continue;
            }
            $open = [];
            foreach ($items as $key => $item) {
                if ($item['started']) {
                    $start = $starts[$key] ?? null;
                    if (!$start) {
                        continue;
                    }
                    $deadline = self::deadline($start['at']);
                    if ($deadline < $now) {
                        continue;
                    }
                    $item['started_at'] = Clock::toUtcString($start['at']);
                    $item['start_source'] = $start['source'];
                    $item['deadline'] = Clock::toUtcString($deadline);
                } else {
                    if ($orderDate < $pendingLimit) {
                        continue;
                    }
                    $item['started_at'] = null;
                    $item['start_source'] = null;
                    $item['deadline'] = null;
                }
                unset($item['started'], $item['log']);
                $open[$key] = $item;
            }
            if ($open) {
                $result[$orderId] = [
                    'order_id' => $orderId,
                    'ordernum' => (string) $order->ordernum,
                    'order_date' => Clock::toUtcString($orderDate),
                    'items' => $open,
                ];
            }
        }

        return self::$cache[$cacheKey] = $result;
    }

    /**
     * The orders and items a client ticked, in the form stored with the statement. Only items
     * that are within the period now count; "changed" tells that something ticked no longer is
     * (the deadline passed since the page was opened, or the key was made up).
     *
     * @param string[] $itemKeys
     * @param int[] $wholeOrderIds
     * @return array{orders: array[], changed: bool}
     */
    public static function select(int $clientId, string $language, array $itemKeys, array $wholeOrderIds): array
    {
        $eligible = self::forClient($clientId, $language);

        $known = [];
        foreach ($eligible as $order) {
            $known += $order['items'];
        }
        $changed = array_diff($itemKeys, array_keys($known)) || array_diff($wholeOrderIds, array_keys($eligible));

        $orders = [];
        foreach ($eligible as $orderId => $order) {
            $whole = in_array($orderId, $wholeOrderIds, true);
            $items = [];
            foreach ($order['items'] as $key => $item) {
                if ($whole || in_array($key, $itemKeys, true)) {
                    $items[] = $item;
                }
            }
            if ($items) {
                $orders[] = [
                    'order_id' => $orderId,
                    'ordernum' => $order['ordernum'],
                    'whole' => $whole,
                    'items' => $items,
                ];
            }
        }
        return ['orders' => $orders, 'changed' => $changed];
    }

    /** The item for "service:12" or "addon:3", if it is within the period. */
    public static function findItem(int $clientId, string $key, string $language): ?array
    {
        foreach (self::forClient($clientId, $language) as $order) {
            if (isset($order['items'][$key])) {
                return $order['items'][$key];
            }
        }
        return null;
    }

    /**
     * Start time of every started item: from the module's table, or looked up once in the
     * activity log (see the class comment) and stored.
     *
     * @param array<int, object> $orders by id
     * @param array<int, array<string, array>> $itemsByOrder
     * @return array<string, array{at: DateTimeImmutable, source: string}>
     */
    private static function startTimes(int $clientId, array $orders, array $itemsByOrder): array
    {
        $started = [];
        foreach ($itemsByOrder as $orderId => $items) {
            foreach ($items as $key => $item) {
                if ($item['started']) {
                    $started[$key] = ['order_id' => $orderId] + $item;
                }
            }
        }
        if (!$started) {
            return [];
        }

        $result = [];
        try {
            foreach (Capsule::table(Schema::T_ITEM_STARTS)->whereIn('item_key', array_keys($started))->get() as $row) {
                $at = Clock::fromUtc($row->started_at);
                if ($at) {
                    $result[$row->item_key] = ['at' => $at, 'source' => (string) $row->source];
                }
            }
        } catch (\Throwable $e) {
            // table missing (module not activated): look everything up, store nothing
        }

        $missing = array_diff_key($started, $result);
        if (!$missing) {
            return $result;
        }

        // one query for the log entries of the client since the earliest order concerned
        $earliest = null;
        foreach ($missing as $item) {
            $date = $orders[$item['order_id']]->date;
            $earliest = $earliest === null || $date < $earliest ? $date : $earliest;
        }
        $logged = []; // "service:12" / "order:5" => first time
        try {
            $rows = Capsule::table('tblactivitylog')
                ->where('userid', $clientId)
                ->where('date', '>=', $earliest)
                ->where(function ($query) {
                    foreach (self::LOG_PREFIXES as $prefix) {
                        $query->orWhere('description', 'like', $prefix . '%');
                    }
                })
                ->orderBy('id')
                ->get(['date', 'description']);
            foreach ($rows as $row) {
                $key = self::logKey((string) $row->description);
                if ($key !== null && !isset($logged[$key])) {
                    $logged[$key] = (string) $row->date;
                }
            }
        } catch (\Throwable $e) {
            $logged = [];
        }

        foreach ($missing as $key => $item) {
            $order = $orders[$item['order_id']];
            $orderDate = Clock::fromWhmcs($order->date);
            $candidates = [
                [$item['log'] ? ($logged[$item['log']] ?? null) : null, 'log'],
                [$logged['order:' . $item['order_id']] ?? null, 'order accepted'],
                [$order->datepaid ?? null, 'payment'],
                [$order->date, 'order date'],
            ];
            foreach ($candidates as [$value, $source]) {
                $at = Clock::fromWhmcs($value);
                // an entry from before the order belongs to an earlier item with the same id
                if ($at && (!$orderDate || $at >= $orderDate)) {
                    $result[$key] = ['at' => $at, 'source' => $source];
                    break;
                }
            }
            if (!isset($result[$key])) {
                continue;
            }
            try {
                Capsule::table(Schema::T_ITEM_STARTS)->insert([
                    'item_key' => $key,
                    'started_at' => Clock::toUtcString($result[$key]['at']),
                    'source' => $result[$key]['source'],
                ]);
            } catch (\Throwable $e) {
                // table missing, or a parallel request stored it first
            }
        }
        return $result;
    }

    /** "service:12" or "order:5" for an activity log line, null for others. */
    private static function logKey(string $description): ?string
    {
        foreach (self::LOG_PREFIXES as $kind => $prefix) {
            if (strncmp($description, $prefix, strlen($prefix)) !== 0) {
                continue;
            }
            // the id must end there (Service ID: 12, not 123)
            if (!preg_match('/^(\d+)(?:$|\s)/', substr($description, strlen($prefix)), $m)) {
                return null;
            }
            return $kind . ':' . $m[1];
        }
        return null;
    }

    /**
     * Services and addons of the orders that are still in place (not cancelled, terminated…).
     *
     * @param int[] $orderIds
     * @return array<int, array<string, array>> order id => [item key => item], where item also has
     *   started (bool) and log (the key of its activity log line, or null)
     */
    private static function itemsOfOrders(array $orderIds, int $clientId, string $language): array
    {
        // products and addons without a right of withdrawal are not listed (setting)
        $excluded = Config::idList('excluded_product_ids');
        $result = [];

        $services = Capsule::table('tblhosting')
            ->leftJoin('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->whereIn('tblhosting.orderid', $orderIds)
            ->where('tblhosting.userid', $clientId)
            ->whereNotIn('tblhosting.domainstatus', self::EXCLUDED_SERVICE_STATUSES)
            ->when($excluded['products'], function ($query) use ($excluded) {
                $query->whereNotIn('tblhosting.packageid', $excluded['products']);
            })
            ->orderBy('tblhosting.id')
            ->get(['tblhosting.id', 'tblhosting.orderid', 'tblhosting.packageid', 'tblhosting.domain', 'tblhosting.domainstatus', 'tblproducts.name', 'tblproducts.servertype']);
        foreach ($services as $service) {
            $key = self::itemKey('service', (int) $service->id);
            $result[(int) $service->orderid][$key] = [
                'key' => $key,
                'type' => 'service',
                'id' => (int) $service->id,
                'label' => self::label(self::productName((int) $service->packageid, (string) $service->name, $language), $service->domain),
                'started' => !in_array($service->domainstatus, self::NOT_STARTED_STATUSES, true),
                // services without a module are started by accepting the order
                'log' => $service->servertype ? $key : null,
            ];
        }

        $addons = Capsule::table('tblhostingaddons')
            ->leftJoin('tbladdons', 'tbladdons.id', '=', 'tblhostingaddons.addonid')
            ->leftJoin('tblhosting', 'tblhosting.id', '=', 'tblhostingaddons.hostingid')
            ->whereIn('tblhostingaddons.orderid', $orderIds)
            ->where('tblhostingaddons.userid', $clientId)
            ->whereNotIn('tblhostingaddons.status', self::EXCLUDED_SERVICE_STATUSES)
            ->when($excluded['addons'], function ($query) use ($excluded) {
                $query->whereNotIn('tblhostingaddons.addonid', $excluded['addons']);
            })
            ->orderBy('tblhostingaddons.id')
            ->get(['tblhostingaddons.id', 'tblhostingaddons.orderid', 'tblhostingaddons.addonid', 'tblhostingaddons.name', 'tblhostingaddons.status', 'tbladdons.name as addonname', 'tblhosting.domain']);
        foreach ($addons as $addon) {
            $name = (string) $addon->name !== ''
                ? (string) $addon->name
                : self::addonName((int) $addon->addonid, (string) $addon->addonname, $language);
            $key = self::itemKey('addon', (int) $addon->id);
            $result[(int) $addon->orderid][$key] = [
                'key' => $key,
                'type' => 'addon',
                'id' => (int) $addon->id,
                'label' => self::label($name, $addon->domain),
                'started' => !in_array($addon->status, self::NOT_STARTED_STATUSES, true),
                'log' => null,
            ];
        }

        return $result;
    }

    /** "Web hosting – example.hu", as typed (WHMCS stores names HTML-encoded). */
    private static function label(string $name, ?string $domain): string
    {
        return Html::decode($name) . ($domain ? ' – ' . Html::decode($domain) : '');
    }

    private static function productName(int $productId, string $fallback, string $language): string
    {
        try {
            $name = \WHMCS\Product\Product::getProductName($productId, $fallback, $language);
            if (is_string($name) && $name !== '') {
                return $name;
            }
        } catch (\Throwable $e) {
            // fall back to the stored name
        }
        return $fallback !== '' ? $fallback : '#' . $productId;
    }

    private static function addonName(int $addonId, string $fallback, string $language): string
    {
        try {
            $name = \WHMCS\Product\Addon::getAddonName($addonId, $fallback, $language);
            if (is_string($name) && $name !== '') {
                return $name;
            }
        } catch (\Throwable $e) {
            // fall back to the stored name
        }
        return $fallback !== '' ? $fallback : '#' . $addonId;
    }
}
