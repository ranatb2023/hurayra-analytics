<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_marketing_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('source', 12);
            $table->string('account_key', 64);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->boolean('failed')->default(false);
            $table->json('details')->nullable();
            $table->unique(['source', 'account_key']);
        });

        Schema::create('gsc_daily_metrics', function (Blueprint $table) {
            $table->string('account_key', 64);
            $table->date('date');
            $table->unsignedBigInteger('clicks');
            $table->unsignedBigInteger('impressions');
            $table->decimal('ctr', 14, 10);
            $table->decimal('position', 14, 6);
            $table->primary(['account_key', 'date']);
        });

        Schema::create('google_ads_daily_campaigns', function (Blueprint $table) {
            $table->string('account_key', 64);
            $table->date('date');
            $table->string('campaign_id', 20);
            $table->string('campaign_name', 255);
            $table->string('campaign_status', 24);
            $table->unsignedBigInteger('cost_micros');
            $table->unsignedBigInteger('impressions');
            $table->unsignedBigInteger('clicks');
            $table->decimal('conversions', 20, 6);
            $table->decimal('conversions_value', 24, 6);
            $table->primary(['account_key', 'date', 'campaign_id'], 'ads_daily_campaign_pk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_ads_daily_campaigns');
        Schema::dropIfExists('gsc_daily_metrics');
        Schema::dropIfExists('google_marketing_snapshots');
    }
};
