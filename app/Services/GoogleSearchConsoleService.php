<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSearchConsoleService
{
    public const TIMEZONE = 'America/Los_Angeles';

    private const API = 'https://www.googleapis.com/webmasters/v3/sites';

    public function __construct(
        private readonly Filesystem $files,
        private readonly GoogleOAuth $oauth,
    ) {}

    /**
     * Properties the signed-in Google user can read, for the account picker.
     *
     * @return list<array{id: string, name: string, login: null}>
     */
    public function properties(string $accessToken): array
    {
        $response = Http::withToken($accessToken)->acceptJson()->connectTimeout(10)->timeout(30)->get(self::API);
        if (! $response->successful()) {
            throw new RuntimeException('Search Console did not list the properties for this Google account (HTTP '.$response->status().').');
        }

        return collect($response->json('siteEntry', []))
            ->reject(fn ($site) => ($site['permissionLevel'] ?? '') === 'siteUnverifiedUser')
            ->map(fn ($site) => ['id' => (string) $site['siteUrl'], 'name' => (string) $site['siteUrl'], 'login' => null])
            ->sortBy('id')->values()->all();
    }

    /** @param  string|null  $refreshToken  From a connected Google account; null uses the service account. */
    public function snapshot(string $site, ?string $refreshToken = null): array
    {
        $token = $refreshToken !== null ? $this->oauth->accessToken($refreshToken) : $this->serviceAccountToken();
        $http = Http::withToken($token)->acceptJson()->connectTimeout(10)->timeout(60);
        $endpoint = self::API.'/'.rawurlencode($site).'/searchAnalytics/query';

        $end = CarbonImmutable::today(self::TIMEZONE);
        $startDate = $end->subDays(29)->toDateString();
        $endDate = $end->toDateString();
        $snapshot = ['start' => $startDate, 'end' => $endDate];

        foreach (['date' => 'daily', 'query' => 'queries', 'page' => 'pages'] as $dimension => $key) {
            $response = $http->post($endpoint, [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dataState' => 'all',
                'dimensions' => [$dimension],
                'rowLimit' => $dimension === 'date' ? 30 : 500,
            ]);
            if ($response->forbidden()) {
                $reasons = array_merge(
                    array_column((array) $response->json('error.details', []), 'reason'),
                    array_column((array) $response->json('error.errors', []), 'reason'),
                );
                $reason = match (true) {
                    (bool) array_intersect(['SERVICE_DISABLED', 'accessNotConfigured'], $reasons) => 'api_disabled',
                    (bool) array_intersect(['RATE_LIMIT_EXCEEDED', 'QUOTA_EXCEEDED', 'quotaExceeded', 'rateLimitExceeded', 'userRateLimitExceeded', 'dailyLimitExceeded'], $reasons) => 'quota',
                    in_array('insufficientPermissions', $reasons, true),
                    str_contains(strtolower((string) $response->json('error.message')), 'sufficient permission for site') => 'property_access',
                    default => 'access_denied',
                };

                throw new SearchConsoleAccessDenied($reason, $refreshToken !== null);
            }
            if (! $response->successful() || ! is_array($response->json())) {
                throw new RuntimeException('Search Console query failed.', $response->status());
            }

            $snapshot[$key] = [];
            foreach ($response->json('rows', []) as $row) {
                $snapshot[$key][] = [
                    ($dimension === 'date' ? 'date' : 'label') => $row['keys'][0],
                    'clicks' => (int) $row['clicks'],
                    'impressions' => (int) $row['impressions'],
                    'ctr' => (float) $row['ctr'],
                    'position' => (float) $row['position'],
                ];
            }
            if ($dimension === 'date') {
                $snapshot['incomplete_from'] = $response->json('metadata.first_incomplete_date')
                    ?? $response->json('metadata.firstIncompleteDate');
            }
        }

        return $snapshot;
    }

    private function serviceAccountToken(): string
    {
        $path = (string) config('google-marketing.gsc.service_account_path');
        if (! preg_match('~^(?:[a-z]:)?[/\\\\]~i', $path)) {
            $path = base_path($path);
        }

        $credentials = json_decode($this->files->get($path), true, flags: JSON_THROW_ON_ERROR);
        if (($credentials['type'] ?? null) !== 'service_account') {
            throw new RuntimeException('Expected a Google service account credential.');
        }

        return $this->accessToken($credentials);
    }

    protected function accessToken(array $json): string
    {
        $credentials = new ServiceAccountCredentials(['https://www.googleapis.com/auth/webmasters.readonly'], $json);
        $token = $credentials->fetchAuthToken()['access_token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Could not authenticate with Search Console.');
        }

        return $token;
    }
}
