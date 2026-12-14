<?php

namespace Tests\Feature;

use App\Models\GoogleConnection;
use App\Services\GoogleAdsBigQueryService;
use App\Services\GoogleMarketingSync;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class GoogleAdsBigQueryTest extends TestCase
{
    use RefreshDatabase;

    private const QUERIES = 'https://bigquery.googleapis.com/bigquery/v2/projects/sample-warehouse/queries';

    protected function setUp(): void
    {
        parent::setUp();

        config(['google-marketing.ads' => [
            'client_id' => null, 'client_secret' => null, 'refresh_token' => null, 'developer_token' => null,
            'customer_id' => '1234567890', 'login_customer_id' => null,
            'bigquery' => [
                'credentials_path' => 'credentials/sample-bigquery.json',
                'project' => 'sample-warehouse',
                'dataset' => 'raw_google_ads',
                'location' => 'europe-west2',
            ],
        ]]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC'));

        $files = Mockery::mock(Filesystem::class);
        $files->shouldReceive('exists')->andReturn(true);
        $files->shouldReceive('get')->andReturn('{"type":"service_account"}');
        $service = Mockery::mock(GoogleAdsBigQueryService::class, [$files])->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('accessToken')->with(['type' => 'service_account'])->andReturn('fixture-access');
        $this->app->instance(GoogleAdsBigQueryService::class, $service);
    }

    public function test_bigquery_rows_sync_into_the_same_ads_report(): void
    {
        $result = fn (array $fields, array $rows, array $extra = []) => Http::response($extra + [
            'jobComplete' => true,
            'jobReference' => ['jobId' => 'job-daily'],
            'schema' => ['fields' => array_map(fn ($name) => ['name' => $name], $fields)],
            'rows' => array_map(fn ($row) => ['f' => array_map(fn ($value) => ['v' => $value], $row)], $rows),
        ]);
        $daily = ['date', 'campaign_id', 'campaign_name', 'campaign_status', 'cost_micros', 'impressions', 'clicks', 'conversions', 'conversions_value'];
        Http::preventStrayRequests();
        Http::fake([
            self::QUERIES => fn (Request $request) => str_contains($request['query'], 'ads_Customer_1234567890')
                ? $result(['currency', 'timezone'], [['GBP', 'Europe/London']])
                // The daily query is still running when it first answers.
                : Http::response(['jobComplete' => false, 'jobReference' => ['jobId' => 'job-daily']]),
            self::QUERIES.'/job-daily*' => fn (Request $request) => str_contains($request->url(), 'pageToken=')
                ? $result($daily, [['2026-12-10', '42', 'Sample search', 'ENABLED', '2500000', '40', '4', '1.5', '30']])
                : $result($daily, [['2026-12-09', '42', 'Sample search', 'ENABLED', '1000000', '10', '1', '0', '0']], ['pageToken' => 'page-2']),
        ]);

        $this->artisan('google-marketing:sync', ['source' => 'ads'])->assertSuccessful();

        $this->assertDatabaseCount('google_ads_daily_campaigns', 2);
        Http::assertSent(fn (Request $request) => $request->url() === self::QUERIES
            && str_contains($request['query'], '`sample-warehouse.raw_google_ads.ads_CampaignBasicStats_1234567890`')
            && $request['location'] === 'europe-west2'
            && $request['useLegacySql'] === false
            && collect($request['queryParameters'])->pluck('parameterValue.value', 'name')->all() === ['start' => '2026-11-11', 'end' => '2026-12-10']);

        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertJsonPath('ads.state', 'ok')
            ->assertJsonPath('ads.currency', 'GBP')
            ->assertJsonPath('ads.summary.cost_micros', 3500000)
            ->assertJsonPath('ads.summary.clicks', 5)
            ->assertJsonPath('ads.campaigns.0.name', 'Sample search')
            ->assertJsonPath('ads.campaigns.0.conversions', 1.5);

        $this->get('/settings/integrations')->assertOk()
            ->assertSee('Using BigQuery')
            ->assertSee('123-456-7890')
            ->assertSee('sample-warehouse.raw_google_ads');
    }

    public function test_a_refused_query_shows_why_on_the_settings_page(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::QUERIES => Http::response(['error' => ['code' => 403, 'errors' => [['reason' => 'accessDenied']]]], 403)]);

        $this->artisan('google-marketing:sync', ['source' => 'ads'])->assertFailed();

        $this->get('/settings/integrations')->assertOk()
            ->assertSee('The latest sync failed.')
            ->assertSee('BigQuery Data Viewer');
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')->assertJsonPath('ads.state', 'failed');
    }

    public function test_an_ads_account_connected_in_settings_wins_over_bigquery(): void
    {
        $this->assertSame('bigquery', GoogleMarketingSync::credentials('ads')['via']);

        GoogleConnection::create([
            'source' => 'ads', 'google_email' => 'owner@example.test', 'refresh_token' => 'fixture-refresh',
            'account_id' => '9876543210', 'account_name' => 'Sample brand',
        ]);

        $this->assertSame('9876543210', GoogleMarketingSync::credentials('ads')['account']);
        $this->assertArrayNotHasKey('via', GoogleMarketingSync::credentials('ads'));
    }

    public function test_incomplete_settings_fall_back_to_not_configured(): void
    {
        config(['google-marketing.ads.bigquery.project' => 'Bad Project; DROP']);

        $this->assertFalse(GoogleAdsBigQueryService::configured());
        $this->assertNull(GoogleMarketingSync::credentials('ads'));
    }
}
