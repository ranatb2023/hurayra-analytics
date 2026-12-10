<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WooCommerce writes a `trial_pack` meta field on an order once a trial pack
 * order completes. Stored as a flag so the dashboard's Orders filter can split
 * trial packs from normal orders ({@see \App\Support\OrderType}).
 *
 * Rows synced before this column existed read false until a full re-sync
 * (`php artisan woo:sync --full`) fills them in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->boolean('trial_pack')->default(false)->after('primary_product');
            $table->index('trial_pack');
        });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->dropIndex(['trial_pack']);
            $table->dropColumn('trial_pack');
        });
    }
};
