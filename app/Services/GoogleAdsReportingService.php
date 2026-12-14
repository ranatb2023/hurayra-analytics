<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAdsReportingService
{
    public const CAMPAIGN_QUERY = <<<'GAQL'
        SELECT
          segments.date,
          campaign.id,
          campaign.name,
          campaign.status,
          metrics.cost_micros,
          metrics.impressions,
          metrics.clicks,
          metrics.conversions,
          metrics.conversions_value
        FROM campaign
        WHERE segments.date DURING LAST_30_DAYS
        GAQL;

    private const API = 'https://googleads.googleapis.com/v26';

    /** Upper bound on directly accessible accounts the picker expands. */
    private const MAX_ROOT_ACCOUNTS = 25;

    public function __construct(private readonly GoogleOAuth $oauth) {}

    /**
     * Advertiser accounts the signed-in Google user can report on, including
     * the clients of any manager account they hold, for the account picker.
     *
     * @return list<array{id: string, name: string, login: ?string}>
     */
    public function accounts(string $accessToken): array
    {
        $response = $this->http($accessToken)->get(self::API.'/customers:listAccessibleCustomers');
        if (! $response->successful()) {
            $detail = trim(mb_substr((string) $response->json('error.message'), 0, 200));
            throw new RuntimeException('Google Ads did not list the accounts for this Google user (HTTP '.$response->status().')'.($detail !== '' ? ': '.$detail : '.'));
        }

        $accounts = [];
        $refusals = [];
        $roots = array_slice((array) $response->json('resourceNames', []), 0, self::MAX_ROOT_ACCOUNTS);
        foreach ($roots as $resource) {
            $root = (string) preg_replace('~^customers/~', '', (string) $resource);
            try {
                $chunks = $this->chunks($this->http($accessToken, $root)->post(self::API."/customers/{$root}/googleAds:searchStream", [
                    'query' => 'SELECT customer_client.id, customer_client.descriptive_name, customer_client.manager, customer_client.status FROM customer_client WHERE customer_client.level <= 1',
                ]));
            } catch (RuntimeException $error) {
                // A cancelled or suspended account cannot be queried; keep the
                // reason in case no account can be, so the page can say why.
                $refusals[] = str_replace('Google Ads SearchStream failed. ', '', $error->getMessage());

                continue;
            }
            foreach ($chunks as $chunk) {
                foreach ($chunk['results'] ?? [] as $row) {
                    $client = $row['customerClient'] ?? [];
                    $id = (string) ($client['id'] ?? '');
                    if (! preg_match('/^\d{10}$/D', $id) || ($client['manager'] ?? false) || ($client['status'] ?? 'ENABLED') !== 'ENABLED') {
                        continue;
                    }
                    $label = substr($id, 0, 3).'-'.substr($id, 3, 3).'-'.substr($id, 6);
                    $name = trim((string) ($client['descriptiveName'] ?? ''));
                    $accounts[$id] ??= [
                        'id' => $id,
                        'name' => $name !== '' ? "{$name} ({$label})" : $label,
                        'login' => $id === $root ? null : $root,
                    ];
                }
            }
        }

        if ($accounts === [] && $refusals !== []) {
            throw new RuntimeException('Google Ads found '.count($roots).' account'.(count($roots) === 1 ? '' : 's')
                .' for this Google user but would not read '.(count($roots) === 1 ? 'it' : 'any of them').'. '.$refusals[0]);
        }

        return collect($accounts)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /**
     * Google's reason for a refused request, with a plain next step for the
     * refusals a first connection usually meets.
     */
    private function refusal(Response $response): string
    {
        $body = $response->json();
        $error = is_array($body) ? ($body['error'] ?? ($body[0]['error'] ?? [])) : [];
        $detail = (array) ($error['details'][0]['errors'][0] ?? []);
        $code = (string) collect((array) ($detail['errorCode'] ?? []))->first();
        $message = trim(mb_substr((string) ($detail['message'] ?? $error['message'] ?? ''), 0, 200));

        $hint = match ($code) {
            'DEVELOPER_TOKEN_NOT_APPROVED' => 'The developer token (GOOGLE_ADS_DEVELOPER_TOKEN) only has test access, which cannot read live accounts. Apply for Basic access in Google Ads > Tools > API Center.',
            'CLOUD_PROJECT_NOT_APPROVED_FOR_PRODUCTION' => 'The Google Cloud project behind the OAuth client is only approved for test accounts. Apply for Basic access in Google Ads > Tools > API Center (on the manager account), then reconnect.',
            'DEVELOPER_TOKEN_PROHIBITED', 'DEVELOPER_TOKEN_INVALID' => 'Google rejected the developer token (GOOGLE_ADS_DEVELOPER_TOKEN). Copy it again from Google Ads > Tools > API Center.',
            'CUSTOMER_NOT_ENABLED' => 'The Ads account is not active yet. Finish its setup and billing in Google Ads, then try again.',
            'USER_PERMISSION_DENIED' => 'This Google user has no access to the account. Add it in Google Ads > Admin > Access and security.',
            default => null,
        };

        return trim(($hint ?? '').' (Google: '.($message !== '' ? $message : 'HTTP '.$response->status()).($code !== '' ? ', '.$code : '').')');
    }

    /**
     * $auth['client'] is null for a connected account, which signed in through
     * the Settings OAuth client; the .env fallback passes its own client.
     *
     * @param  array{refresh_token: string, login_customer_id?: ?string, client?: ?array}  $auth
     */
    public function snapshot(string $customerId, array $auth): array
    {
        $accessToken = $this->oauth->accessToken($auth['refresh_token'], $auth['client'] ?? null);
        $http = $this->http($accessToken, $auth['login_customer_id'] ?? null)->timeout(90);
        $endpoint = self::API."/customers/{$customerId}/googleAds:searchStream";

        $account = $this->chunks($http->post($endpoint, [
            'query' => 'SELECT customer.currency_code, customer.time_zone FROM customer LIMIT 1',
        ]))[0]['results'][0]['customer'] ?? [];
        if (empty($account['currencyCode']) || empty($account['timeZone'])) {
            throw new RuntimeException('Google Ads did not return the account currency and time zone.');
        }

        $today = CarbonImmutable::today($account['timeZone']);
        $daily = [];
        foreach ($this->chunks($http->post($endpoint, ['query' => self::CAMPAIGN_QUERY])) as $chunk) {
            foreach ($chunk['results'] ?? [] as $row) {
                $metrics = $row['metrics'] ?? [];
                $daily[] = [
                    'date' => $row['segments']['date'],
                    'campaign_id' => (string) $row['campaign']['id'],
                    'campaign_name' => $row['campaign']['name'] ?? '',
                    'campaign_status' => $row['campaign']['status'] ?? 'UNKNOWN',
                    'cost_micros' => (int) ($metrics['costMicros'] ?? 0),
                    'impressions' => (int) ($metrics['impressions'] ?? 0),
                    'clicks' => (int) ($metrics['clicks'] ?? 0),
                    'conversions' => (float) ($metrics['conversions'] ?? 0),
                    'conversions_value' => (float) ($metrics['conversionsValue'] ?? 0),
                ];
            }
        }

        return [
            'start' => $today->subDays(30)->toDateString(),
            'end' => $today->subDay()->toDateString(),
            'currency' => $account['currencyCode'],
            'timezone' => $account['timeZone'],
            'daily' => $daily,
        ];
    }

    private function http(string $accessToken, ?string $loginCustomerId = null): PendingRequest
    {
        return Http::withToken($accessToken)->acceptJson()->connectTimeout(10)->timeout(30)->withHeaders(array_filter([
            'login-customer-id' => $loginCustomerId,
            'developer-token' => config('google-marketing.ads.developer_token'),
        ]));
    }

    private function chunks(Response $response): array
    {
        $chunks = $response->json();
        if (! $response->successful() || ! is_array($chunks) || ! array_is_list($chunks)) {
            throw new RuntimeException('Google Ads SearchStream failed. '.$this->refusal($response), $response->status());
        }
        foreach ($chunks as $chunk) {
            if (! is_array($chunk) || isset($chunk['error'])) {
                throw new RuntimeException('Google Ads SearchStream returned an invalid batch.');
            }
        }

        return $chunks;
    }
}
