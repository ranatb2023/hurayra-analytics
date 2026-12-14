<?php

namespace Tests\Feature;

use App\Models\GoogleConnection;
use App\Services\GoogleOAuth;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    private const REVOKE = 'https://oauth2.googleapis.com/revoke';

    /** Scopes the fake consent screen grants. */
    private string $grantedScope = '';

    private bool $refreshRevoked = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC'));
        config([
            'google-marketing.oauth' => ['client_id' => 'fixture-client', 'client_secret' => 'fixture-secret', 'redirect_uri' => null],
            // A .env fallback for another property: a connection must win over it.
            'google-marketing.gsc' => ['site_url' => 'sc-domain:fallback.test', 'service_account_path' => 'missing.json'],
        ]);
        Http::preventStrayRequests();
    }

    private function fakeGoogle(array $extra = []): void
    {
        Http::fake($extra + [
            self::TOKEN => function (Request $request) {
                if ($request['grant_type'] === 'authorization_code') {
                    return Http::response([
                        'access_token' => 'fixture-access',
                        'refresh_token' => 'fixture-refresh',
                        'scope' => 'openid https://www.googleapis.com/auth/userinfo.email '.$this->grantedScope,
                        'id_token' => 'header.'.rtrim(strtr(base64_encode(json_encode(['email' => 'owner@example.test'])), '+/', '-_'), '=').'.signature',
                    ]);
                }

                return $this->refreshRevoked
                    ? Http::response(['error' => 'invalid_grant'], 400)
                    : Http::response(['access_token' => 'fixture-access']);
            },
            self::REVOKE => Http::response(),
        ]);
    }

    /** Runs the consent round trip and returns the callback response. */
    private function signIn(string $source, array $callback = [])
    {
        $redirect = $this->post("/settings/integrations/{$source}/connect")->assertRedirect();
        parse_str(parse_url($redirect->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $redirect->headers->get('Location'));
        $this->assertSame(route('integrations.callback'), $query['redirect_uri']);
        $this->assertStringContainsString(GoogleOAuth::SCOPES[$source], $query['scope']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame('S256', $query['code_challenge_method']);

        return $this->get('/settings/integrations/google/callback?'.http_build_query($callback + ['state' => $query['state'], 'code' => 'fixture-code']));
    }

    public function test_search_console_connects_lists_properties_and_syncs_the_chosen_one(): void
    {
        $this->grantedScope = GoogleOAuth::SCOPES['gsc'];
        $this->fakeGoogle([
            'https://www.googleapis.com/webmasters/v3/sites' => Http::response(['siteEntry' => [
                ['siteUrl' => 'sc-domain:example.test', 'permissionLevel' => 'siteOwner'],
                ['siteUrl' => 'https://unverified.example.test/', 'permissionLevel' => 'siteUnverifiedUser'],
            ]]),
            'https://www.googleapis.com/webmasters/v3/sites/*' => fn (Request $request) => Http::response(['rows' => [
                ['keys' => [$request['dimensions'][0] === 'date' ? '2026-12-10' : 'sample'], 'clicks' => 4, 'impressions' => 40, 'ctr' => .1, 'position' => 3],
            ]]),
        ]);

        $this->signIn('gsc')->assertRedirect(route('integrations.index'));
        $connection = GoogleConnection::where('source', 'gsc')->sole();
        $this->assertSame('owner@example.test', $connection->google_email);
        $this->assertNull($connection->account_id);
        $this->assertNotSame('fixture-refresh', DB::table('google_connections')->value('refresh_token'), 'The refresh token is stored encrypted.');
        $this->assertSame('fixture-refresh', $connection->refresh_token);

        $this->get('/settings/integrations')->assertOk()
            ->assertSee('Choose an account')
            ->assertSee('sc-domain:example.test')
            ->assertDontSee('unverified.example.test');

        $this->put('/settings/integrations/gsc', ['account' => 'sc-domain:not-listed.test'])->assertSessionHasErrors('google');
        $this->put('/settings/integrations/gsc', ['account' => 'sc-domain:example.test'])
            ->assertRedirect(route('integrations.index'))->assertSessionHas('status');

        $this->assertSame('sc-domain:example.test', $connection->fresh()->account_id);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode('sc-domain:example.test'))
            && $request->hasHeader('Authorization', 'Bearer fixture-access'));
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertJsonPath('gsc.state', 'ok')
            ->assertJsonPath('gsc.summary.clicks', 4);
    }

    public function test_ads_lists_client_accounts_under_a_manager_and_syncs_with_the_login_customer(): void
    {
        $this->grantedScope = GoogleOAuth::SCOPES['ads'];
        $stream = 'https://googleads.googleapis.com/v26/customers/*';
        $this->fakeGoogle([
            'https://googleads.googleapis.com/v26/customers:listAccessibleCustomers' => Http::response([
                'resourceNames' => ['customers/1111111111', 'customers/2222222222'],
            ]),
            $stream => function (Request $request) {
                $query = $request['query'];
                if (str_contains($query, 'FROM customer_client')) {
                    return Http::response([['results' => str_contains($request->url(), '1111111111') ? [
                        ['customerClient' => ['id' => '1111111111', 'descriptiveName' => 'Sample manager', 'manager' => true, 'status' => 'ENABLED']],
                        ['customerClient' => ['id' => '3333333333', 'descriptiveName' => 'Sample brand', 'manager' => false, 'status' => 'ENABLED']],
                        ['customerClient' => ['id' => '4444444444', 'descriptiveName' => 'Closed brand', 'manager' => false, 'status' => 'CANCELED']],
                    ] : [
                        ['customerClient' => ['id' => '2222222222', 'descriptiveName' => '', 'manager' => false, 'status' => 'ENABLED']],
                    ]]]);
                }
                if (str_contains($query, 'FROM customer ')) {
                    return Http::response([['results' => [['customer' => ['currencyCode' => 'GBP', 'timeZone' => 'Europe/London']]]]]);
                }

                return Http::response([['results' => [[
                    'segments' => ['date' => '2026-12-10'],
                    'campaign' => ['id' => '9', 'name' => 'Sample campaign', 'status' => 'ENABLED'],
                    'metrics' => ['costMicros' => '5000000', 'clicks' => '2', 'impressions' => '20'],
                ]]]]);
            },
        ]);

        $this->signIn('ads')->assertRedirect(route('integrations.index'));
        $this->get('/settings/integrations')->assertOk()
            ->assertSee('Sample brand (333-333-3333)')
            ->assertSee('222-222-2222')
            ->assertDontSee('Sample manager')
            ->assertDontSee('Closed brand');

        $this->put('/settings/integrations/ads', ['account' => '3333333333'])->assertSessionHas('status');

        $connection = GoogleConnection::where('source', 'ads')->sole();
        $this->assertSame('1111111111', $connection->login_customer_id);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://googleads.googleapis.com/v26/customers/3333333333/googleAds:searchStream'
            && $request->hasHeader('login-customer-id', '1111111111'));
        $this->getJson('/api/marketing/google?granularity=month&year=2026&month=12')
            ->assertJsonPath('ads.state', 'ok')
            ->assertJsonPath('ads.currency', 'GBP')
            ->assertJsonPath('ads.summary.cost_micros', 5000000);
    }

    public function test_ads_picker_explains_why_google_refused_every_account(): void
    {
        $this->grantedScope = GoogleOAuth::SCOPES['ads'];
        $this->fakeGoogle([
            'https://googleads.googleapis.com/v26/customers:listAccessibleCustomers' => Http::response([
                'resourceNames' => ['customers/5555555555'],
            ]),
            'https://googleads.googleapis.com/v26/customers/*' => Http::response([[
                'error' => [
                    'code' => 403,
                    'message' => 'The caller does not have permission',
                    'details' => [['errors' => [[
                        'errorCode' => ['authorizationError' => 'DEVELOPER_TOKEN_NOT_APPROVED'],
                        'message' => 'The developer token is only approved for use with test accounts.',
                    ]]]],
                ],
            ]], 403),
        ]);

        $this->signIn('ads')->assertRedirect(route('integrations.index'));
        $this->get('/settings/integrations')->assertOk()
            ->assertSee('would not read it')
            ->assertSee('only has test access')
            ->assertSee('DEVELOPER_TOKEN_NOT_APPROVED')
            ->assertDontSee('has no active Ads accounts');
    }

    public function test_ads_picker_explains_a_cloud_project_limited_to_test_accounts(): void
    {
        $this->grantedScope = GoogleOAuth::SCOPES['ads'];
        $this->fakeGoogle([
            'https://googleads.googleapis.com/v26/customers:listAccessibleCustomers' => Http::response([
                'resourceNames' => ['customers/5555555555'],
            ]),
            'https://googleads.googleapis.com/v26/customers/*' => Http::response([[
                'error' => ['code' => 403, 'message' => 'The caller does not have permission', 'details' => [['errors' => [[
                    'errorCode' => ['authorizationError' => 'CLOUD_PROJECT_NOT_APPROVED_FOR_PRODUCTION'],
                    'message' => 'The Google Cloud project is only approved for use with test accounts.',
                ]]]]],
            ]], 403),
        ]);

        $this->signIn('ads')->assertRedirect(route('integrations.index'));
        $this->get('/settings/integrations')->assertOk()
            ->assertSee('only approved for test accounts')
            ->assertSee('Apply for Basic access');
    }

    public function test_callback_rejects_a_forged_state_a_denial_and_a_missing_scope(): void
    {
        $this->grantedScope = 'https://www.googleapis.com/auth/userinfo.profile';
        $this->fakeGoogle();

        $this->post('/settings/integrations/gsc/connect');
        $this->get('/settings/integrations/google/callback?state=forged&code=fixture-code')->assertSessionHasErrors('google');

        $this->signIn('gsc', ['error' => 'access_denied', 'code' => null])->assertSessionHasErrors('google');
        Http::assertNotSent(fn (Request $request) => $request->url() === self::TOKEN);

        $this->signIn('gsc')->assertSessionHasErrors('google');
        Http::assertSent(fn (Request $request) => $request->url() === self::REVOKE && $request['token'] === 'fixture-refresh');
        $this->assertDatabaseCount('google_connections', 0);
    }

    public function test_a_revoked_sign_in_asks_for_a_reconnect_and_disconnect_falls_back_to_env(): void
    {
        $this->fakeGoogle();
        GoogleConnection::create([
            'source' => 'gsc', 'google_email' => 'owner@example.test', 'refresh_token' => 'fixture-refresh',
            'account_id' => 'sc-domain:example.test', 'account_name' => 'sc-domain:example.test',
        ]);
        $this->refreshRevoked = true;

        $this->artisan('google-marketing:sync', ['source' => 'gsc'])->assertFailed();
        $this->assertTrue(GoogleConnection::sole()->reauth_required);
        $this->get('/settings/integrations')->assertOk()->assertSee('Reconnect needed')->assertSee('Reconnect Search Console');

        $this->delete('/settings/integrations/gsc')->assertSessionHas('status');
        $this->assertDatabaseCount('google_connections', 0);
        Http::assertSent(fn (Request $request) => $request->url() === self::REVOKE);
        $this->get('/settings/integrations')->assertSee('sc-domain:fallback.test')->assertSee('Using .env settings');
    }

    public function test_connect_requires_an_oauth_client(): void
    {
        config(['google-marketing.oauth.client_id' => '']);

        $this->get('/settings/integrations')->assertOk()->assertSee('Google sign-in is not set up yet');
        $this->post('/settings/integrations/gsc/connect')->assertRedirect(route('integrations.index'))->assertSessionHasErrors('google');
        $this->post('/settings/integrations/unknown/connect')->assertNotFound();
    }
}
