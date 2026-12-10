<?php

use App\Services\WooSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Backfill records.trial_pack on rows synced before the column existed: the
 * next scheduled `woo:sync` reads everything instead of only what changed,
 * then clears the request ({@see WooSyncService::sync()}).
 *
 * A full read takes ~18 minutes; the dashboard stays usable meanwhile and the
 * scheduler's withoutOverlapping keeps the 15-minute runs from stacking up.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('sync_state')->upsert(
            [['key' => WooSyncService::FULL_SYNC_REQUESTED, 'value' => 'trial_pack backfill', 'created_at' => $now, 'updated_at' => $now]],
            ['key'],
            ['value', 'updated_at'],
        );
    }

    public function down(): void
    {
        DB::table('sync_state')->where('key', WooSyncService::FULL_SYNC_REQUESTED)->delete();
    }
};
