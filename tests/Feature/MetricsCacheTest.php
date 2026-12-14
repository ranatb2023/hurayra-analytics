<?php

namespace Tests\Feature;

use App\Models\Record;
use App\Support\DataVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The heavy metrics endpoints are cached against DataVersion: a repeat
 * request is served from the cache, and any change to the data is visible
 * on the very next request.
 */
class MetricsCacheTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/metrics/summary?granularity=month&year=2026&month=10';

    protected function setUp(): void
    {
        parent::setUp();
        config(['metrics.trial_max_total' => null]);
    }

    private function order(int $id, float $total, bool $trial = false): void
    {
        Record::create([
            'id' => $id, 'record_type' => 'shop_order', 'status' => 'completed',
            'date_created_gmt' => '2026-10-05 10:00:00', 'total_amount' => $total, 'subscription_id' => null,
            'order_relationship' => 'one_time', 'billing_email' => "o{$id}@example.test",
            'trial_pack' => $trial,
        ]);
    }

    public function test_a_new_order_changes_the_data_version(): void
    {
        $before = DataVersion::current();
        $this->order(1, 10);

        $this->assertNotSame($before, DataVersion::current());
    }

    public function test_the_summary_reflects_new_data_on_the_next_request(): void
    {
        $this->order(1, 10);
        $first = $this->getJson(self::URL)->assertOk()->json();

        // Unchanged data: the same answer (served from the cache).
        $this->assertEquals($first, $this->getJson(self::URL)->assertOk()->json());

        $this->order(2, 25);
        $second = $this->getJson(self::URL)->assertOk()->json();

        $this->assertNotEquals($first['metrics'], $second['metrics']);
    }

    public function test_the_filter_is_part_of_the_cache_key(): void
    {
        $this->order(1, 10);
        $this->order(2, 4.99, trial: true);

        $all = $this->getJson(self::URL)->assertOk()->json('metrics');
        $trial = $this->getJson(self::URL.'&order_type=trial')->assertOk()->json('metrics');

        $this->assertNotEquals($all, $trial);
    }
}
