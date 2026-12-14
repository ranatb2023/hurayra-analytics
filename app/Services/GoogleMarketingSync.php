<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\GoogleMarketingSnapshot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleMarketingSync
{
    public function __construct(
        private readonly GoogleSearchConsoleService $gsc,
        private readonly GoogleAdsReportingService $ads,
        private readonly GoogleAdsBigQueryService $adsBigQuery,
    ) {}

    public static function account(string $source): ?string
    {
        return self::credentials($source)['account'] ?? null;
    }

    /**
     * How a source authenticates. An account connected in Settings wins; the
     * .env settings are the fallback. For Google Ads, BigQuery (via) comes
     * before the .env Google Ads API settings.
     *
     * @return array{account: string, refresh_token: ?string, login_customer_id?: ?string, client?: ?array, via?: string, connection: ?GoogleConnection}|null
     */
    public static function credentials(string $source): ?array
    {
        $connection = GoogleConnection::query()->where('source', $source)->whereNotNull('account_id')->first();
        if ($connection) {
            return [
                'account' => $connection->account_id,
                'refresh_token' => $connection->refresh_token,
                'login_customer_id' => $connection->login_customer_id,
                'client' => null,
                'connection' => $connection,
            ];
        }

        if ($source === 'gsc') {
            $site = trim((string) config('google-marketing.gsc.site_url'));

            return $site !== '' && filled(config('google-marketing.gsc.service_account_path'))
                ? ['account' => $site, 'refresh_token' => null, 'connection' => null]
                : null;
        }

        $ads = config('google-marketing.ads');
        $customer = (string) $ads['customer_id'];
        if (preg_match('/^\d{10}$/D', $customer) && GoogleAdsBigQueryService::configured()) {
            return ['account' => $customer, 'refresh_token' => null, 'via' => 'bigquery', 'connection' => null];
        }
        if (! preg_match('/^\d{10}$/D', $customer)
            || (filled($ads['login_customer_id']) && ! preg_match('/^\d{10}$/D', (string) $ads['login_customer_id']))
            || blank($ads['client_id']) || blank($ads['client_secret']) || blank($ads['refresh_token'])) {
            return null;
        }

        return [
            'account' => $customer,
            'refresh_token' => (string) $ads['refresh_token'],
            'login_customer_id' => filled($ads['login_customer_id']) ? (string) $ads['login_customer_id'] : null,
            'client' => ['client_id' => (string) $ads['client_id'], 'client_secret' => (string) $ads['client_secret']],
            'connection' => null,
        ];
    }

    /** @return array{status: string, message?: string} */
    public function sync(string $source): array
    {
        $auth = self::credentials($source);
        if ($auth === null) {
            return ['status' => 'not_configured'];
        }
        $account = $auth['account'];
        $key = hash('sha256', $account);
        $lock = Cache::lock("google-marketing:{$source}:{$key}", 900);
        if (! $lock->get()) {
            return ['status' => 'already_running'];
        }

        try {
            $snapshot = match (true) {
                $source === 'gsc' => $this->gsc->snapshot($account, $auth['refresh_token']),
                ($auth['via'] ?? null) === 'bigquery' => $this->adsBigQuery->snapshot($account),
                default => $this->ads->snapshot($account, $auth),
            };
            $table = $source === 'gsc' ? 'gsc_daily_metrics' : 'google_ads_daily_campaigns';
            DB::transaction(function () use ($source, $key, $table, $snapshot) {
                DB::table($table)->where('account_key', $key)->delete();
                foreach (array_chunk($snapshot['daily'], 90) as $rows) {
                    DB::table($table)->insert(array_map(fn (array $row) => ['account_key' => $key] + $row, $rows));
                }
                GoogleMarketingSnapshot::updateOrCreate(['source' => $source, 'account_key' => $key], [
                    'start_date' => $snapshot['start'],
                    'end_date' => $snapshot['end'],
                    'synced_at' => now(),
                    'failed' => false,
                    'details' => array_diff_key($snapshot, array_flip(['start', 'end', 'daily'])),
                ]);
            });
            $auth['connection']?->update(['reauth_required' => false, 'last_error' => null]);

            return ['status' => 'ok'];
        } catch (Throwable $error) {
            $failed = GoogleMarketingSnapshot::firstOrNew(['source' => $source, 'account_key' => $key]);
            $failed->failed = true;
            // OAuth, filesystem and provider exceptions can carry credentials or account data.
            Log::warning('Google marketing sync failed.', [
                'provider' => $source,
                'exception_type' => $error::class,
                'code' => $error->getCode(),
                'reason' => $error instanceof SearchConsoleAccessDenied ? $error->reason : null,
            ]);
            // Only messages this app wrote are safe to show.
            $message = $error instanceof SearchConsoleAccessDenied || $error instanceof GoogleReauthRequired || $error instanceof BigQueryAdsError
                ? $error->getMessage()
                : null;
            // With no connected account there is nowhere else to keep the reason;
            // a later successful sync replaces the details and so clears it.
            if ($auth['connection'] === null) {
                $failed->details = array_merge($failed->details ?? [], ['error' => $message]);
            }
            $failed->save();
            $auth['connection']?->update([
                'reauth_required' => $error instanceof GoogleReauthRequired,
                'last_error' => $message ?? 'The last sync failed. Try again, or reconnect the account if it keeps failing.',
            ]);

            return $message !== null ? ['status' => 'failed', 'message' => $message] : ['status' => 'failed'];
        } finally {
            $lock->release();
        }
    }
}
