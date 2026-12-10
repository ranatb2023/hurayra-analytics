<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Services\WooSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The REST API path of woo:sync: same rows as the database path, read with a
 * read-only API key instead of a MySQL user.
 */
class WooApiSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'woocommerce.enabled' => true,
            'woocommerce.api' => ['url' => 'https://shop.test', 'key' => 'ck_test', 'secret' => 'cs_test', 'query_auth' => false],
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00:00', 'UTC'));
    }

    private function meta(array $pairs): array
    {
        return array_map(fn ($k, $v) => ['id' => 1, 'key' => $k, 'value' => $v], array_keys($pairs), $pairs);
    }

    private function fakeStore(array $parentMeta = [], array $oneTimeLines = []): void
    {
        $subscription = [
            'id' => 500, 'parent_id' => 100, 'status' => 'cancelled', 'customer_id' => 7,
            'billing' => ['email' => 'Cat@Owner.test'], 'date_created_gmt' => '2026-10-01T09:00:00',
            'date_modified_gmt' => '2026-11-20T08:00:00', 'total' => '19.80', 'total_tax' => '3.30', 'shipping_total' => '0.00',
            'billing_period' => 'month', 'billing_interval' => '2', 'next_payment_date_gmt' => '',
            'end_date_gmt' => '', 'cancelled_date_gmt' => '2026-11-20T07:59:00',
            'line_items' => [['name' => 'Dry Chicken Cat Food', 'parent_name' => null, 'total' => '16.50']],
            'coupon_lines' => [], 'refunds' => [], 'meta_data' => $this->meta(['_wc_order_attribution_source_type' => 'utm', '_wc_order_attribution_utm_source' => 'facebook']),
        ];

        $orders = [
            [ // parent order: linked through the subscription's parent_id
                'id' => 100, 'status' => 'completed', 'customer_id' => 7, 'billing' => ['email' => 'cat@owner.test'],
                'date_created_gmt' => '2026-10-01T08:59:00', 'total' => '25.00', 'total_tax' => '4.00', 'shipping_total' => '3.00',
                'line_items' => [
                    ['name' => 'Treats', 'parent_name' => null, 'total' => '2.00'],
                    ['name' => 'Wet Food - 12 pack', 'parent_name' => 'Wet Food', 'total' => '16.00'],
                ],
                'coupon_lines' => [['code' => 'small', 'discount' => '1.00'], ['code' => 'welcome10', 'discount' => '2.00']],
                'refunds' => [['id' => 9, 'total' => '-5.00']],
                'meta_data' => $this->meta(['_wc_order_attribution_source_type' => 'typein', '_wc_order_attribution_device_type' => 'Mobile'] + $parentMeta),
            ],
            [ // renewal: linked through _subscription_renewal
                'id' => 101, 'status' => 'processing', 'customer_id' => 7, 'billing' => ['email' => 'cat@owner.test'],
                'date_created_gmt' => '2026-11-01T09:00:00', 'total' => '19.80', 'total_tax' => '3.30', 'shipping_total' => '0.00',
                'line_items' => [], 'coupon_lines' => [], 'refunds' => [],
                'meta_data' => $this->meta(['_subscription_renewal' => '500']),
            ],
            [ // one-time
                'id' => 102, 'status' => 'pending', 'customer_id' => 0, 'billing' => ['email' => 'guest@x.test'],
                'date_created_gmt' => '2026-11-30T11:00:00', 'total' => '10.00', 'total_tax' => '0', 'shipping_total' => '0',
                'line_items' => $oneTimeLines, 'coupon_lines' => [], 'refunds' => [], 'meta_data' => [],
            ],
        ];

        Http::fake([
            'shop.test/wp-json/wc/v3/subscriptions/500/notes*' => Http::response([
                ['date_created_gmt' => '2026-11-20T07:59:00', 'note' => 'Status changed from Active to Cancelled.'],
                ['date_created_gmt' => '2026-11-20T07:59:00', 'note' => 'Payment received.'],
            ]),
            'shop.test/wp-json/wc/v3/subscriptions*' => Http::response([$subscription], 200, ['X-WP-TotalPages' => '1', 'X-WP-Total' => '1']),
            'shop.test/wp-json/wc/v3/orders*' => Http::response($orders, 200, ['X-WP-TotalPages' => '1', 'X-WP-Total' => '3']),
        ]);
    }

    public function test_the_trial_pack_meta_field_flags_the_order(): void
    {
        // On the order itself, and on a line item of another.
        $this->fakeStore(['trial_pack' => 'yes'], [
            ['name' => 'Trial Pack', 'parent_name' => null, 'total' => '10.00', 'meta_data' => $this->meta(['_trial_pack' => '1'])],
        ]);

        app(WooSyncService::class)->sync(true);

        $this->assertTrue(Record::find(100)->trial_pack);
        $this->assertTrue(Record::find(102)->trial_pack);
        $this->assertFalse(Record::find(101)->trial_pack);
        $this->assertFalse(Record::find(500)->trial_pack);
    }

    public function test_an_explicit_no_is_not_a_trial_pack(): void
    {
        $this->fakeStore(['trial_pack' => 'no']);

        app(WooSyncService::class)->sync(true);

        $this->assertFalse(Record::find(100)->trial_pack);
    }

    public function test_a_requested_full_sync_runs_once_then_goes_back_to_incremental(): void
    {
        $this->fakeStore();
        $sync = app(WooSyncService::class);

        // Migrations request one (the trial_pack backfill), so start from a known state.
        DB::table('sync_state')->delete();
        $sync->sync();
        $this->assertNotNull($sync->sync()['since']);

        DB::table('sync_state')->insert(['key' => WooSyncService::FULL_SYNC_REQUESTED, 'value' => 'test']);

        $this->assertNull($sync->sync()['since']);
        $this->assertFalse(DB::table('sync_state')->where('key', WooSyncService::FULL_SYNC_REQUESTED)->exists());
        $this->assertNotNull($sync->sync()['since']);
    }

    public function test_the_trial_pack_migration_requests_a_full_sync(): void
    {
        $this->assertTrue(DB::table('sync_state')->where('key', WooSyncService::FULL_SYNC_REQUESTED)->exists());
    }

    public function test_full_sync_maps_api_rows_like_the_export(): void
    {
        $this->fakeStore();

        $result = app(WooSyncService::class)->sync(true);

        $this->assertSame(4, $result['records']);
        $this->assertSame(1, $result['changes']);

        $parent = Record::find(100);
        $this->assertSame('parent', $parent->order_relationship);
        $this->assertSame(500, (int) $parent->subscription_id);
        $this->assertEqualsWithDelta(5.0, (float) $parent->refunded_amount, 0.001);
        $this->assertEqualsWithDelta(3.0, (float) $parent->discount_amount, 0.001);

        $renewal = Record::find(101);
        $this->assertSame('renewal', $renewal->order_relationship);
        $this->assertSame(500, (int) $renewal->subscription_id);

        $this->assertSame('one_time', Record::find(102)->order_relationship);

        $sub = Record::find(500);
        $this->assertSame('shop_subscription', $sub->record_type);
        $this->assertSame('cat@owner.test', $sub->billing_email);
        $this->assertSame('2026-11-20 07:59:00', (string) $sub->ended_at);

        $this->assertSame('cancelled', DB::table('subscription_status_changes')->where('subscription_id', 500)->value('to_status'));

        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->hasHeader('Authorization'));
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');
    }

    public function test_incremental_sync_asks_only_for_changes_and_keeps_known_links(): void
    {
        $this->fakeStore();
        app(WooSyncService::class)->sync(true);

        // Next run: only the parent order changed; its subscription did not.
        Http::fake([
            'shop.test/wp-json/wc/v3/subscriptions*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            'shop.test/wp-json/wc/v3/orders*' => Http::response([[
                'id' => 100, 'status' => 'refunded', 'customer_id' => 7, 'billing' => ['email' => 'cat@owner.test'],
                'date_created_gmt' => '2026-10-01T08:59:00', 'total' => '25.00', 'total_tax' => '4.00', 'shipping_total' => '3.00',
                'line_items' => [], 'coupon_lines' => [], 'refunds' => [], 'meta_data' => [],
            ]], 200, ['X-WP-TotalPages' => '1']),
        ]);

        $this->travel(15)->minutes();
        $result = app(WooSyncService::class)->sync();

        $this->assertNotNull($result['since']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'modified_after=') && str_contains($r->url(), 'dates_are_gmt=true'));
        $this->assertSame('parent', Record::find(100)->order_relationship);
        $this->assertSame(500, (int) Record::find(100)->subscription_id);
    }
}
