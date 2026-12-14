<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Google Ads campaign figures read from BigQuery, where a BigQuery Data
 * Transfer copies the account every day (tables ads_*_<customer id>). This
 * needs no Google Ads API access: only a service account that can read the
 * dataset and run query jobs (BigQuery Data Viewer + BigQuery Job User).
 *
 * The snapshot has the same shape as GoogleAdsReportingService::snapshot(),
 * so the sync, the stored rows and the dashboard do not care which one ran.
 */
class GoogleAdsBigQueryService
{
    private const API = 'https://bigquery.googleapis.com/bigquery/v2';

    /** Same window as the Ads API path: the 30 days before today, account time. */
    public const DAYS = 30;

    public function __construct(private readonly Filesystem $files) {}

    /** True when the .env settings name a project, a dataset and a key file. */
    public static function configured(): bool
    {
        $bq = (array) config('google-marketing.ads.bigquery', []);

        return filled($bq['credentials_path'] ?? null)
            && self::validName((string) ($bq['project'] ?? ''), '/^[a-z][a-z0-9.:-]{4,62}$/D')
            && self::validName((string) ($bq['dataset'] ?? ''), '/^\w{1,1024}$/D');
    }

    /** "project.dataset", for the Settings page. */
    public static function label(): string
    {
        return config('google-marketing.ads.bigquery.project').'.'.config('google-marketing.ads.bigquery.dataset');
    }

    public function snapshot(string $customerId): array
    {
        if (! preg_match('/^\d{10}$/D', $customerId) || ! self::configured()) {
            throw new BigQueryAdsError('The BigQuery settings for Google Ads are incomplete.');
        }
        $bq = (array) config('google-marketing.ads.bigquery');
        $http = Http::withToken($this->accessToken($this->credentials((string) $bq['credentials_path'])))
            ->acceptJson()->connectTimeout(10)->timeout(90);
        // Table names cannot be query parameters; every part was validated above.
        $table = fn (string $name) => "`{$bq['project']}.{$bq['dataset']}.ads_{$name}_{$customerId}`";

        $account = $this->query($http, $bq, "SELECT customer_currency_code AS currency, customer_time_zone AS timezone
            FROM {$table('Customer')} WHERE _DATA_DATE = _LATEST_DATE LIMIT 1")[0] ?? [];
        if (empty($account['currency']) || empty($account['timezone'])) {
            throw new BigQueryAdsError('BigQuery has no Google Ads account details for this customer yet.');
        }

        $today = CarbonImmutable::today($account['timezone']);
        $start = $today->subDays(self::DAYS)->toDateString();
        $end = $today->subDay()->toDateString();

        $rows = $this->query($http, $bq, "WITH campaigns AS (
                SELECT campaign_id, ANY_VALUE(campaign_name) AS campaign_name, ANY_VALUE(campaign_status) AS campaign_status
                FROM {$table('Campaign')} WHERE _DATA_DATE = _LATEST_DATE GROUP BY campaign_id
            )
            SELECT CAST(s.segments_date AS STRING) AS date, CAST(s.campaign_id AS STRING) AS campaign_id,
                IFNULL(c.campaign_name, '') AS campaign_name, IFNULL(c.campaign_status, 'UNKNOWN') AS campaign_status,
                SUM(s.metrics_cost_micros) AS cost_micros, SUM(s.metrics_impressions) AS impressions,
                SUM(s.metrics_clicks) AS clicks, SUM(s.metrics_conversions) AS conversions,
                SUM(s.metrics_conversions_value) AS conversions_value
            FROM {$table('CampaignBasicStats')} AS s LEFT JOIN campaigns AS c USING (campaign_id)
            WHERE s.segments_date BETWEEN @start AND @end
            GROUP BY date, campaign_id, campaign_name, campaign_status
            ORDER BY date, campaign_id", ['start' => $start, 'end' => $end]);

        return [
            'start' => $start,
            'end' => $end,
            'currency' => $account['currency'],
            'timezone' => $account['timezone'],
            'via' => 'bigquery',
            'daily' => array_map(fn (array $row) => [
                'date' => $row['date'],
                'campaign_id' => (string) $row['campaign_id'],
                'campaign_name' => mb_substr((string) $row['campaign_name'], 0, 255),
                'campaign_status' => mb_substr((string) $row['campaign_status'], 0, 24),
                'cost_micros' => (int) $row['cost_micros'],
                'impressions' => (int) $row['impressions'],
                'clicks' => (int) $row['clicks'],
                'conversions' => (float) $row['conversions'],
                'conversions_value' => (float) $row['conversions_value'],
            ], $rows),
        ];
    }

    /**
     * Runs one read-only query and returns its rows as column => value arrays,
     * waiting for a slow job and following result pages.
     *
     * @param  array<string, string>  $dates  Named DATE parameters.
     * @return list<array<string, mixed>>
     */
    private function query(PendingRequest $http, array $bq, string $sql, array $dates = []): array
    {
        $project = $bq['project'];
        $location = (string) ($bq['location'] ?? '') ?: null;
        $response = $http->post(self::API."/projects/{$project}/queries", array_filter([
            'query' => $sql,
            'useLegacySql' => false,
            'location' => $location,
            'timeoutMs' => 30000,
            'parameterMode' => $dates ? 'NAMED' : null,
            'queryParameters' => $dates ? array_map(fn ($name, $value) => [
                'name' => $name, 'parameterType' => ['type' => 'DATE'], 'parameterValue' => ['value' => $value],
            ], array_keys($dates), $dates) : null,
        ], fn ($value) => $value !== null));

        $rows = [];
        for ($page = 0; $page < 50; $page++) {
            $body = $this->checked($response);
            if (($body['jobComplete'] ?? false) === true) {
                $fields = array_column($body['schema']['fields'] ?? [], 'name');
                foreach ($body['rows'] ?? [] as $row) {
                    $rows[] = array_combine($fields, array_column($row['f'] ?? [], 'v'));
                }
                if (empty($body['pageToken'])) {
                    return $rows;
                }
            }
            $jobId = (string) ($body['jobReference']['jobId'] ?? '');
            if ($jobId === '') {
                throw new BigQueryAdsError('BigQuery returned no job to wait for.');
            }
            $response = $http->get(self::API."/projects/{$project}/queries/{$jobId}", array_filter([
                'location' => $location,
                'timeoutMs' => 30000,
                'pageToken' => ($body['jobComplete'] ?? false) ? $body['pageToken'] : null,
            ]));
        }

        throw new BigQueryAdsError('BigQuery did not finish the Google Ads query in time.');
    }

    private function checked(\Illuminate\Http\Client\Response $response): array
    {
        $body = $response->json();
        if (! $response->successful() || ! is_array($body)) {
            $reason = (string) ($body['error']['errors'][0]['reason'] ?? '');
            $hint = match (true) {
                $response->status() === 404 || $reason === 'notFound' => 'BigQuery could not find the Google Ads tables. Check GOOGLE_ADS_BIGQUERY_PROJECT, GOOGLE_ADS_BIGQUERY_DATASET and GOOGLE_ADS_CUSTOMER_ID.',
                $response->status() === 403 || $reason === 'accessDenied' => 'The service account cannot read the Google Ads tables. Give it BigQuery Data Viewer on the dataset and BigQuery Job User on the project.',
                default => 'The BigQuery query for Google Ads failed (HTTP '.$response->status().').',
            };

            throw new BigQueryAdsError($hint, $response->status());
        }

        return $body;
    }

    private function credentials(string $path): array
    {
        if (! preg_match('~^(?:[a-z]:)?[/\\\\]~i', $path)) {
            $path = base_path($path);
        }
        if (! $this->files->exists($path)) {
            throw new BigQueryAdsError('The BigQuery service account key file is missing.');
        }
        $json = json_decode($this->files->get($path), true);
        if (! is_array($json) || ($json['type'] ?? null) !== 'service_account') {
            throw new BigQueryAdsError('The BigQuery key file is not a Google service account key.');
        }

        return $json;
    }

    protected function accessToken(array $json): string
    {
        // The roles on the service account keep it read-only; jobs.query needs this scope.
        $credentials = new ServiceAccountCredentials(['https://www.googleapis.com/auth/bigquery'], $json);
        $token = $credentials->fetchAuthToken()['access_token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new BigQueryAdsError('Could not authenticate with BigQuery.');
        }

        return $token;
    }

    private static function validName(string $value, string $pattern): bool
    {
        return preg_match($pattern, $value) === 1;
    }
}
