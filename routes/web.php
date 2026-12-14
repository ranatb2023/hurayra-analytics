<?php

use App\Http\Controllers\ChannelRuleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataHealthController;
use App\Http\Controllers\GoogleIntegrationController;
use App\Http\Controllers\GoogleMarketingController;
use App\Http\Controllers\KlaviyoController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

// Everything else needs a dashboard login (php artisan dashboard:user).
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // The signed-in user's own name, password and picture.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::post('/profile/avatar', [ProfileController::class, 'storeAvatar'])->middleware('throttle:10,1')->name('profile.avatar.store');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // AJAX endpoints powering the live filter bar.
    Route::get('/api/metrics/summary', [MetricsController::class, 'summary'])->name('metrics.summary');
    Route::get('/api/metrics/trend', [MetricsController::class, 'trend'])->name('metrics.trend');
    Route::get('/api/metrics/sparklines', [MetricsController::class, 'sparklines'])->name('metrics.sparklines');
    Route::get('/api/metrics/top-customers', [MetricsController::class, 'topCustomers'])->name('metrics.top_customers');
    Route::get('/api/metrics/cohorts', [MetricsController::class, 'cohorts'])->name('metrics.cohorts');
    Route::get('/api/metrics/audience', [MetricsController::class, 'audience'])->name('metrics.audience');
    Route::get('/api/metrics/audience/export', [MetricsController::class, 'audienceExport'])->name('metrics.audience.export');
    Route::get('/api/metrics/segments', [MetricsController::class, 'segments'])->name('metrics.segments');
    Route::get('/api/metrics/renewals', [MetricsController::class, 'upcomingRenewals'])->name('metrics.renewals');
    Route::get('/api/metrics/renewals/export', [MetricsController::class, 'upcomingRenewalsExport'])->name('metrics.renewals.export');
    Route::get('/api/metrics/cohort-value', [MetricsController::class, 'cohortValue'])->name('metrics.cohort_value');
    Route::get('/api/metrics/history', [MetricsController::class, 'history'])->name('metrics.history');
    Route::get('/api/metrics/churn', [MetricsController::class, 'churn'])->name('metrics.churn');
    Route::get('/api/metrics/cancellation-surveys', [MetricsController::class, 'cancellationSurveys'])->name('metrics.cancellation_surveys');
    Route::get('/api/metrics/cancellation-surveys/export', [MetricsController::class, 'cancellationSurveysExport'])->name('metrics.cancellation_surveys.export');
    Route::get('/api/metrics/on-hold', [MetricsController::class, 'onHoldSubscriptions'])->name('metrics.on_hold');
    Route::get('/api/metrics/on-hold/export', [MetricsController::class, 'onHoldSubscriptionsExport'])->name('metrics.on_hold.export');
    Route::get('/api/metrics/churned-subscriptions', [MetricsController::class, 'churnedSubscriptions'])->name('metrics.churned_subscriptions');
    Route::get('/api/metrics/churned-subscriptions/export', [MetricsController::class, 'churnedSubscriptionsExport'])->name('metrics.churned_subscriptions.export');
    Route::get('/api/metrics/one-time-to-subscription', [MetricsController::class, 'oneTimeToSubscription'])->name('metrics.one_time_to_subscription');
    Route::get('/api/metrics/one-time-to-subscription/export', [MetricsController::class, 'oneTimeToSubscriptionExport'])->name('metrics.one_time_to_subscription.export');
    Route::get('/api/metrics/trial-packs', [MetricsController::class, 'trialPacks'])->name('metrics.trial_packs');
    Route::get('/api/metrics/export', [MetricsController::class, 'export'])->name('metrics.export');
    Route::get('/report/client', [MetricsController::class, 'clientReport'])->name('report.client');

    // Klaviyo email-performance tiles (reads stored snapshots; sync runs on a schedule).
    Route::get('/api/klaviyo/tiles', [KlaviyoController::class, 'tiles'])->name('klaviyo.tiles');
    Route::post('/api/klaviyo/refresh', [KlaviyoController::class, 'refresh'])->name('klaviyo.refresh');

    Route::get('/api/marketing/google', [GoogleMarketingController::class, 'index'])->name('marketing.google');

    // Integrations: link Search Console and Google Ads with a Google sign-in.
    Route::get('/settings/integrations', [GoogleIntegrationController::class, 'index'])->name('integrations.index');
    Route::get('/settings/integrations/google/callback', [GoogleIntegrationController::class, 'callback'])->name('integrations.callback');
    Route::whereIn('source', array_keys(GoogleIntegrationController::SOURCES))->group(function () {
        Route::post('/settings/integrations/{source}/connect', [GoogleIntegrationController::class, 'connect'])->name('integrations.connect');
        Route::put('/settings/integrations/{source}', [GoogleIntegrationController::class, 'select'])->name('integrations.select');
        Route::post('/settings/integrations/{source}/sync', [GoogleIntegrationController::class, 'sync'])->middleware('throttle:6,1')->name('integrations.sync');
        Route::delete('/settings/integrations/{source}', [GoogleIntegrationController::class, 'disconnect'])->name('integrations.disconnect');
    });

    // Channel rules: raw utm_source / utm_medium -> marketing channel.
    Route::get('/settings/channels', [ChannelRuleController::class, 'index'])->name('channels.index');
    Route::post('/settings/channels', [ChannelRuleController::class, 'store'])->name('channels.store');
    Route::put('/settings/channels/{rule}', [ChannelRuleController::class, 'update'])->name('channels.update');
    Route::delete('/settings/channels/{rule}', [ChannelRuleController::class, 'destroy'])->name('channels.destroy');

    // Data Health: rows the metrics exclude or that could mislead them.
    Route::get('/data-health', [DataHealthController::class, 'index'])->name('data-health.index');
    Route::get('/data-health/{section}/export', [DataHealthController::class, 'export'])->name('data-health.export');

    // Upload + import history.
    Route::get('/uploads', [UploadController::class, 'index'])->name('uploads.index');
    Route::post('/uploads', [UploadController::class, 'store'])->name('uploads.store');
    Route::delete('/uploads/{import}', [UploadController::class, 'destroy'])->name('uploads.destroy');
});
