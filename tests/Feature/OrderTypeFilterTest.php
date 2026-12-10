<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Services\CsvImportService;
use App\Services\MetricsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard's Orders filter: trial packs (orders WooCommerce flagged with
 * the trial_pack meta field, and the subscriptions such an order started) vs
 * normal orders.
 */
class OrderTypeFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['metrics.trial_max_total' => null]);

        // Subscription 1 started on a trial pack, then renewed at GBP 30.
        $this->sub(1);
        $this->order(11, 1, 'parent', 4.99, trial: true);
        $this->order(12, 1, 'renewal', 30.00);

        // Subscription 2 started normally at GBP 30.
        $this->sub(2);
        $this->order(21, 2, 'parent', 30.00);

        // A one-off trial pack, and two one-off normal orders (one cheap).
        $this->order(31, null, 'one_time', 3.00, trial: true);
        $this->order(41, null, 'one_time', 25.00);
        $this->order(42, null, 'one_time', 2.50);
    }

    private function sub(int $id): void
    {
        Record::create([
            'id' => $id, 'record_type' => 'shop_subscription', 'status' => 'active',
            'date_created_gmt' => '2026-10-02 10:00:00', 'total_amount' => 30,
            'order_relationship' => 'subscription', 'billing_email' => "s{$id}@example.test",
            'billing_period' => 'month', 'billing_interval' => 1,
        ]);
    }

    private function order(int $id, ?int $sub, string $relationship, float $total, bool $trial = false): void
    {
        Record::create([
            'id' => $id, 'record_type' => 'shop_order', 'status' => 'completed',
            'date_created_gmt' => '2026-10-05 10:00:00', 'total_amount' => $total, 'subscription_id' => $sub,
            'order_relationship' => $relationship, 'billing_email' => "o{$id}@example.test",
            'trial_pack' => $trial,
        ]);
    }

    private function october(?string $type): array
    {
        $start = CarbonImmutable::parse('2026-10-01 00:00:00', 'Europe/London');

        return (new MetricsService)->forOrderType($type)->compute($start, $start->addMonth());
    }

    public function test_trial_and_normal_split_the_whole(): void
    {
        $all = $this->october(null);
        $trial = $this->october('trial');
        $normal = $this->october('normal');

        // Trial: the flagged pack, its GBP 30 renewal, and the flagged one-off.
        $this->assertEqualsWithDelta(37.99, $trial['total_revenue'], 0.001);
        // Normal: the GBP 30 parent and both unflagged one-offs. A one-off has
        // no subscription_id: a NULL there must not drop it from both views.
        $this->assertEqualsWithDelta(57.50, $normal['total_revenue'], 0.001);
        $this->assertEqualsWithDelta($all['total_revenue'], $trial['total_revenue'] + $normal['total_revenue'], 0.001);

        $this->assertSame(1, $trial['new_subscribers']);
        $this->assertSame(1, $normal['new_subscribers']);
        $this->assertSame($all['new_subscribers'], $trial['new_subscribers'] + $normal['new_subscribers']);
    }

    public function test_a_price_limit_adds_cheap_orders_to_trial(): void
    {
        config(['metrics.trial_max_total' => 2.50]);

        // The GBP 2.50 one-off now counts too.
        $this->assertEqualsWithDelta(40.49, $this->october('trial')['total_revenue'], 0.001);
        $this->assertEqualsWithDelta(55.00, $this->october('normal')['total_revenue'], 0.001);
    }

    public function test_with_no_flagged_orders_and_no_limit_the_filter_is_ignored(): void
    {
        Record::query()->update(['trial_pack' => false]);

        $this->assertSame($this->october(null)['total_revenue'], $this->october('trial')['total_revenue']);
        $this->assertNull((new MetricsService)->forOrderType('trial')->orderType());
    }

    public function test_unknown_types_mean_all_orders(): void
    {
        $this->assertNull((new MetricsService)->forOrderType('bogus')->orderType());
    }

    public function test_the_endpoints_follow_the_filter(): void
    {
        $query = 'granularity=month&year=2026&month=10';

        $trial = $this->getJson("/api/metrics/summary?{$query}&order_type=trial")->assertOk()->json('metrics');
        $all = $this->getJson("/api/metrics/summary?{$query}")->assertOk()->json('metrics');

        $this->assertEqualsWithDelta(37.99, $trial['total_revenue'], 0.001);
        $this->assertEqualsWithDelta(95.49, $all['total_revenue'], 0.001);

        // The tables and lists accept it too.
        foreach (['top-customers', 'cohorts', 'segments?dimension=channel', 'renewals?days=14',
            'audience?audience=cross_sell', 'history?months=3', 'churned-subscriptions', 'on-hold',
            'cancellation-surveys', 'one-time-to-subscription', 'cohort-value', 'sparklines'] as $endpoint) {
            $sep = str_contains($endpoint, '?') ? '&' : '?';
            $this->getJson("/api/metrics/{$endpoint}{$sep}{$query}&order_type=trial")->assertOk();
        }
    }

    public function test_the_dashboard_shows_trial_sections_not_a_top_bar_filter(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-trial-overview', false)
            ->assertSee('Trial Pack Subscribers')
            ->assertDontSee('orderTypeOptions()', false)
            ->assertDontSee('No trial pack orders yet');

        Record::query()->update(['trial_pack' => false]);
        $this->get('/')->assertOk()->assertSee('No trial pack orders yet');
    }

    public function test_the_trial_packs_endpoint_reports_the_period(): void
    {
        // Subscription 1 (trial) paid its GBP 30 renewal; add a third trial
        // subscription that was cancelled without ever paying full price.
        $this->sub(3);
        $this->order(51, 3, 'parent', 4.99, trial: true);
        Record::where('id', 3)->update(['status' => 'cancelled']);

        $d = $this->getJson('/api/metrics/trial-packs?granularity=month&year=2026&month=10')->assertOk()->json();

        $this->assertTrue($d['available']);
        // Sold: the two subscription trial packs and the one-off one.
        $this->assertSame(3, $d['sold']['orders']);
        $this->assertSame(2, $d['sold']['with_subscription']);
        $this->assertSame(1, $d['sold']['one_off']);
        $this->assertEqualsWithDelta(12.98, $d['sold']['revenue'], 0.001);

        $this->assertSame(2, $d['started']['total']);
        $this->assertSame(1, $d['started']['converted']);
        $this->assertSame(1, $d['started']['cancelled_before_paying']);
        $this->assertSame(0, $d['started']['awaiting']);
        $this->assertEquals(50.0, $d['started']['conversion_rate']);
        $this->assertSame(1, $d['converted_in_period']);
        $this->assertSame(2, $d['book']['new_subscribers']);

        $rows = collect($d['rows'])->keyBy('id');
        $this->assertSame('converted', $rows[1]['outcome']);
        $this->assertSame(1, $rows[1]['renewals_paid']);
        $this->assertEqualsWithDelta(4.99, $rows[1]['trial_price'], 0.001);
        $this->assertSame('cancelled_before_paying', $rows[3]['outcome']);
        $this->assertFalse($rows->has(2)); // the normal subscription
    }

    public function test_a_csv_with_a_trial_pack_column_sets_the_flag_and_one_without_keeps_it(): void
    {
        $csv = app(CsvImportService::class);
        $header = ['id', 'record_type', 'status', 'date_created_gmt', 'total_amount', 'subscription_id', 'order_relationship', 'billing_email'];
        $values = ['41', 'shop_order', 'wc-completed', '2026-10-05 10:00:00', '25.00', '', 'one_time', 'o41@example.test'];

        $csv->upsert([$csv->normaliseRow([...$values, 'yes'], array_flip([...$header, 'trial_pack']), null)]);
        $this->assertTrue(Record::find(41)->trial_pack);

        // An older export without the column must not wipe the flag.
        $csv->upsert([$csv->normaliseRow($values, array_flip($header), null)]);
        $this->assertTrue(Record::find(41)->trial_pack);
    }
}
