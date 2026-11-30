<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads orders, subscriptions and status notes through the WooCommerce REST
 * API (wc/v3, with WooCommerce Subscriptions' endpoints) and returns rows
 * shaped exactly like database/export/04-export-with-net-revenue.sql and
 * 05-export-status-history.sql, so the CSV normalisers handle them unchanged.
 *
 * Needs only a READ-permission API key (WooCommerce → Settings → Advanced →
 * REST API). Nothing is ever written to the store: every call is a GET.
 */
class WooApiSource
{
    private const PER_PAGE = 100;

    public static function isConfigured(): bool
    {
        return filled(config('woocommerce.api.url'))
            && filled(config('woocommerce.api.key'))
            && filled(config('woocommerce.api.secret'));
    }

    /**
     * Orders and subscriptions changed since $since (GMT 'Y-m-d H:i:s'), or
     * all of them when null, as export-shaped rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function orders(?string $since): array
    {
        $subscriptions = $this->all('subscriptions', $since);
        $orders = $this->all('orders', $since);

        // Parent link: the subscription whose parent is this order.
        $parentOf = [];
        foreach ($subscriptions as $s) {
            $parent = (int) ($s['parent_id'] ?? 0);
            if ($parent > 0 && (! isset($parentOf[$parent]) || $s['id'] < $parentOf[$parent])) {
                $parentOf[$parent] = (int) $s['id'];
            }
        }

        // An order can change without its subscription changing (a parent
        // order marked completed). Keep the link the dashboard already has
        // rather than demoting it to one-time.
        $known = $this->knownLinks(array_map(fn ($o) => (int) $o['id'], $orders));

        $rows = [];

        foreach ($orders as $o) {
            $renewal = (int) $this->meta($o, '_subscription_renewal');
            $id = (int) $o['id'];

            if ($renewal > 0) {
                [$subscriptionId, $relationship] = [$renewal, 'renewal'];
            } elseif (isset($parentOf[$id])) {
                [$subscriptionId, $relationship] = [$parentOf[$id], 'parent'];
            } elseif (isset($known[$id])) {
                [$subscriptionId, $relationship] = $known[$id];
            } else {
                [$subscriptionId, $relationship] = [null, 'one_time'];
            }

            $rows[] = $this->row($o, 'shop_order', $subscriptionId, $relationship);
        }

        foreach ($subscriptions as $s) {
            $row = $this->row($s, 'shop_subscription', null, 'subscription');
            $row['ended_at'] = $this->date($s['end_date_gmt'] ?? '')
                ?? $this->date($s['cancelled_date_gmt'] ?? '')
                ?? $this->date($s['date_modified_gmt'] ?? '');
            $row['billing_period'] = $s['billing_period'] ?? null;
            $row['billing_interval'] = $s['billing_interval'] ?? null;
            $row['next_payment_at'] = $this->date($s['next_payment_date_gmt'] ?? '');
            $rows[] = $row;
        }

        usort($rows, fn ($a, $b) => strcmp((string) $a['date_created_gmt'], (string) $b['date_created_gmt']));

        return $rows;
    }

    /**
     * "Status changed from X to Y" notes on subscriptions changed since
     * $since, written after it. A status change always touches the
     * subscription's modified date, so only those subscriptions are read.
     *
     * @return array<int, array<string, mixed>>
     */
    public function statusNotes(?string $since): array
    {
        $rows = [];

        foreach ($this->all('subscriptions', $since) as $s) {
            $notes = $this->get("subscriptions/{$s['id']}/notes", ['type' => 'any'])->json();

            foreach (is_array($notes) ? $notes : [] as $n) {
                $at = $this->date($n['date_created_gmt'] ?? '');
                $note = (string) ($n['note'] ?? '');

                if ($at === null || ($since !== null && $at <= $since) || ! preg_match('/tatus changed from .+ to /', $note)) {
                    continue;
                }

                $rows[] = ['subscription_id' => (int) $s['id'], 'changed_at' => $at, 'note' => $note];
            }
        }

        usort($rows, fn ($a, $b) => strcmp($a['changed_at'], $b['changed_at']));

        return $rows;
    }

    /** Orders as WP Admin's "All" counts them. */
    public function orderCount(): int
    {
        return (int) $this->get('orders', ['per_page' => 1, '_fields' => 'id'])->header('X-WP-Total');
    }

    /** @return array<string, array<string, int>> live counts per type and status */
    public function statusCounts(): array
    {
        $counts = [];

        foreach ((array) $this->get('reports/orders/totals')->json() as $r) {
            $counts['shop_order'][(string) $r['slug']] = (int) $r['total'];
        }

        foreach (['pending', 'active', 'on-hold', 'cancelled', 'switched', 'expired', 'pending-cancel'] as $status) {
            $n = (int) $this->get('subscriptions', ['per_page' => 1, 'status' => $status, '_fields' => 'id'])->header('X-WP-Total');
            if ($n > 0) {
                $counts['shop_subscription'][$status] = $n;
            }
        }

        return $counts;
    }

    /** One export-shaped row from an order or subscription. */
    private function row(array $o, string $type, ?int $subscriptionId, string $relationship): array
    {
        $total = (float) ($o['total'] ?? 0);
        $tax = (float) ($o['total_tax'] ?? 0);
        $shipping = (float) ($o['shipping_total'] ?? 0);

        $coupons = $o['coupon_lines'] ?? [];
        usort($coupons, fn ($a, $b) => (float) $b['discount'] <=> (float) $a['discount']);

        $lines = $o['line_items'] ?? [];
        usort($lines, fn ($a, $b) => (float) $b['total'] <=> (float) $a['total']);
        $product = $lines[0] ?? null;

        return [
            'id' => (int) $o['id'],
            'record_type' => $type,
            'status' => (string) $o['status'],
            'customer_id' => (int) ($o['customer_id'] ?? 0),
            'billing_email' => (string) ($o['billing']['email'] ?? ''),
            'date_created_gmt' => $this->date($o['date_created_gmt'] ?? ''),
            'total_amount' => $o['total'] ?? '0',
            'subscription_id' => $subscriptionId,
            'order_relationship' => $relationship,
            'ended_at' => null,
            'attribution_type' => $this->meta($o, '_wc_order_attribution_source_type'),
            'utm_source' => $this->meta($o, '_wc_order_attribution_utm_source'),
            'utm_medium' => $this->meta($o, '_wc_order_attribution_utm_medium'),
            'utm_campaign' => $this->meta($o, '_wc_order_attribution_utm_campaign'),
            'device_type' => $this->meta($o, '_wc_order_attribution_device_type'),
            'referrer' => $this->meta($o, '_wc_order_attribution_referrer'),
            'billing_period' => null,
            'billing_interval' => null,
            'next_payment_at' => null,
            'coupon_code' => $coupons[0]['code'] ?? null,
            'discount_amount' => array_sum(array_map(fn ($c) => (float) $c['discount'], $coupons)),
            'primary_product' => $product ? (($product['parent_name'] ?? null) ?: $product['name']) : null,
            'net_amount' => round($total - $tax - $shipping, 2),
            'tax_amount' => $tax,
            'shipping_amount' => $shipping,
            'refunded_amount' => round(-array_sum(array_map(fn ($r) => (float) $r['total'], $o['refunds'] ?? [])), 2),
        ];
    }

    /**
     * Every page of an endpoint, changed since $since when given.
     *
     * @return array<int, array<string, mixed>>
     */
    private function all(string $endpoint, ?string $since): array
    {
        return $this->fetched[$endpoint.'|'.$since] ??= $this->fetchAll($endpoint, $since);
    }

    /** @var array<string, array<int, array<string, mixed>>> one sync run reads each listing once */
    private array $fetched = [];

    /** @return array<int, array<string, mixed>> */
    private function fetchAll(string $endpoint, ?string $since): array
    {
        $query = ['per_page' => self::PER_PAGE, 'status' => 'any', 'orderby' => 'id', 'order' => 'asc'];

        if ($since !== null) {
            $query += ['modified_after' => str_replace(' ', 'T', $since), 'dates_are_gmt' => 'true'];
        }

        $items = [];
        $page = 1;

        do {
            $response = $this->get($endpoint, $query + ['page' => $page]);
            $items = array_merge($items, (array) $response->json());
            $pages = (int) $response->header('X-WP-TotalPages');
        } while ($page++ < $pages);

        return $items;
    }

    private function get(string $path, array $query = []): Response
    {
        $response = $this->client()->get($path, $query);

        if ($response->failed()) {
            $message = $response->json('message') ?? $response->reason();

            throw new RuntimeException("WooCommerce API {$path} returned {$response->status()}: {$message}");
        }

        return $response;
    }

    private function client(): PendingRequest
    {
        if (! self::isConfigured()) {
            throw new RuntimeException('WooCommerce API sync is not configured: set WC_API_URL, WC_API_KEY and WC_API_SECRET.');
        }

        $client = Http::baseUrl(rtrim((string) config('woocommerce.api.url'), '/').'/wp-json/wc/v3/')
            ->acceptJson()
            ->timeout(60)
            ->retry(3, 2000, throw: false);

        // Some hosts (LiteSpeed among them) strip the Authorization header;
        // WooCommerce also accepts the key as query parameters over HTTPS.
        return config('woocommerce.api.query_auth')
            ? $client->withQueryParameters([
                'consumer_key' => config('woocommerce.api.key'),
                'consumer_secret' => config('woocommerce.api.secret'),
            ])
            : $client->withBasicAuth((string) config('woocommerce.api.key'), (string) config('woocommerce.api.secret'));
    }

    private function meta(array $o, string $key): ?string
    {
        foreach ($o['meta_data'] ?? [] as $m) {
            if (($m['key'] ?? null) === $key && is_scalar($m['value'] ?? null) && $m['value'] !== '') {
                return (string) $m['value'];
            }
        }

        return null;
    }

    /** REST dates ('2026-11-30T12:11:24', GMT) as 'Y-m-d H:i:s'; blank → null. */
    private function date(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : str_replace('T', ' ', substr($value, 0, 19));
    }

    /**
     * Subscription links already stored for these orders.
     *
     * @param  array<int, int>  $ids
     * @return array<int, array{0: int, 1: string}>
     */
    private function knownLinks(array $ids): array
    {
        $links = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            DB::table((new Record)->getTable())
                ->whereIn('id', $chunk)
                ->whereNotNull('subscription_id')
                ->whereIn('order_relationship', ['parent', 'renewal'])
                ->get(['id', 'subscription_id', 'order_relationship'])
                ->each(function ($r) use (&$links) {
                    $links[(int) $r->id] = [(int) $r->subscription_id, (string) $r->order_relationship];
                });
        }

        return $links;
    }
}
