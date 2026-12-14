<?php

namespace App\Console\Commands;

use App\Services\GoogleMarketingSync;
use Illuminate\Console\Command;

class SyncGoogleMarketing extends Command
{
    protected $signature = 'google-marketing:sync {source=all : gsc, ads, or all}';

    protected $description = 'Refresh the rolling Google Search Console and Google Ads reports';

    public function handle(GoogleMarketingSync $sync): int
    {
        $source = $this->argument('source');
        if (! in_array($source, ['all', 'gsc', 'ads'], true)) {
            $this->error('Choose gsc, ads, or all.');

            return self::INVALID;
        }

        $failed = false;
        foreach ($source === 'all' ? ['gsc', 'ads'] : [$source] as $provider) {
            $result = $sync->sync($provider);
            $status = $result['status'];
            $this->line("{$provider}: {$status}");
            if (isset($result['message'])) {
                $this->error($result['message']);
            }
            $failed = $failed || $status === 'failed' || ($source !== 'all' && $status === 'not_configured');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
