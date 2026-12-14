<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use App\Services\TrialPackService;
use App\Support\Clock;
use App\Support\Csv;
use App\Support\DataVersion;
use App\Support\Period;
use App\Support\PeriodResolver;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MetricsController extends Controller
{
    /** @var array<string, MetricsService> one per order type, see {@see metrics()} */
    private array $scoped = [];

    public function __construct(
        private readonly MetricsService $allOrders,
        private readonly PeriodResolver $resolver,
    ) {}

    /**
     * The metrics for this request's Orders filter: `order_type` = trial |
     * normal narrows every endpoint to that kind of order; absent means all.
     *
     * Read per call, not in the constructor: the router keeps one controller
     * instance per route, so a constructor-time read pins the first request's
     * filter onto every later one.
     */
    private function metrics(): MetricsService
    {
        $type = request()->query('order_type');
        $type = is_string($type) ? $type : '';

        return $this->scoped[$type] ??= $this->allOrders->forOrderType($type === '' ? null : $type);
    }

    /**
     * The heaviest endpoints run about 70 queries each. Their answer only
     * changes when the data does, so it is cached against DataVersion, with
     * the full query string in the key (period, compare, strict, order type).
     */
    private function cached(string $name, Request $request, Closure $compute): JsonResponse
    {
        $query = $request->query();
        ksort($query);
        $key = 'metrics:'.$name.':'.sha1(json_encode([$query, DataVersion::current()]));

        return response()->json(Cache::remember($key, DataVersion::BUCKET_SECONDS * 2, $compute));
    }

    /** AJAX endpoint: all metric cards + comparison for the active filter. */
    public function summary(Request $request): JsonResponse
    {
        $validated = $this->validateFilter($request);

        $period = $this->resolver->resolve($validated);

        return $this->cached('summary', $request, fn () => $this->metrics()->summary(
            $period,
            strictNotCompleted: $request->boolean('strict'),
            compare: $request->boolean('compare'),
        ));
    }

    /** AJAX endpoint: trend series for one metric, bucketed by granularity. */
    public function trend(Request $request): JsonResponse
    {
        $request->validate([
            'metric' => ['required', 'string'],
            'granularity' => ['required', 'in:week,month,year,custom'],
            'breakdown' => ['nullable', 'in:'.implode(',', MetricsService::SEGMENT_DIMENSIONS)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        // The trend spans all data unless a custom window is supplied.
        $window = null;
        if ($request->filled('from') && $request->filled('to')) {
            $window = $this->resolver->resolve([
                'granularity' => 'custom',
                'from' => $request->input('from'),
                'to' => $request->input('to'),
            ]);
        }

        return response()->json($this->metrics()->trend(
            $request->string('metric')->toString(),
            $request->string('granularity')->toString(),
            $window,
            $request->filled('breakdown') ? $request->string('breakdown')->toString() : null,
        ));
    }

    /** Print-optimised client report (a curated subset, for the active filter). */
    public function clientReport(Request $request): View
    {
        $validated = $this->validateFilter($request);
        $period = $this->resolver->resolve($validated);
        $data = $this->metrics()->summary($period, strictNotCompleted: $request->boolean('strict'));

        return view('reports.client', [
            'period' => $period,
            'm' => $data['metrics'],
            // The period's cards answer "how was this month". A client also
            // wants the shape of the year they are paying for.
            'history' => $this->metrics()->history(12)['rows'],
            'generatedAt' => now(),
            'orderType' => $this->metrics()->orderType(),
        ]);
    }

    /** AJAX endpoint: trial packs sold in the period, and what became of them. */
    public function trialPacks(Request $request, TrialPackService $trials): JsonResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));

        return $this->cached('trial-packs', $request, fn () => $trials->forPeriod($period->start, $period->end) + ['period' => $period->toArray()]);
    }

    /** AJAX endpoint: lifetime top customers by completed spend. */
    public function topCustomers(Request $request): JsonResponse
    {
        $limit = (int) $request->integer('limit', 10);
        $period = $this->optionalPeriod($request);

        return response()->json([
            'customers' => $this->metrics()->topCustomers(
                min(50, max(1, $limit)),
                $period ? Clock::gmt($period->start) : null,
                $period ? Clock::gmt($period->end) : null,
            ),
            'period' => $period?->toArray(),
        ]);
    }

    /** AJAX endpoint: customers who bought one-off first, then subscribed. */
    public function oneTimeToSubscription(Request $request): JsonResponse
    {
        $period = $this->optionalPeriod($request);

        return response()->json($this->metrics()->oneTimeToSubscription(
            conversionsOnly: $request->boolean('conversions_only', true),
            includeSameDay: $request->boolean('include_same_day'),
            limit: min(5000, max(1, (int) $request->integer('limit', 500))),
            start: $period ? Clock::gmt($period->start) : null,
            end: $period ? Clock::gmt($period->end) : null,
        ) + ['period' => $period?->toArray()]);
    }

    /** Download the full one-time → subscription list (no row cap). */
    public function oneTimeToSubscriptionExport(Request $request): StreamedResponse
    {
        $period = $this->optionalPeriod($request);
        $data = $this->metrics()->oneTimeToSubscription(
            conversionsOnly: $request->boolean('conversions_only', true),
            includeSameDay: $request->boolean('include_same_day'),
            start: $period ? Clock::gmt($period->start) : null,
            end: $period ? Clock::gmt($period->end) : null,
        );

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            Csv::put($out, [
                'Customer', 'Customer ID', 'First one-time order', 'Source', 'Medium', 'Campaign',
                'Attribution type', 'Last one-time order',
                'One-time orders', 'One-time spend (completed)', 'Subscribed on', 'Days to convert',
                'Subscription ID', 'Subscription status', 'Subscriptions', 'Subscription orders',
                'Subscription spend (completed)', 'Subscription after one-time',
            ]);

            foreach ($data['customers'] as $c) {
                Csv::put($out, [
                    $c['email'] ?? ('Customer #'.$c['customer_id']),
                    $c['customer_id'],
                    $c['first_one_time_at'],
                    $c['one_time_source'] ?? '',
                    $c['one_time_medium'] ?? '',
                    $c['one_time_campaign'] ?? '',
                    $c['one_time_attribution'] ?? '',
                    $c['last_one_time_at'],
                    $c['one_time_orders'],
                    $c['one_time_spend'],
                    $c['subscribed_at'],
                    $c['days_to_convert'] ?? '',
                    $c['subscription_id'],
                    $c['subscription_status'],
                    $c['subscriptions'],
                    $c['subscription_orders'],
                    $c['subscription_spend'],
                    $c['is_conversion'] ? 'yes' : 'no',
                ]);
            }
        }, 'hurayra-one-time-to-subscription.csv', ['Content-Type' => 'text/csv']);
    }

    /** AJAX endpoint: cohort retention matrix (sign-up month × renewal months). */
    public function cohorts(Request $request): JsonResponse
    {
        $offset = min(12, max(1, (int) $request->integer('offset', 6)));

        return response()->json($this->metrics()->cohortRetention($offset, 12, $this->untilMonth($request)));
    }

    /** AJAX endpoint: lifetime value by sign-up month. */
    public function cohortValue(Request $request): JsonResponse
    {
        $cohorts = min(24, max(1, (int) $request->integer('cohorts', 12)));

        return response()->json($this->metrics()->cohortValue($cohorts, $this->untilMonth($request)));
    }

    /** AJAX endpoint: acquisition-segment performance (channel, device, cycle). */
    public function segments(Request $request): JsonResponse
    {
        // scope=all: the whole book (reconciles with the Overview's active
        // count). Otherwise, with a period: subscribers who signed up in it.
        $period = $request->string('scope')->toString() === 'all' ? null : $this->optionalPeriod($request);

        return response()->json($this->metrics()->segmentPerformance(
            $request->string('dimension', 'channel')->toString(),
            min(100, max(1, (int) $request->integer('min', 5))),
            $period ? Clock::gmt($period->start) : null,
            $period ? Clock::gmt($period->end) : null,
        ) + ['dimensions' => MetricsService::SEGMENT_VIEWS, 'period' => $period?->toArray()]);
    }

    /** AJAX endpoint: the live renewal pipeline for the next N days. */
    public function upcomingRenewals(Request $request): JsonResponse
    {
        return response()->json($this->metrics()->upcomingRenewals(
            min(90, max(1, (int) $request->integer('days', 14))),
            limit: 200,
        ));
    }

    /** Download the renewal pipeline (or its failed-first-renewal list) as a campaign audience. */
    public function upcomingRenewalsExport(Request $request): StreamedResponse
    {
        $days = min(90, max(1, (int) $request->integer('days', 14)));
        $data = $this->metrics()->upcomingRenewals($days, limit: null);

        if ($request->string('list')->toString() === 'failed_first_renewal') {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                Csv::put($out, ['Subscription ID', 'Customer', 'First paid', 'On hold since', 'Was due', 'Amount', 'Source']);

                foreach ($data['failed_first_renewal']['rows'] as $r) {
                    Csv::put($out, [
                        $r['id'], $r['customer'] ?? '', $r['first_paid_at'], $r['held_at'] ?? '',
                        $r['was_due_at'] ?? '', $r['amount'], $r['source'] ?? '',
                    ]);
                }
            }, 'hurayra-failed-first-renewal.csv', ['Content-Type' => 'text/csv']);
        }

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            Csv::put($out, [
                'Subscription ID', 'Customer', 'Status', 'Renews on', 'Days away',
                'Payments so far', 'Amount', 'Source', 'Cycle (days)', 'At first renewal',
            ]);

            foreach ($data['rows'] as $r) {
                Csv::put($out, [
                    $r['id'], $r['customer'] ?? '', $r['status'], $r['due_at'], $r['days_away'],
                    $r['payments_so_far'], $r['amount'], $r['source'] ?? '', $r['cycle_days'],
                    $r['first_renewal'] ? 'yes' : 'no',
                ]);
            }
        }, 'hurayra-renewals-next-'.$days.'-days.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Metric keys as a person reads them, for the CSV. Keys left out are
     * internal (timestamps, flags) and not exported; a new key that is not
     * listed here falls back to a readable version of its name.
     */
    private const EXPORT_LABELS = [
        'new_subscribers' => 'New subscribers',
        'subscribers_active' => 'Active subscribers',
        'pending_cancellation' => 'Pending cancellation',
        'on_hold' => 'On hold',
        'on_hold_manual' => 'On hold · paused manually',
        'on_hold_payment_due' => 'On hold · payment pending',
        'awaiting_payment' => 'Awaiting first payment',
        'cancelled_without_purchase' => 'Cancelled · no purchase',
        'cancelled_with_purchase' => 'Cancelled · purchased',
        'one_time_purchase' => 'One-time purchases',
        'subscription_purchases' => 'Subscription purchases',
        'renewal_purchases' => 'Renewal purchases',
        'completed' => 'Completed orders',
        'new_not_completed' => 'Not paid orders',
        'total_revenue' => 'Revenue (paid, gross £)',
        'net_revenue' => 'Net revenue (£)',
        'tax_collected' => 'Tax collected (£)',
        'shipping_collected' => 'Shipping collected (£)',
        'refunded' => 'Refunded (£)',
        'net_revenue_after_refunds' => 'Net revenue after refunds (£)',
        'average_order_value' => 'Average order value (£)',
        'subscription_revenue' => 'Subscription revenue (£)',
        'one_time_revenue' => 'One-time revenue (£)',
        'monthly_churn_rate_net' => 'Churn · Real %',
        'monthly_churn_rate' => 'Churn · Gross %',
        'monthly_churn_rate_adjusted' => 'Churn · Adjusted %',
        'churned_net_of_failed' => 'Subscribers lost (real)',
        'churned_in_period' => 'Subscribers lost (all)',
        'failed_signups' => 'Failed sign-ups (never paid)',
        'plan_switches_in_period' => 'Plan switches (restarted within 14 days, not churn)',
        'churn_base' => 'Churn base (active at start + new)',
        'active_at_period_start' => 'Active at period start',
        'on_hold_dormant' => 'Dormant on hold',
        'churned_adjusted' => 'Lost incl. dormant on hold',
        'mrr' => 'MRR (£)',
        'arr' => 'ARR (£)',
        'arpu' => 'ARPU (£ per paying subscriber per month)',
        'paying_subscribers' => 'Paying subscribers',
        'net_revenue_retention' => 'Net revenue retention %',
        'gross_revenue_retention' => 'Gross revenue retention %',
        'renewal_success_rate' => 'Renewal success %',
        'failed_renewals' => 'Failed renewals',
        'renewals_awaiting_payment' => 'Renewals awaiting payment',
        'revenue_at_risk' => 'Revenue at risk (£)',
        'unique_customers' => 'Paying customers',
        'new_customers' => 'New customers',
        'returning_customers' => 'Returning customers',
        'repeat_rate' => 'Repeat rate % (2+ paid orders in period)',
        'revenue_per_customer' => 'Revenue per customer (£)',
        'customer_churn_rate' => 'Churn · Customers %',
    ];

    /** Keys that are bookkeeping, not figures anyone reports. */
    private const EXPORT_SKIP = ['snapshot_at', 'snapshot_capped', 'net_revenue_known', 'new_not_completed_standard',
        'new_not_completed_strict', 'pending_cancellation_status', 'cancelled_snapshot', 'active_cancelled_ratio',
        'churn_rate', 'end_date_coverage', 'recurring_revenue_start', 'recurring_revenue_retained', 'gross_margin_pct'];

    /** Audiences a salesperson can act on: cross-sell, win-back, prospects. */
    public const AUDIENCES = [
        'cross_sell' => 'Single-flavour subscribers · Combo upgrade',
        'win_back' => 'Fully churned, 3+ payments · proven buyers',
        'never_subscribed' => 'One-time buyers who never subscribed',
        'partial_churn' => 'Cancelled one plan, still subscribed · keep them happy',
    ];

    /** AJAX endpoint: one campaign audience. */
    public function audience(Request $request): JsonResponse
    {
        $key = $request->string('audience', 'cross_sell')->toString();
        $key = array_key_exists($key, self::AUDIENCES) ? $key : 'cross_sell';

        return response()->json(
            $this->metrics()->audience($key, limit: 50)
            + ['label' => self::AUDIENCES[$key], 'audiences' => self::AUDIENCES]
        );
    }

    /** Download an audience as a campaign list. */
    public function audienceExport(Request $request): StreamedResponse
    {
        $key = $request->string('audience', 'cross_sell')->toString();
        $key = array_key_exists($key, self::AUDIENCES) ? $key : 'cross_sell';
        $data = $this->metrics()->audience($key, limit: null);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['Customer', 'Subscriptions', 'Subscription IDs', 'Detail', 'Cycle', 'Date', 'Payments', 'Lifetime spend']);

            foreach ($data['rows'] as $r) {
                Csv::put($out, [
                    $r['customer'], $r['subscriptions'], implode(' ', $r['subscription_ids']), $r['detail'] ?? '',
                    $r['cycle'] ?? '', $r['next_at'] ?? '', $r['payments'], $r['value'],
                ]);
            }
        }, 'hurayra-audience-'.$key.'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * AJAX endpoint: the monthly series behind the growth and retention charts.
     *
     * A superset of {@see churn()} -- same rows, plus net churn and NRR per
     * month -- so the charts and the history table under them are drawn from
     * one fetch and cannot disagree.
     */
    public function history(Request $request): JsonResponse
    {
        $months = min(60, max(1, (int) $request->integer('months', 12)));

        $last = $this->lastInstant($request);

        return $this->cached('history', $request, fn () => $this->metrics()->history($months, $last));
    }

    /** AJAX endpoint: month-by-month subscriber history and churn rate. */
    public function churn(Request $request): JsonResponse
    {
        $months = min(60, max(1, (int) $request->integer('months', 12)));

        $last = $this->lastInstant($request);

        return $this->cached('churn', $request, fn () => $this->metrics()->churnSeries($months, $last));
    }

    /** AJAX endpoint: the cancellation form for the period (reasons, retention offer, rows). */
    public function cancellationSurveys(Request $request, \App\Services\CancellationSurveyService $surveys): JsonResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));

        return response()->json($surveys->forPeriod($period->start, $period->end, $this->metrics()->orderType()) + [
            'period' => $period->toArray(),
            // Read from the store by woo:sync, so the empty state need not ask for a CSV.
            'synced' => app(\App\Services\WooSyncService::class)->surveysSynced(),
        ]);
    }

    /** Download the period's cancellation form answers. */
    public function cancellationSurveysExport(Request $request, \App\Services\CancellationSurveyService $surveys): StreamedResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));
        $data = $surveys->forPeriod($period->start, $period->end, $this->metrics()->orderType());

        $filename = 'hurayra-cancellation-reasons-'.str_replace([' ', ':', '–', '/'], '-', $period->label).'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['Submitted (UK)', 'Subscription ID', 'Survey ID', 'Customer', 'Name', 'Reason', 'Satisfaction',
                'Would return', 'Feedback', 'Subscription total', 'Retention offer accepted', 'Retention %',
                'Discount spent on a renewal', 'Subscription status now']);

            foreach ($data['rows'] as $r) {
                Csv::put($out, [
                    $r['submitted_at'] ?? '', $r['subscription_id'] ?? '', $r['survey_id'] ?? '', $r['customer'] ?? '',
                    $r['name'] ?? '', $r['reason_label'], $r['satisfaction'] ?? '', $r['would_return'] ?? '',
                    $r['feedback'] ?? '', $r['subscription_total'] ?? '', $r['retention_accepted'] ? 'yes' : 'no',
                    $r['retention_percent'] ?? '', $r['retention_spent'] ? 'yes' : 'no', $r['subscription_status'] ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** AJAX endpoint: every subscription on hold at the period end, with why. */
    public function onHoldSubscriptions(Request $request): JsonResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));

        return response()->json($this->metrics()->onHoldSubscriptions($period->end) + ['period' => $period->toArray()]);
    }

    /** Download the on-hold list for the period end. */
    public function onHoldSubscriptionsExport(Request $request): StreamedResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));
        $data = $this->metrics()->onHoldSubscriptions($period->end);
        $labels = ['manual' => 'Paused manually', 'payment_due' => 'Payment pending'];

        $filename = 'hurayra-on-hold-'.str_replace([' ', ':', '–', '/'], '-', $period->label).'.csv';

        return response()->streamDownload(function () use ($data, $labels) {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['Subscription ID', 'Customer', 'Reason', 'Reason from', 'On hold since (UK)', 'Days on hold', 'Last payment', 'Amount', 'Plan']);

            foreach ($data['rows'] as $r) {
                Csv::put($out, [
                    $r['id'], $r['customer'] ?? '', $labels[$r['reason']] ?? $r['reason'], $r['reason_from'],
                    $r['on_hold_since'] ?? '', $r['days_on_hold'] ?? '', $r['last_payment'] ?? '', $r['amount'] ?? '', $r['plan'] ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** AJAX endpoint: the subscriptions behind the period's churn number. */
    public function churnedSubscriptions(Request $request): JsonResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));

        $data = $this->metrics()->churnedSubscriptions(
            Clock::gmt($period->start),
            Clock::gmt($period->end),
            limit: min(2000, max(1, (int) $request->integer('limit', 500))),
        );

        return response()->json($data + ['period' => $period->toArray()]);
    }

    /** Download the full churned-subscription list for the period (no row cap). */
    public function churnedSubscriptionsExport(Request $request): StreamedResponse
    {
        $period = $this->resolver->resolve($this->validateFilter($request));

        $data = $this->metrics()->churnedSubscriptions(
            Clock::gmt($period->start),
            Clock::gmt($period->end),
        );

        $filename = 'hurayra-subscribers-lost-'.str_replace([' ', ':', '–', '/'], '-', $period->label).'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            Csv::put($out, [
                'Subscription ID', 'Customer', 'Status', 'Signed up', 'Ended',
                'Tenure (days)', 'Orders', 'Completed orders', 'Completed spend', 'Last payment',
                'Joined in this period', 'Ever purchased',
                'Resubscribed', 'New subscription ID', 'Resubscribed on',
                'Days to return', 'New subscription status', 'Same-day switch',
            ]);

            foreach ($data['rows'] as $r) {
                Csv::put($out, [
                    $r['id'],
                    $r['customer'] ?? '',
                    $r['status'],
                    $r['created'],
                    $r['ended'],
                    $r['tenure_days'],
                    $r['orders'],
                    $r['completed_orders'],
                    $r['spend'],
                    $r['last_payment'],
                    $r['joined_in_period'] ? 'yes' : 'no',
                    $r['had_purchase'] ? 'yes' : 'no',
                    // null means "no way to identify this customer", which is
                    // not the same answer as "no".
                    $r['returned'] === null ? 'unknown' : ($r['returned'] ? 'yes' : 'no'),
                    $r['returned_subscription_id'] ?? '',
                    $r['returned_at'] ?? '',
                    $r['days_to_return'] ?? '',
                    $r['returned_status'] ?? '',
                    $r['same_day_switch'] ? 'yes' : 'no',
                ]);
            }
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * AJAX endpoint: small monthly series for the headline sparklines.
     *
     * Only the row-bucketed metrics. Churn, retention and MRR are month-walked
     * figures that {@see history()} already returns, and repeating that walk
     * here made every page load pay for the whole subscription book twice.
     */
    public function sparklines(Request $request): JsonResponse
    {
        $partial = $this->metrics()->partialBucket('month');
        $out = [];

        foreach (['new_subscribers', 'completed', 'total_revenue'] as $metric) {
            $series = $this->metrics()->trend($metric, 'month');
            $values = $series['values'];

            // The month still filling up would draw a dip into every headline
            // card. Drop it rather than show a fall that has not happened.
            if (end($series['labels']) === $partial) {
                array_pop($values);
            }

            $out[$metric] = array_slice($values, -12);
        }

        return response()->json($out);
    }

    /** Download the active filter's metrics as a CSV report. */
    public function export(Request $request): StreamedResponse
    {
        $validated = $this->validateFilter($request);
        $period = $this->resolver->resolve($validated);
        // Always with the previous period: a CSV with empty Previous and
        // Change columns is half a report.
        $data = $this->metrics()->summary($period, strictNotCompleted: $request->boolean('strict'), compare: true);

        $history = $this->metrics()->history();

        $filename = 'hurayra-metrics-'.str_replace([' ', ':', '–', '/'], '-', $period->label).'.csv';

        return response()->streamDownload(function () use ($data, $history) {
            $out = fopen('php://output', 'w');
            Csv::put($out, ['Metric', 'Value', 'Previous', 'Change %']);

            foreach ($data['metrics'] as $key => $value) {
                if (is_array($value) || in_array($key, self::EXPORT_SKIP, true)) {
                    continue; // breakdowns exported separately below; bookkeeping not at all
                }
                $cmp = $data['comparison'][$key] ?? null;
                Csv::put($out, [
                    self::EXPORT_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key)),
                    $value,
                    $cmp['previous'] ?? '',
                    $cmp['change'] ?? '',
                ]);
            }

            // Not-completed status breakdown.
            Csv::put($out, []);
            Csv::put($out, ['Not paid · status', 'Count']);
            foreach (($data['metrics']['not_completed_breakdown'] ?? []) as $status => $count) {
                Csv::put($out, [$status, $count]);
            }

            // Tenure of the period's leavers — the churn number, split by how
            // long each subscriber had lasted.
            $tenure = $data['metrics']['tenure_at_churn'] ?? null;
            if ($tenure !== null && $tenure['total'] > 0) {
                Csv::put($out, []);
                Csv::put($out, ['Tenure at churn', 'Subscribers', 'Share %']);
                foreach ($tenure['buckets'] as $bucket) {
                    Csv::put($out, [$bucket['label'], $bucket['count'], $bucket['pct']]);
                }
                Csv::put($out, ['Median tenure (days)', $tenure['median_days'] ?? '', '']);
            }

            // Month-by-month subscriber history — fixed once a month closes.
            Csv::put($out, []);
            Csv::put($out, [
                'Month', 'Active at start', 'New', 'Churned', 'Active at end', 'Churn · Gross %',
                'Churn · Real %', 'NRR %', 'MRR', 'Paying subscribers', 'Month complete',
            ]);
            foreach ($history['rows'] as $row) {
                Csv::put($out, [
                    $row['month'],
                    $row['active_start'],
                    $row['new'],
                    $row['churned'],
                    $row['active_end'],
                    $row['churn_rate_gross'] ?? '',
                    $row['churn_rate'] ?? '',
                    $row['nrr'] ?? '',
                    $row['mrr'] ?? '',
                    $row['paying'] ?? '',
                    // A partial month read as a finished one is the single
                    // easiest way to misreport a fall in a spreadsheet.
                    $row['partial'] ? 'no — still in progress' : 'yes',
                ]);
            }
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * The period the filter bar selected, when the request carries one. The
     * table endpoints accept the same parameters as the cards, so every panel
     * can follow the filter; without them they fall back to all time.
     */
    private function optionalPeriod(Request $request): ?Period
    {
        if (! $request->filled('granularity')) {
            return null;
        }

        return $this->resolver->resolve($this->validateFilter($request));
    }

    /** The last instant inside the selected period, for month walks; null = up to the data. */
    private function lastInstant(Request $request): ?CarbonImmutable
    {
        return $this->optionalPeriod($request)?->end->subSecond();
    }

    /** The UK month ('Y-m') the selected period ends in, for cohort tables. */
    private function untilMonth(Request $request): ?string
    {
        return $this->lastInstant($request)?->format('Y-m');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFilter(Request $request): array
    {
        return $request->validate([
            'granularity' => ['required', 'in:week,month,year,custom'],
            'year' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'week' => ['nullable', 'integer', 'min:1', 'max:6'],
            'from' => ['nullable', 'date', 'required_if:granularity,custom'],
            'to' => ['nullable', 'date', 'required_if:granularity,custom', 'after_or_equal:from'],
        ]);
    }
}
