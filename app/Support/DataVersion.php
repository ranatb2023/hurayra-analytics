<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * A fingerprint of everything the metrics read. It changes when an import
 * finishes, the WooCommerce sync runs, a record, status change or survey
 * is written, or a channel rule is edited — so a cached response keyed on
 * it can never outlive the data it was computed from.
 *
 * Figures relative to "now" (renewals due today, live status snapshots)
 * also move with the clock, so the fingerprint includes a 5-minute bucket.
 */
final class DataVersion
{
    public const BUCKET_SECONDS = 300;

    public static function current(): string
    {
        $parts = [intdiv(time(), self::BUCKET_SECONDS)];

        foreach (['records', 'imports', 'subscription_status_changes', 'cancellation_surveys', 'channel_rules', 'sync_state'] as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $row = DB::table($table)->selectRaw('COUNT(*) as n, MAX(updated_at) as at')->first();
                $parts[] = $table.':'.$row->n.':'.$row->at;
            } catch (Throwable) {
                // Unknown state: never reuse a cached answer.
                return bin2hex(random_bytes(8));
            }
        }

        return sha1(implode('|', $parts));
    }
}
