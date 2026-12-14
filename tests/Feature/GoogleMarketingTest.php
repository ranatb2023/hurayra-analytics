<?php

namespace Tests\Feature;

use App\Services\GoogleAdsReportingService;
use App\Services\GoogleOAuth;
use App\Services\GoogleSearchConsoleService;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class GoogleMarketingTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_console_queries_and_weighted_report(): void
    {
        $site = 'sc-domain:example.test';
        config(['google-marketing.gsc' => ['site_url' => $site, 'service_account_path' => 'test-credentials.json']]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC'));

        $files = Mockery::mock(Filesystem::class);
        $files->shouldReceive('get')->twice()->with(base_path('test-credentials.json'))
            ->andReturn('{"type":"service_account"}');
        $service = Mockery::mock(GoogleSearchConsoleService::class, [$files, new GoogleOAuth])->makePartial()->shouldAllowMockingProtectedMethods();
        $service->shouldReceive('accessToken')->twice()->with(['type' => 'service_account'])->andReturn('fixture-access');
        $this->app->instance(GoogleSearchConsoleService::class, $service);

        Http::preventStrayRequests();
        $denied = false;
        Http::fake(['https://www.googleapis.com/webmasters/v3/sites/*' => function (Request $request) use (&$denied) {
            if ($denied) {
                return Http::response(['error' => ['message' => 'User does not have sufficient permission for site fixture-private-property.']], 403);
            }
            return match ($request['dimensions'][0]) {
                'date' => Http::response(['metadata' => ['first_incomplete_date' => '2026-12-10'], 'rows' => [
                    ['keys' => ['2026-12-09'], 'clicks' => 1, 'impressions' => 10, 'ctr' => .1, 'position' => 20],
                    ['keys' => ['2026-12-10'], 'clicks' => 27, 'impressions' => 90, 'ctr' => .3, 'position' => 10],
                ]]),
                'query' => Http::response(['rows' => [
                    ['keys' => ['sample food'], 'clicks' => 1, 'impressions' => 10, 'ctr' => .1, 'position' => 20],
                ]]),
                'page' => Http::response(['rows' => [
                    ['keys' => ['https://example.test/food'], 'clicks' => 1, 'impressions' => 10, 'ctr' => .1, 'position' => 20],
                ]]),
            };
        }]);

        $this->artisan('google-marketing:sync', ['source' => 'gsc'])->assertSuccessful();
        Http::assertSentCount(3);
        foreach (['date' => 30, 'query' => 500, 'page' => 500] as $dimension => $limit) {
            Http::assertSent(fn (Request $request) => $request->url() === 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query'
                && $request->hasHeader('Authorization', 'Bearer fixture-access')
                && $request['dataState'] === 'all'
                && $request['dimensions'] === [$dimension]
                && $request['rowLimit'] === $limit);
        }
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertOk()
            ->assertJsonPath('gsc.summary.clicks', 28)
            ->assertJsonPath('gsc.summary.ctr', .28)
            ->assertJsonPath('gsc.summary.position', 11)
            ->assertJsonPath('gsc.incomplete_from', '2026-12-10')
            ->assertJsonPath('gsc.queries.0.label', 'sample food')
            ->assertJsonPath('gsc.pages.0.label', 'https://example.test/food')
            ->assertJsonPath('ads.state', 'not_configured');

        $denied = true;
        $this->artisan('google-marketing:sync', ['source' => 'gsc'])
            ->expectsOutput('gsc: failed')
            ->expectsOutput('Google Search Console returned HTTP 403. Grant the service account read access to the exact property in GSC_SITE_URL under Search Console > Settings > Users and permissions.')
            ->doesntExpectOutputToContain('fixture-private-property')
            ->assertFailed();
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertJsonPath('gsc.state', 'stale')
            ->assertJsonPath('gsc.summary.clicks', 28);

        config(['google-marketing.gsc.site_url' => 'sc-domain:another.test']);
        $this->getJson('/api/marketing/google?granularity=month')
            ->assertJsonPath('gsc.state', 'pending');
    }

    public function test_ads_stream_is_idempotent_and_failed_refresh_preserves_the_previous_snapshot(): void
    {
        config(['google-marketing.ads' => [
            'client_id' => 'fixture-id', 'client_secret' => 'fixture-secret', 'refresh_token' => 'fixture-refresh',
            'customer_id' => '1234567890', 'login_customer_id' => '2345678901', 'developer_token' => '',
        ]]);
        $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC'));
        $endpoint = 'https://googleads.googleapis.com/v26/customers/1234567890/googleAds:searchStream';
        $tokenResponses = Http::sequence()
            ->push(['access_token' => 'fixture-access'])
            ->push(['access_token' => 'fixture-access'])
            ->push(['error' => 'invalid_grant'], 401);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => $tokenResponses,
            $endpoint => fn (Request $request) => str_contains($request['query'], 'FROM customer')
                ? Http::response([['results' => [['customer' => ['currencyCode' => 'USD', 'timeZone' => 'America/New_York']]]]])
                : Http::response([['results' => [[
                    'segments' => ['date' => '2026-12-10'],
                    'campaign' => ['id' => '123', 'name' => 'Sample campaign', 'status' => 'ENABLED'],
                    'metrics' => ['costMicros' => '12345678', 'clicks' => '3', 'impressions' => '25', 'conversions' => 1.25, 'conversionsValue' => 49.5],
                ]]]]),
        ]);

        $this->artisan('google-marketing:sync', ['source' => 'ads'])->assertSuccessful();
        $this->artisan('google-marketing:sync', ['source' => 'ads'])->assertSuccessful();
        $this->assertDatabaseCount('google_ads_daily_campaigns', 1);
        Http::assertSent(fn (Request $request) => $request->url() === $endpoint
            && $request->hasHeader('login-customer-id', '2345678901')
            && $request['query'] === GoogleAdsReportingService::CAMPAIGN_QUERY);

        $this->artisan('google-marketing:sync', ['source' => 'ads'])->assertFailed();
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertJsonPath('ads.state', 'stale')
            ->assertJsonPath('ads.currency', 'USD')
            ->assertJsonPath('ads.coverage.1', '2026-12-10')
            ->assertJsonPath('ads.summary.cost_micros', 12345678)
            ->assertJsonPath('ads.campaigns.0.conversions', 1.25);
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=10')
            ->assertJsonPath('ads.summary', null)
            ->assertJsonPath('ads.daily', []);
    }
}
