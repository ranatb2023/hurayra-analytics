<?php

namespace Tests\Feature;

use App\Services\WooSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * woo:sync reads the cancellation form from the store's
 * hpf-cancel-surveys endpoint (wordpress/mu-plugins), so the panel no longer
 * needs a CSV upload.
 */
class CancelSurveySyncTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTE = 'shop.test/wp-json/wc/v3/hpf-cancel-surveys*';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'woocommerce.enabled' => true,
            'woocommerce.api' => ['url' => 'https://shop.test', 'key' => 'ck_test', 'secret' => 'cs_test', 'query_auth' => false],
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-10-31 12:00:00', 'UTC'));
        DB::table('sync_state')->delete();
    }

    /** A plugin row, as the endpoint returns it (strings and nulls, like the CSV). */
    private function row(?int $survey, int $subscription, array $overrides = []): array
    {
        return $overrides + [
            'survey_id' => $survey === null ? null : (string) $survey,
            'subscription_id' => (string) $subscription,
            'submitted_at' => $survey === null ? null : '2026-10-05 09:00:00',
            'email' => $survey === null ? null : 'Someone@Example.test',
            'customer_name' => null,
            'reason' => $survey === null ? null : 'too-expensive',
            'satisfaction' => null,
            'would_return' => null,
            'feedback' => null,
            'subscription_total' => null,
            'currency' => null,
            'products' => null,
            'retention_used' => $survey === null ? 'yes' : 'no',
            'retention_percent' => null,
            'retention_shipping' => null,
            'retention_accepted_at' => $survey === null ? '2026-10-06 10:00:00' : null,
            'retention_spent_orders' => '0',
            'retention_first_spent_at' => null,
        ];
    }

    /** What the survey endpoint serves, a page per entry; change it between syncs. */
    private array $pages = [];

    private bool $faked = false;

    /** An empty order store, and the survey endpoint serving $pages. */
    private function fakeStore(array $pages): void
    {
        $this->pages = $pages;

        if ($this->faked) {
            return;
        }
        $this->faked = true;

        Http::fake([
            'shop.test/wp-json/wc/v3/subscriptions*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            'shop.test/wp-json/wc/v3/orders*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            self::ROUTE => function (Request $request) {
                $page = (int) ($request->data()['page'] ?? 1);

                return Http::response($this->pages[$page - 1] ?? [], 200, ['X-WP-TotalPages' => (string) count($this->pages)]);
            },
        ]);
    }

    private function surveyRequests(): int
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), 'hpf-cancel-surveys'))->count();
    }

    public function test_a_full_sync_reads_every_page_of_the_cancellation_form(): void
    {
        $this->fakeStore([
            [$this->row(101, 11), $this->row(102, 12)],
            [$this->row(null, 14)],
        ]);

        $result = app(WooSyncService::class)->sync(true);

        $this->assertSame(3, $result['surveys']);
        $this->assertSame(2, $this->surveyRequests());
        $this->assertEqualsCanonicalizing(
            ['survey:101', 'survey:102', 'sub:14'],
            DB::table('cancellation_surveys')->pluck('source_key')->all(),
        );
        $this->assertSame('someone@example.test', DB::table('cancellation_surveys')->where('source_key', 'survey:101')->value('email'));
        $this->assertTrue(app(WooSyncService::class)->surveysSynced());

        $res = $this->getJson('/api/metrics/cancellation-surveys?granularity=month&year=2026&month=10')->assertOk();
        $this->assertTrue($res->json('synced'));
        $this->assertSame(2, $res->json('surveys'));
    }

    public function test_the_table_follows_the_store_once_an_offer_gets_its_survey(): void
    {
        // Accepted the offer, no survey yet; later the survey arrives.
        $this->fakeStore([[$this->row(null, 14)]]);
        app(WooSyncService::class)->sync(true);

        $this->fakeStore([[$this->row(103, 14, ['retention_used' => 'yes', 'retention_accepted_at' => '2026-10-06 10:00:00'])]]);
        app(WooSyncService::class)->sync(true);

        $this->assertSame(['survey:103'], DB::table('cancellation_surveys')->pluck('source_key')->all());
    }

    public function test_an_empty_read_keeps_what_the_dashboard_has(): void
    {
        $this->fakeStore([[$this->row(101, 11)]]);
        app(WooSyncService::class)->sync(true);

        $this->fakeStore([]);
        $result = app(WooSyncService::class)->sync(true);

        $this->assertSame(0, $result['surveys']);
        $this->assertSame(1, DB::table('cancellation_surveys')->count());
    }

    public function test_incremental_syncs_read_the_form_at_most_hourly(): void
    {
        $this->fakeStore([[$this->row(101, 11)]]);
        $sync = app(WooSyncService::class);

        $sync->sync(true);
        $this->assertNull($sync->sync()['surveys']);
        $this->assertSame(1, $this->surveyRequests());

        $this->travel(61)->minutes();
        $this->assertSame(1, $sync->sync()['surveys']);
        $this->assertSame(2, $this->surveyRequests());
    }

    public function test_a_store_without_the_plugin_still_syncs_orders_and_says_why(): void
    {
        Http::fake([
            'shop.test/wp-json/wc/v3/subscriptions*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            'shop.test/wp-json/wc/v3/orders*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            self::ROUTE => Http::response(['code' => 'rest_no_route', 'message' => 'No route was found matching the URL and request method.', 'data' => ['status' => 404]], 404),
        ]);

        $result = app(WooSyncService::class)->sync(true);

        $this->assertNull($result['surveys']);
        $this->assertSame(1, $this->surveyRequests(), 'a missing route is not retried');
        $this->assertSame('ok', DB::table('sync_state')->where('key', 'last_sync_status')->value('value'));
        $this->assertSame('missing', DB::table('sync_state')->where('key', WooSyncService::SURVEYS_STATUS)->value('value'));
        $this->assertFalse(app(WooSyncService::class)->surveysSynced());

        $this->artisan('woo:sync', ['--full' => true])
            ->expectsOutputToContain('Cancellation form not synced')
            ->assertSuccessful();
    }

    public function test_a_failing_survey_read_does_not_fail_the_orders_sync(): void
    {
        Http::fake([
            'shop.test/wp-json/wc/v3/subscriptions*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            'shop.test/wp-json/wc/v3/orders*' => Http::response([], 200, ['X-WP-TotalPages' => '0']),
            self::ROUTE => Http::response(['code' => 'hpf_cancel_surveys_query', 'message' => 'The cancellation survey query failed.'], 500),
        ]);

        $result = app(WooSyncService::class)->sync(true);

        $this->assertNull($result['surveys']);
        $this->assertSame('ok', DB::table('sync_state')->where('key', 'last_sync_status')->value('value'));
        $this->assertSame('failed', DB::table('sync_state')->where('key', WooSyncService::SURVEYS_STATUS)->value('value'));
        $this->assertStringContainsString('query failed', (string) DB::table('sync_state')->where('key', WooSyncService::SURVEYS_ERROR)->value('value'));
    }
}
