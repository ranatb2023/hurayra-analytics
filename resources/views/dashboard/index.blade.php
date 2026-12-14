@extends('layouts.app')

@section('title', 'Dashboard — Hurayra Pet Foods Analytics')

@php
    // Heroicons (outline) path data, keyed for reuse below.
    $icons = [
        'user_plus' => 'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z',
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'pause' => 'M15.75 5.25v13.5m-7.5-13.5v13.5',
        'x_circle' => 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'check_badge' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.623 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.249-8.25-3.285Z',
        'bag' => 'M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'arrow_path' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99',
        'check_circle' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'exclaim' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        'dollar' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
        'calc' => 'M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V13.5Zm0 2.25h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V18Zm2.498-6.75h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V13.5Zm0 2.25h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V18Zm2.504-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5Zm0 2.25h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V18Zm2.498-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5ZM8.25 6h7.5v2.25h-7.5V6ZM12 2.25c-1.892 0-3.758.11-5.593.322C5.307 2.7 4.5 3.65 4.5 4.757V19.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V4.757c0-1.108-.806-2.057-1.907-2.185A48.507 48.507 0 0 0 12 2.25Z',
        'scale' => 'M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0 0 12 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52 2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 0 1-2.031.352 5.988 5.988 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.97ZM4.5 5.49l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 0 1-2.031.352 5.989 5.989 0 0 1-2.031-.352c-.483-.174-.711-.703-.59-1.202L4.5 5.49Z',
    ];

    /**
     * One definition per metric, and the whole visual hierarchy falls out of it.
     *
     *   tier  1 = primary card (big, iconed) | 2 = secondary chip (quiet, inline)
     *   dir   'good' = up is better | 'bad' = up is worse | 'flat' = neither
     *   note  Alpine expression for the caption under the value
     *   help  hover text; keeps the explanation on the number it explains
     *         rather than in a paragraph competing with the data
     *
     * `dir` also drives the comparison badge: without it every increase reads
     * green, which paints a rising churn rate as good news.
     */
    $M = function (string $label, string $icon, int $tier = 1, string $dir = 'flat', ?string $note = null, ?string $help = null) {
        return compact('label', 'icon', 'tier', 'dir', 'note', 'help');
    };

    // --- Subscriptions: what moved during the period, then live states -------
    $flowCards = [
        'new_subscribers' => $M('New Subscribers', $icons['user_plus'], 1, 'good', "'joined during this period'",
            'New Subscribers = subscriptions created during the period (UK dates), whatever their status now.'),
        'churned_in_period' => $M('Subscribers Lost', $icons['x_circle'], 1, 'bad', "'ended during this period'",
            'Subscribers Lost = cancelled or expired subscriptions whose end date falls inside the period and has already happened, whenever they signed up. The churn numerator.'),
        'subscribers_active' => $M('Active Subscribers', $icons['users'], 1, 'good', 'periodEndNote()',
            'Active Subscribers = subscriptions whose status was active at one instant: the period end, or the data timestamp if that is earlier. Read from the status history where there is one. Pending cancellation is a separate state and is not included. Run php artisan subs:explain {YYYY-MM} to reconcile against another report.'),
    ];
    $stateChips = [
        'on_hold' => $M('On Hold', $icons['pause'], 2, 'bad', 'onHoldNote()',
            'On Hold = subscriptions whose status was on-hold at the period end (or data timestamp), from the status history, or estimated as one billing cycle after the last payment where there is none. Split by why: Payment pending = WooCommerce paused it because a renewal payment was due ("Subscription renewal payment due" note); Paused manually = any other change to on-hold (the customer or an admin paused it). Without a note, payment pending = an unpaid renewal newer than the last completed order. Dormant = on hold 1.5 billing cycles+ with no payment, counted in Churn · Adjusted.'),
        'awaiting_payment' => $M('Awaiting payment', $icons['clock'], 2, 'flat', 'periodEndNote()',
            'Awaiting payment = subscriptions in WooCommerce\'s "pending" status: created, first payment not taken yet. Not the same as Pending cancellation.'),
        'pending_cancellation' => $M('Pending cancellation', $icons['clock'], 2, 'bad', 'periodEndNote()',
            'Pending cancellation = subscriptions in WooCommerce\'s pending-cancel status + cancelled/expired subscriptions whose end date is still in the future. Neither has churned yet.'),
        'failed_signups' => $M('Failed Sign-ups', $icons['exclaim'], 2, 'bad', "'never ordered'",
            'Failed Sign-ups = Subscribers Lost with no completed order ever. A checkout defect, not churn: they cost no revenue. Churn · Real excludes them.'),
    ];
    // This period's SIGN-UPS followed to today. Answers "did this intake
    // stick?", never "who left this month" — the mistake this dashboard invites.
    $signupCohortCards = [
        'cancelled_without_purchase' => $M('Cancelled · No Purchase', $icons['x_circle'], 2, 'bad', "'never completed an order'",
            'Cancelled · No Purchase = subscriptions created in the period, cancelled now, with no completed order linked to them at any time.'),
        'cancelled_with_purchase' => $M('Cancelled · Purchased', $icons['check_badge'], 2, 'bad', "'ordered at least once'",
            'Cancelled · Purchased = subscriptions created in the period, cancelled now, with at least one completed order linked to them at any time.'),
    ];

    $orderCards = [
        'completed' => $M('Completed', $icons['check_circle'], 1, 'good', null,
            'Completed = orders created in the period with status completed.'),
        'subscription_purchases' => $M('Subscription Purchases', $icons['arrow_path'], 1, 'good', null,
            'Subscription Purchases = orders created in the period that are a subscription parent or renewal order, in any real order status.'),
    ];
    $orderChips = [
        'one_time_purchase' => $M('One-time Purchase', $icons['bag'], 2, 'good', null,
            'One-time Purchase = orders created in the period not linked to any subscription, in any real order status.'),
        'renewal_purchases' => $M('Renewal Purchases', $icons['arrow_path'], 2, 'good', null,
            'Renewal Purchases = subscription renewal orders created in the period, in any real order status.'),
        'new_not_completed' => $M('Not paid', $icons['exclaim'], 2, 'bad', null,
            'Not paid = orders created in the period that were never paid: cancelled, failed, refunded, pending or on hold. Processing orders are paid and not included. Strict = pending only (still awaiting payment).'),
    ];

    $totalCards = [
        'total_revenue' => $M('Revenue · Gross', $icons['dollar'], 1, 'good', "'includes VAT and shipping'",
            'Revenue · Gross = Σ total charged on completed orders created in the period. VAT and shipping are roughly a quarter of this and are not yours to keep — see the breakdown below.'),
        'net_revenue_after_refunds' => $M('Revenue · Net', $icons['dollar'], 1, 'good', "'after VAT, shipping and refunds'",
            'Revenue · Net = Σ net (ex VAT, ex shipping) − Σ refunded, on completed orders created in the period. What the business keeps. Every LTV and ARPU figure elsewhere is built on gross and is therefore about a third higher.'),
        'mrr' => $M('MRR', $icons['arrow_path'], 1, 'good', "'recurring, normalised to 30 days'",
            'MRR = Σ over active, billed subscriptions of (last completed payment × 30 ÷ billing-cycle days), at the period end or data timestamp.'),
    ];
    $totalChips = [
        'arr' => $M('ARR', $icons['arrow_path'], 2, 'good', null,
            'ARR = MRR × 12, using the MRR shown (to the penny). A run rate, not a forecast — it assumes today\'s book bills unchanged for a year.'),
        'arpu' => $M('ARPU · per paying subscriber', $icons['users'], 2, 'good', 'arpuNote()',
            'ARPU = MRR ÷ paying subscribers (active and billed at least once). Active subscriptions that have never been billed have no price yet, so they are left out of both sides.'),
        'average_order_value' => $M('Avg Order Value', $icons['calc'], 2, 'good', null,
            'Avg Order Value = Revenue · Gross ÷ completed orders, in the period.'),
        'subscription_revenue' => $M('Subscription Revenue', $icons['arrow_path'], 2, 'good', null,
            'Subscription Revenue = Σ total charged on paid (completed or processing) parent and renewal orders created in the period (gross).'),
        'one_time_revenue' => $M('One-time Revenue', $icons['bag'], 2, 'good', null,
            'One-time Revenue = Σ total charged on paid (completed or processing) one-time orders created in the period (gross).'),
    ];

    $retentionCards = [
        'monthly_churn_rate_net' => $M('Churn · Real', $icons['x_circle'], 1, 'bad', "'excludes failed sign-ups'",
            'Churn · Real = (subscribers lost − failed sign-ups) ÷ (active at period start + new in period) × 100. Failed sign-ups ended without ever paying. Anyone who started a new subscription within 14 days of ending is a plan switch and is not counted. This is the headline churn rate, here and on the client report.'),
        'monthly_churn_rate_adjusted' => $M('Churn · Adjusted', $icons['pause'], 1, 'bad', "'includes dormant on-hold'",
            'Churn · Adjusted = (Real churn losses + on-hold subscriptions that went dormant this period) ÷ (active at period start + new in period) × 100. Built on Real, so the two compare like for like. Dormant = on hold with no successful payment for 1.5 billing cycles (45 days on a monthly plan). Each is counted once, in the period it crosses that line.'),
        'net_revenue_retention' => $M('Net Revenue Retention', $icons['dollar'], 1, 'good', 'nrrNote()',
            'NRR = (Σ last payment at the period end of the subscribers active when it opened, 0 if they stopped billing) ÷ (Σ their last payment when it opened) × 100. New sign-ups are excluded, so they cannot flatter it. Above 100% means upgrades outweighed losses.'),
    ];
    $retentionChips = [
        'monthly_churn_rate' => $M('Churn · Gross', $icons['x_circle'], 2, 'bad', "'all leavers'",
            'Churn · Gross = subscribers lost ÷ (active at period start + new in period) × 100. Same as Real but sign-ups that never paid are not taken out. Shown for reference; Real is the headline.'),
        'customer_churn_rate' => $M('Churn · Customers', $icons['users'], 2, 'bad', "'people, not subscriptions'",
            'Churn · Customers = customers (billing email, else customer ID) with an active subscription at the period start and none at its end ÷ customers active at the start × 100. 27% of cancellations belong to people who still have a live one.'),
        'renewal_success_rate' => $M('Renewal Success', $icons['arrow_path'], 2, 'good', null,
            'Renewal Success = paid renewal orders (completed or processing) ÷ (paid + failed renewal orders) created in the period × 100. Renewals still awaiting payment are left out until they are paid or fail.'),
        'revenue_at_risk' => $M('Revenue at Risk', $icons['exclaim'], 2, 'bad', 'revenueAtRiskNote()',
            'Revenue at Risk = monthly value of every dormant on-hold subscription (last payment × 30 ÷ cycle days) + failed renewal orders + renewal orders still awaiting payment in the period. Recoverable, involuntary churn.'),
        'failed_renewals' => $M('Failed Renewals', $icons['x_circle'], 2, 'bad', 'failedRenewalsNote()',
            'Failed Renewals = renewal orders created in the period in failed status. Renewals still pending (awaiting payment) are counted separately underneath; processing renewals are paid.'),
    ];

    $customerCards = [
        'unique_customers' => $M('Paying Customers', $icons['users'], 1, 'good', "'with a paid order this period'",
            'Paying Customers = distinct customer IDs with a paid order (completed or processing) created in the period. The same orders Revenue counts, so Revenue / Customer compares like with like.'),
        'revenue_per_customer' => $M('Revenue / Customer', $icons['dollar'], 1, 'good', "'revenue ÷ paying customers'",
            'Revenue / Customer = Revenue (paid, gross) ÷ Paying Customers, in the period.'),
        'new_customers' => $M('New Customers', $icons['user_plus'], 2, 'good', "'first paid order ever'",
            'New Customers = customers whose first-ever paid order was created in the period.'),
        'returning_customers' => $M('Returning Customers', $icons['arrow_path'], 2, 'good', "'had paid before this period'",
            'Returning Customers = Paying Customers − New Customers: people who had already paid before the period started.'),
        'repeat_rate' => $M('Repeat in Period', $icons['check_badge'], 2, 'good', "'2+ paid orders this period'",
            'Repeat in Period = customers with 2 or more paid orders inside the period ÷ Paying Customers × 100. Not the same as Returning: a monthly subscriber is returning but places one order a month.'),
    ];

    // Direction map handed to Alpine so the comparison badge knows which way is
    // up for each metric. Built from the definitions above - never duplicated.
    $allMetrics = array_merge(
        $flowCards, $stateChips, $signupCohortCards, $orderCards, $orderChips,
        $totalCards, $totalChips, $retentionCards, $retentionChips,
        $customerCards,
    );
    $directions = array_map(fn ($m) => $m['dir'], $allMetrics);

    /**
     * The overview KPIs. MRR and ARPU are the recurring base; NRR and Churn are
     * how fast it is leaking. Nothing else earns a place at this size.
     */
    $heroCards = [
        'mrr' => $M('MRR', $icons['arrow_path'], 1, 'good', "'recurring, normalised to 30 days'",
            'MRR = Σ over active, billed subscriptions of (last completed payment × 30 ÷ billing-cycle days) — a two-monthly plan at £40 is £20 of MRR. Gross: includes VAT and shipping, like every money figure here.'),
        'net_revenue_retention' => $M('Net Revenue Retention', $icons['scale'], 1, 'good', 'nrrNote()',
            'NRR = (Σ last payment at the period end of the subscribers active when it opened, 0 if they stopped billing) ÷ (Σ their last payment when it opened) × 100. New sign-ups are excluded.'),
        'monthly_churn_rate_net' => $M('Churn · Real', $icons['x_circle'], 1, 'bad', "'excludes failed sign-ups'",
            'Churn · Real = (subscribers lost − failed sign-ups) ÷ (active at period start + new in period) × 100. Failed sign-ups ended without ever paying. Anyone who started a new subscription within 14 days of ending is a plan switch and is not counted. This is the headline churn rate, here and on the client report.'),
        'monthly_churn_rate_adjusted' => $M('Churn · Adjusted', $icons['pause'], 1, 'bad', "'includes dormant on-hold'",
            'Churn · Adjusted = (Real churn losses + on-hold subscriptions that went dormant this period) ÷ (active at period start + new in period) × 100. Built on Real, so the two compare like for like. Dormant = on hold with no successful payment for 1.5 billing cycles (45 days on a monthly plan). Each is counted once, in the period it crosses that line.'),
        'total_revenue' => $M('Revenue', $icons['dollar'], 1, 'good', "'paid orders, gross'",
            'Revenue = Σ total charged on paid orders (completed or processing) created in the period. Gross: it includes VAT and shipping, together about 24% of the figure.'),
    ];

@endphp


{{-- Block form, not @section(name, value): the inline form compiles its second
     argument as a PHP string, so the {{ }} echoes inside it never run. Js::from
     escapes for an HTML attribute, so this is safe inside x-data="…". --}}
@section('app_data')dashboard({ defaultYear: {{ (int) $years[0] }}, trendMetrics: {{ \Illuminate\Support\Js::from($trendMetrics) }}, segmentDimensions: {{ \Illuminate\Support\Js::from($segmentDimensions) }}, years: {{ \Illuminate\Support\Js::from($years) }}, directions: {{ \Illuminate\Support\Js::from($directions) }}, trialAvailable: {{ \Illuminate\Support\Js::from($trialAvailable) }}, trialMaxTotal: {{ \Illuminate\Support\Js::from($trialMaxTotal) }} })@endsection

@section('topbar')
    <div class="min-w-0">
        <h1 class="ui-page-title" x-text="viewLabel()">Overview</h1>
        @if ($hasData)
            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ui-secondary">
                <span x-text="periodLabel || 'Reporting period'"></span>
                <span x-show="loading" x-cloak role="status" class="dashboard-period-status">Updating…</span>
            </p>
        @endif
    </div>
@endsection

@section('toolbar')
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3" @unless ($hasData) x-show="view === 'marketing'" x-cloak @endunless>
        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-2">
            <div role="group" aria-label="Reporting period" class="period-segment" :style="{ '--period-index': ['week', 'month', 'year', 'custom'].indexOf(granularity) }">
                @foreach (['week' => 'Week', 'month' => 'Month', 'year' => 'Year', 'custom' => 'Range'] as $g => $periodOption)
                    <button type="button" @click="granularity = '{{ $g }}'" :aria-pressed="granularity === '{{ $g }}'"
                            class="relative z-10 min-h-8 px-2 sm:px-3">
                        {{ $periodOption }}
                    </button>
                @endforeach
            </div>

            <template x-if="granularity !== 'custom'">
                <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                    <template x-if="granularity !== 'year'">
                        @include('dashboard.partials.dropdown', [
                            'id' => 'month', 'model' => 'month', 'options' => 'monthOptions()',
                            'width' => 'w-28', 'compact' => true, 'align' => 'left',
                        ])
                    </template>
                    @include('dashboard.partials.dropdown', [
                        'id' => 'year', 'model' => 'year', 'options' => 'yearOptions()',
                        'width' => 'w-20', 'compact' => true,
                    ])
                    <template x-if="granularity === 'week'">
                        @include('dashboard.partials.dropdown', [
                            'id' => 'week', 'model' => 'week', 'options' => 'weekOptions()',
                            'width' => 'w-32', 'compact' => true,
                        ])
                    </template>
                </div>
            </template>

            <template x-if="granularity === 'custom'">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex items-center gap-1.5 text-xs font-medium text-ui-muted">From
                        <input type="date" x-model="from" @change="apply()" :max="todayIso()"
                               class="min-h-9 min-w-0 rounded-ui-control border border-slate-200 bg-white px-2 text-xs shadow-sm">
                    </label>
                    <label class="flex items-center gap-1.5 text-xs font-medium text-ui-muted">To
                        <input type="date" x-model="to" @change="apply()" :max="todayIso()" :min="from || null"
                               class="min-h-9 min-w-0 rounded-ui-control border border-slate-200 bg-white px-2 text-xs shadow-sm">
                    </label>
                </div>
            </template>
        </div>

        @if ($hasData)
        <div class="flex w-full flex-wrap items-center justify-between gap-2 sm:w-auto sm:justify-start" x-show="view !== 'marketing'" x-cloak>
            <x-dashboard.switch model="compare" change="apply()" class="pr-2">Compare</x-dashboard.switch>
            <div class="flex items-center gap-2">
                <a :href="exportHref()" :aria-disabled="!exportHref()"
                   class="ui-button-secondary">
                    <svg aria-hidden="true" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg>
                    Export CSV
                </a>
                <a :href="clientReportHref()" target="_blank" rel="noopener" :aria-disabled="!clientReportHref()"
                   class="ui-button-primary">
                    Client report
                    <svg aria-hidden="true" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M7 7h10v10"/></svg>
                </a>
            </div>
        </div>
        @endif
    </div>
@endsection

@section('content')
@if (! $hasData)

    <div :hidden="view === 'marketing'" class="mx-auto mt-4 max-w-3xl overflow-hidden rounded-ui-panel border border-dashed border-slate-300 bg-white/70 px-6 py-12 sm:py-16 text-center shadow-sm">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-ui-card bg-linear-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/30">
            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>
        </span>
        <h2 class="mt-5 text-xl font-semibold tracking-tight text-ui-heading">No data yet</h2>
        <p class="mt-2 text-sm text-ui-muted">Upload your WooCommerce orders CSV to light up the dashboard.</p>
        <a href="{{ route('uploads.index') }}"
           class="ui-button-primary mt-6">
            Upload CSV
        </a>
    </div>
@else
<div>
    {{-- Why the period did not load. The cards are blanked alongside it. --}}
    <div x-show="error" x-cloak role="alert"
         class="mb-4 flex items-center gap-2 rounded-ui-row border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
        <span x-text="error"></span>
    </div>

    {{-- =================== OVERVIEW =================== --}}
    <div data-workspace-view="overview" x-show="view === 'overview'" x-cloak>
        <div class="overview-layout">
            @include('dashboard.partials.card', [
                'key' => 'total_revenue', 'm' => $heroCards['total_revenue'], 'featured' => true,
            ])
            <div class="overview-metrics" aria-label="Key metrics">
                @foreach (array_diff_key($heroCards, ['total_revenue' => true]) as $key => $c)
                    @include('dashboard.partials.card', ['key' => $key, 'm' => $c, 'overviewCard' => true])
                @endforeach
            </div>
        </div>

        <div class="overview-analysis">
            <section class="insight-panel trend-panel">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-ui-heading">Performance trend</h2>
                        <p class="mt-0.5 text-xs text-ui-muted" x-text="trendMetricLabel()"></p>
                    </div>
                    <div class="no-print flex min-w-0 flex-wrap items-center gap-2">
                        @include('dashboard.partials.dropdown', [
                            'id' => 'trendMetric', 'model' => 'trendMetric', 'options' => 'trendOptions()',
                            'onChange' => 'fetchTrend()', 'width' => 'w-36', 'compact' => true, 'align' => 'left',
                        ])
                        {{-- Any metric, split by any attribution column on the row:
                             "is this channel decaying" is a question the segment
                             snapshot cannot answer. --}}
                        @include('dashboard.partials.dropdown', [
                            'id' => 'trendBreakdown', 'model' => 'trendBreakdown', 'options' => 'breakdownOptions()',
                            'onChange' => 'fetchTrend()', 'width' => 'w-32', 'compact' => true,
                        ])

                        {{-- Seasonal business: the same month last year is a
                             fairer comparison than the month before. --}}
                        <x-dashboard.switch model="trendYoY" change="fetchTrend().catch(() => {})"
                                            x-show="canCompareYear()" x-cloak>
                            Compare with last year
                        </x-dashboard.switch>

                        <div class="insight-switch" role="group" aria-label="Chart type">
                            <template x-for="opt in trendTypeOptions()" :key="opt.value">
                                <button type="button" @click="setTrendType(opt.value)"
                                        :aria-pressed="trendType === opt.value"
                                        x-text="opt.label"></button>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="trend-chart"><canvas x-ref="trendCanvas" role="img" :aria-label="trendMetricLabel() + ' trend chart'"></canvas></div>
                {{-- A capped chart must never read as the whole picture. --}}
                <p x-show="trendOther > 0" x-cloak class="mt-2 text-xs text-ui-muted">
                    Six biggest shown · <span class="font-semibold text-ui-secondary" x-text="trendOther"></span>
                    smaller values are not plotted.
                </p>
            </section>

            <section class="insight-panel mix-panel">
                <h2 class="text-lg font-semibold tracking-tight text-ui-heading">Subscription mix</h2>
                <div class="mt-3">
                    @include('dashboard.partials.status-mix', ['compact' => true])
                </div>
                <button type="button" @click="view = 'subscribers'" class="workspace-link mt-4">
                    Subscribers <span aria-hidden="true">&#8599;&#65038;</span>
                </button>
            </section>
        </div>

        {{-- Two action panels: what is coming, and where it came from. --}}
        <div class="overview-actions">
            <div class="insight-panel overview-list">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                    <div>
                        <p class="ui-eyebrow">
                            Renewals due · next <span x-text="renewals.days"></span> days
                        </p>
                        {{-- The total leads. "23 at first renewal" on its own was
                             read as the number of renewals due. --}}
                        <h3 class="text-sm font-semibold text-ui-body" data-renewals-headline
                            :class="renewals.loading ? 'animate-pulse text-slate-300' : ''" :aria-busy="renewals.loading.toString()">
                            <span x-text="renewals.total"></span> renewals ·
                            <span x-text="money(renewals.value)"></span>
                        </h3>
                        <p class="text-xs text-ui-muted">
                            <span class="font-semibold text-ui-warning" x-text="renewals.at_first_renewal"></span>
                            at first renewal — half never survive it
                        </p>
                    </div>
                    <button type="button" @click="view = 'acquisition'; $nextTick(() => goToSection('renewal-pipeline', true))"
                            class="workspace-link shrink-0">View renewals <span aria-hidden="true">→</span></button>
                </div>
                <div class="max-h-72 overflow-auto">
                    <ul class="divide-y divide-slate-100">
                        <template x-for="r in renewals.rows.slice(0, 5)" :key="r.id">
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ui-body" :title="r.customer" x-text="r.customer || 'Subscription #' + r.id"></p>
                                    <p class="mt-0.5 text-ui-muted">
                                        <span x-text="r.days_away === 0 ? 'Today' : shortDate(r.due_at)"></span>
                                        <span x-show="r.first_renewal" class="text-amber-800"> · First renewal</span>
                                    </p>
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-ui-body" x-text="money(r.amount)"></span>
                            </li>
                        </template>
                    </ul>
                    <p x-show="!renewals.rows.length && !renewals.loading" x-cloak class="px-5 py-6 text-center text-xs text-ui-muted">
                        Nothing scheduled in this window.
                    </p>
                </div>
            </div>

            <div class="insight-panel overview-list">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-semibold text-ui-body">Where subscribers come from</h3>
                        <p class="text-xs text-ui-muted" x-text="segments.scope === 'all' ? 'Second payments · all sign-ups' : (periodLabel ? 'Second payments · ' + periodLabel + ' sign-ups' : 'Second payments · selected period')"></p>
                    </div>
                    <button type="button" @click="view = 'acquisition'; $nextTick(() => goToSection('acquisition', true))"
                            class="workspace-link shrink-0">View segments <span aria-hidden="true">→</span></button>
                </div>
                <div class="max-h-72 overflow-y-auto px-5 py-3">
                    {{-- Same rule as the Acquisition page: under 30 eligible
                         subscriptions a rate is too noisy to act on (fb at
                         n = 13 read 69.2%), so it is greyed and labelled. --}}
                    <template x-for="r in segments.rows.slice(0, 6)" :key="r.segment">
                        <div class="flex items-center gap-3 py-1.5" data-segment-row
                             :title="r.reliable ? '' : `Only ${r.eligible} subscriptions old enough to judge — too few to act on`">
                            <span class="w-32 shrink-0 text-xs font-medium text-ui-secondary">
                                <span class="block truncate" x-text="segmentName(r.segment)" :title="segmentSourcesTitle(r)"></span>
                                <span x-show="! r.reliable" class="block text-xs font-normal text-ui-warning">Too few to judge</span>
                            </span>
                            <span class="h-1.5 flex-1 overflow-hidden rounded-ui-pill bg-slate-100">
                                <span class="block h-full rounded-ui-pill"
                                      :class="r.reliable ? 'bg-(--ui-secondary-accent)' : 'bg-slate-300'"
                                      :style="`width: ${(r.reliable ? repeatBarWidth(r.repeat_pct) : '0%')}`"></span>
                            </span>
                            <span class="w-10 shrink-0 text-right text-xs font-semibold tabular-nums"
                                  :class="r.reliable ? 'text-ui-body' : 'text-ui-muted'"
                                  x-text="r.repeat_pct === null ? '—' : `${r.repeat_pct}%`"></span>
                            <span class="w-14 shrink-0 text-right text-xs tabular-nums text-ui-muted" x-text="money(r.ltv)"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <p class="mt-3 text-xs leading-relaxed text-ui-muted" x-text="periodSummary()"></p>

        {{-- Trial packs at a glance. The full breakdown and the list live on
             the Subscribers page; this is the summary of it. --}}
        <div class="mt-(--ui-gap-layout) rounded-ui-card border border-slate-200/70 bg-slate-50/60 p-5 shadow-sm" data-trial-overview>
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-ui-body">Trial packs</h3>
                    <p class="text-xs text-ui-muted">sold in <span x-text="periodLabel || 'this period'"></span>, and what became of them</p>
                </div>
                <button type="button" @click="view = 'subscribers'; $nextTick(() => goToSection('trial-packs'))"
                        class="workspace-link shrink-0">Details <span aria-hidden="true">→</span></button>
            </div>
            @if ($trialAvailable)
                <p x-show="trials.error" x-cloak class="mb-3 text-xs text-rose-600" x-text="trials.error"></p>
                <div class="trial-metrics trial-metrics-six">
                    @include('dashboard.partials.trial-tile', ['label' => 'Trial packs sold',
                        'value' => 'trials.sold.orders',
                        'sub' => "`\${money(trials.sold.revenue)} · \${trials.sold.with_subscription} with a subscription`",
                        'help' => 'Paid orders WooCommerce marked trial_pack, created in the period. Revenue is gross, like every money figure here.'])
                    @include('dashboard.partials.trial-tile', ['label' => 'New subs on a trial',
                        'value' => 'trials.book.new_subscribers',
                        'sub' => "trialShareOfNew() === null ? 'of new subscribers' : `\${trialShareOfNew()}% of all new subscribers`",
                        'help' => 'Subscriptions started in the period whose first order was a trial pack.'])
                    @include('dashboard.partials.trial-tile', ['label' => 'Trial → paid',
                        'value' => "trials.started.conversion_rate === null ? '—' : `\${trials.started.conversion_rate}%`",
                        'sub' => "`\${trials.started.converted} paid · \${trials.started.awaiting} still deciding`",
                        'help' => 'Of this period\'s trial subscriptions that have decided either way: paid at least one full-price renewal ÷ (paid + cancelled before paying). Ones still waiting for their first renewal are left out until they decide.'])
                    @include('dashboard.partials.trial-tile', ['label' => 'First full payments',
                        'value' => 'trials.converted_in_period',
                        'sub' => "'trials that paid a 1st renewal this period'",
                        'help' => 'Trial subscriptions, started in any period, whose first paid full-price renewal was created in this period.'])
                    @include('dashboard.partials.trial-tile', ['label' => 'Active from trials',
                        'value' => 'trials.book.subscribers_active',
                        'sub' => "`\${money(trials.book.mrr)} MRR`",
                        'help' => 'Subscribers who started on a trial pack and are active at the period end; MRR on the same definition as the Overview card.'])
                    @include('dashboard.partials.trial-tile', ['label' => 'Churn · trial subs',
                        'value' => "trials.book.churn_rate === null ? '—' : `\${trials.book.churn_rate}%`",
                        'sub' => "`\${trials.book.churned} lost this period`",
                        'help' => 'Real churn (as on the Overview) counted over trial-started subscribers only.'])
                </div>
            @else
                <p class="text-xs text-ui-muted">No trial pack orders yet. They appear here once WooCommerce marks a completed order with the <span class="font-mono">trial_pack</span> field and the sync has picked it up.</p>
            @endif
        </div>
    </div>

    {{-- =================== SUBSCRIBERS =================== --}}
    <div data-workspace-view="subscribers" :hidden="view !== 'subscribers'" x-cloak x-data="workspaceTabs('subscriber-overview')">
    {{-- ============ Subscriptions ============ --}}
    @include('dashboard.partials.section-heading', ['title' => 'Subscriptions', 'id' => 'subscriptions'])
    <div class="metric-grid subscription-metrics">
        {{-- The lost card opens its own drill-down: the list belongs to the
             number, not to a button four paragraphs further down the page. --}}
        @foreach ($flowCards as $key => $c)
            @include('dashboard.partials.card', [
                'key' => $key,
                'm' => $c,
                'action' => $key === 'churned_in_period' ? 'toggleLost()' : null,
            ])
        @endforeach
    </div>

    <div class="mt-(--ui-gap-layout) supporting-grid">
        @foreach ($stateChips as $key => $c)
            @include('dashboard.partials.stat-chip', ['key' => $key, 'm' => $c])
        @endforeach
    </div>

    <div class="insight-panel record-browser mt-(--ui-gap-layout)">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'subscribers',
            'tablistLabel' => 'Subscriber insights',
            'tabs' => [
                'subscriber-overview' => ['Overview'],
                'subscriber-movement' => ['On hold and lost'],
                'trial-packs' => ['Trial packs'],
            ],
        ])
        <section id="subscriber-overview" role="tabpanel" aria-labelledby="subscribers-tab-subscriber-overview" tabindex="0"
                 class="workspace-tab-panel" :hidden="activeTab !== 'subscriber-overview'"
                 x-effect="if (view === 'subscribers' && activeTab === 'subscriber-overview' && churn.rows.length) $nextTick(() => renderGrowthChart())">
    <div :class="{ 'overview-analysis': churn.rows.length }">
        @include('dashboard.partials.growth-chart')
        <section class="insight-panel mix-panel">
            <h3 class="text-lg font-semibold tracking-tight text-ui-heading">Subscription mix</h3>
            <div class="mt-3">
                @include('dashboard.partials.status-mix', ['compact' => true])
            </div>
        </section>
    </div>

        </section>
        <section id="subscriber-movement" role="tabpanel" aria-labelledby="subscribers-tab-subscriber-movement" tabindex="0"
                 class="workspace-tab-panel" :hidden="activeTab !== 'subscriber-movement'">
    @include('dashboard.partials.hold-breakdown')
    @include('dashboard.partials.signup-outcomes')

    <div class="mt-(--ui-gap-layout) flex flex-wrap items-center justify-between gap-3 rounded-ui-card border border-slate-200 bg-teal-50 px-5 py-4">
        <div>
            <h3 class="font-semibold text-ui-heading">Cancellation feedback</h3>
            <p class="text-xs text-ui-secondary">See cancellation reasons and responses to retention offers.</p>
        </div>
        <button type="button" class="workspace-link" @click="view = 'retention'; $nextTick(() => goToSection('cancellation-reasons', true))">
            View feedback <span aria-hidden="true">&#8594;</span>
        </button>
    </div>

    {{-- On-hold subscriptions that stopped paying are invisible to churn: churn
         counts terminal statuses only, and nothing promotes a stalled hold. --}}
    <div x-show="onHoldDormant() > 0" x-cloak
         class="mt-3 rounded-ui-row bg-amber-50 px-4 py-3 text-xs text-amber-900">
        <span class="font-semibold" x-text="onHoldDormant()"></span> on-hold subscription(s) have not had a
        <em>successful</em> payment for 1.5 billing cycles (45 days on a monthly plan) — failed retries do not count.
        They have stopped paying but never appear in Churn · Real, because it only counts
        <code class="font-mono">cancelled</code> and <code class="font-mono">expired</code>.
        <span class="font-semibold">Churn · Adjusted</span> includes them.
    </div>

    {{-- Drill-down: the actual rows behind "Subscribers Lost", so the number is
         checkable against WooCommerce rather than taken on trust. --}}
    <div id="subscribers-lost" data-section="subscribers-lost" tabindex="-1" class="mt-(--ui-gap-layout) page-anchor print-block overflow-hidden rounded-ui-card border border-slate-200/70 bg-white shadow-sm" :hidden="!lost.open" x-cloak>
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-5">
            <div>
                <h3 class="text-sm font-semibold text-ui-body">
                    Subscribers Lost <span class="font-medium text-ui-muted">· <span x-text="periodLabel"></span></span>
                </h3>
                <p class="mt-1 text-xs text-ui-muted">
                    Every subscription whose end date falls inside this period, whenever it signed up. These are the rows
                    the churn rate counts — the ID matches the subscription id in WooCommerce.
                    <span x-show="lostSummary().plan_switches > 0" x-cloak>
                        The <span class="font-semibold" x-text="lostSummary().plan_switches"></span> marked
                        <span class="font-semibold text-sky-700">Plan switch</span> restarted within 14 days.
                        The churn total excludes these subscriptions.
                    </span>
                </p>
            </div>
            <a :href="lostExportHref()"
               class="no-print shrink-0 inline-flex items-center gap-1.5 rounded-ui-control border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-ui-secondary transition hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                Export CSV
            </a>
        </div>

        <p x-show="lost.loading" x-cloak class="p-5 text-sm text-ui-muted">Loading…</p>
        <p x-show="lost.error" x-cloak class="m-5 rounded-ui-control bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="lost.error"></p>

        <template x-if="!lost.loading && !lost.error">
            <div>
                {{-- Win-back: how much of this "churn" walked back through the
                     door under the same email. --}}
                <div x-show="lostSummary().identifiable > 0" x-cloak
                     class="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-slate-100 bg-slate-50/60 px-5 py-3 text-xs text-ui-secondary">
                    <span>
                        <span class="text-base font-semibold text-emerald-700" x-text="lostSummary().resubscribed"></span>
                        of <span class="font-semibold" x-text="lostSummary().identifiable"></span>
                        resubscribed with the same email
                        (<span class="font-semibold" x-text="`${lostSummary().rate}%`"></span>)
                    </span>
                    <span x-show="lostSummary().median_days_to_return !== null">
                        median gap <span class="font-semibold text-ui-body" x-text="`${lostSummary().median_days_to_return}d`"></span>
                    </span>
                    <span x-show="lostSummary().still_active > 0">
                        <span class="font-semibold text-ui-body" x-text="lostSummary().still_active"></span> still active today
                    </span>
                    <span x-show="lostSummary().same_day_switches > 0" class="text-sky-700">
                        <span class="font-semibold" x-text="lostSummary().same_day_switches"></span> restarted the same day
                        (plan switches, not true churn)
                    </span>
                    <span x-show="lostSummary().unidentifiable > 0" class="text-ui-muted">
                        <span class="font-semibold" x-text="lostSummary().unidentifiable"></span> with no email on record,
                        held out of the rate
                    </span>
                </div>

                {{-- What the churn cost, rather than how many people it was. Two
                     leavers at different price points are not the same loss. --}}
                <div class="flex flex-wrap items-center gap-x-8 gap-y-2 border-b border-slate-100 px-5 py-3 text-xs text-ui-secondary">
                    <span>
                        Recurring revenue lost
                        <span class="ml-1 text-base font-semibold text-rose-600" x-text="money(lostSummary().recurring_lost)"></span>
                        <span class="ml-1 text-ui-muted">per cycle</span>
                    </span>
                    <span x-show="lostSummary().recurring_recovered > 0">
                        recovered by still-active win-backs
                        <span class="font-semibold text-emerald-700" x-text="money(lostSummary().recurring_recovered)"></span>
                    </span>
                    <span>
                        lifetime spend of these customers
                        <span class="font-semibold text-ui-body" x-text="money(lostSummary().lifetime_spend_lost)"></span>
                    </span>
                </div>

                @include('dashboard.partials.lost-records')
                {{-- Never let a capped list read as the whole story. --}}
                <p x-show="lost.returned < lost.total" x-cloak
                   class="border-t border-slate-100 bg-amber-50 px-5 py-2.5 text-xs text-amber-800">
                    Showing the first <span class="font-semibold" x-text="lost.returned"></span> of
                    <span class="font-semibold" x-text="lost.total"></span>. Export the CSV for the full list.
                </p>
            </div>
        </template>
    </div>

    {{-- ============ Trial pack subscribers ============ --}}
        </section>
        <section id="trial-packs" data-section="trial-packs" class="workspace-tab-panel page-anchor" tabindex="0"
                 role="tabpanel" aria-labelledby="subscribers-tab-trial-packs" :hidden="activeTab !== 'trial-packs'">
            <h2 class="mb-3">Trial Pack Subscribers</h2>
    @if ($trialAvailable)
        <p x-show="trials.error" x-cloak class="mb-3 text-xs text-rose-600" x-text="trials.error"></p>
        <div class="trial-metrics">
            @include('dashboard.partials.trial-tile', ['label' => 'Started on a trial',
                'value' => 'trials.started.total',
                'sub' => "`\${trials.sold.orders} trial packs sold · \${money(trials.sold.revenue)}`",
                'help' => 'Subscriptions started in the period whose first order was a trial pack.'])
            @include('dashboard.partials.trial-tile', ['label' => 'Paid a renewal',
                'value' => 'trials.started.converted', 'tone' => 'text-emerald-700',
                'sub' => "trials.started.conversion_rate === null ? 'none decided yet' : `\${trials.started.conversion_rate}% of decided trials`",
                'help' => 'Paid at least one full-price renewal after the trial pack.'])
            @include('dashboard.partials.trial-tile', ['label' => 'Awaiting 1st renewal',
                'value' => 'trials.started.awaiting', 'tone' => 'text-amber-700',
                'sub' => "'still on the trial, not yet decided'",
                'help' => 'Still running, no full-price renewal paid yet.'])
            @include('dashboard.partials.trial-tile', ['label' => 'Cancelled before paying',
                'value' => 'trials.started.cancelled_before_paying', 'tone' => 'text-rose-700',
                'sub' => "'left after the trial, never paid full price'",
                'help' => 'Cancelled, expired or pending-cancel without ever paying a full-price renewal.'])
            @include('dashboard.partials.trial-tile', ['label' => 'Active from trials',
                'value' => 'trials.book.subscribers_active',
                'sub' => "`\${money(trials.book.mrr)} MRR · churn \${trials.book.churn_rate === null ? '—' : trials.book.churn_rate + '%'}`",
                'help' => 'All subscribers who started on a trial pack (any period) active at the period end, with their MRR and Real churn.'])
        </div>

        <div class="mt-(--ui-gap-layout) overflow-hidden rounded-ui-card border border-slate-200/70 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                <div>
                    <h3 class="text-sm font-semibold text-ui-body">Trial subscriptions started in <span x-text="periodLabel"></span></h3>
                    <p class="text-xs text-ui-muted">newest first</p>
                </div>
                <div class="insight-switch" role="group" aria-label="Trial subscription status">
                    @foreach (['all' => 'All', 'converted' => 'Paid', 'awaiting' => 'Awaiting', 'cancelled_before_paying' => 'Cancelled'] as $f => $fl)
                        <button type="button" @click="trials.filter = '{{ $f }}'; trials.shown = 25"
                                :aria-pressed="trials.filter === '{{ $f }}'">{{ $fl }}</button>
                    @endforeach
                </div>
            </div>
            @include('dashboard.partials.trial-records')
            <div x-show="trialRows().length > trials.shown" x-cloak class="border-t border-slate-100 px-5 py-2.5 text-center">
                <button type="button" @click="trials.shown += 25" class="text-xs font-semibold text-ui-muted hover:text-ui-body">Show more</button>
            </div>
            {{-- Never let a capped list read as the whole story. --}}
            <p x-show="trials.rows.length < trials.started.total" x-cloak
               class="border-t border-slate-100 bg-amber-50 px-5 py-2.5 text-xs text-amber-800">
                Listing the newest <span class="font-semibold" x-text="trials.rows.length"></span> of
                <span class="font-semibold" x-text="trials.started.total"></span>; the counts above cover them all.
            </p>
        </div>
    @else
        <p class="text-xs text-ui-muted">No trial pack orders yet. They appear here once WooCommerce marks a completed order with the <span class="font-mono">trial_pack</span> field and the sync has picked it up.</p>
    @endif
        </section>
    </div>
    </div>

    {{-- =================== RETENTION =================== --}}
    {{-- Kept apart from Subscribers on purpose. That view answers "who is on
         the book"; this one answers "how fast is it leaking, and why" --
         rates, tenure at churn, and the month-by-month history. --}}
    <div data-workspace-view="retention" :hidden="view !== 'retention'" x-cloak x-data="workspaceTabs('retention-trends')">
    {{-- ============ Retention & churn ============ --}}
    @include('dashboard.partials.section-heading', ['title' => 'Retention & Churn', 'id' => 'retention'])
    <div class="metric-grid">
        @foreach ($retentionCards as $key => $c)
            @include('dashboard.partials.card', ['key' => $key, 'm' => $c])
        @endforeach
    </div>

    <div class="mt-(--ui-gap-layout) supporting-grid">
        @foreach ($retentionChips as $key => $c)
            @include('dashboard.partials.stat-chip', ['key' => $key, 'm' => $c])
        @endforeach
    </div>

    <div class="insight-panel record-browser mt-(--ui-gap-layout)">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'retention',
            'tablistLabel' => 'Retention insights',
            'tabs' => [
                'retention-trends' => ['Trends and tenure'],
                'cancellation-reasons' => ['Cancellation feedback'],
                'subscriber-history' => ['Monthly history'],
            ],
        ])
        <section id="retention-trends" role="tabpanel" aria-labelledby="retention-tab-retention-trends" tabindex="0"
                 class="workspace-tab-panel" :hidden="activeTab !== 'retention-trends'"
                 x-effect="if (view === 'retention' && activeTab === 'retention-trends' && churn.rows.length) $nextTick(() => { renderChurnRateChart(); renderNrrChart() })">
    {{-- The one caption worth keeping visible: it makes the headline checkable. --}}
    <p class="mt-3 text-xs text-ui-muted">
        Churn · Real = <span class="font-semibold text-ui-body" x-text="value('churned_net_of_failed')"></span> real losses
        (<span x-text="value('churned_in_period')"></span> lost, less
        <span x-text="value('failed_signups')"></span> that never paid)
        ÷ <span class="font-semibold text-ui-body" x-text="value('churn_base')"></span>
        (<span x-text="value('active_at_period_start')"></span> active when
        <span class="font-semibold text-ui-secondary" x-text="periodLabel"></span> opened
        + <span x-text="value('new_subscribers')"></span> who joined during it).
        <span x-show="(metrics.plan_switches_in_period ?? 0) > 0" x-cloak>
            <span x-text="value('plan_switches_in_period')"></span> more ended but started a new subscription within 14 days:
            plan switches, not churn.
        </span>
    </p>

    @include('dashboard.partials.retention-trends')
    @include('dashboard.partials.tenure-distribution')
        </section>

    {{-- The cancellation form (07-export-cancellation-form.sql): why people
         cancelled in this period, and what the retention discount did. --}}
    <div id="cancellation-reasons" data-section="cancellation-reasons" role="tabpanel" aria-labelledby="retention-tab-cancellation-reasons" tabindex="0" class="workspace-tab-panel premium-module page-anchor print-block" :hidden="activeTab !== 'cancellation-reasons'" x-insight-motion>
        <div class="premium-heading">
            <div>
                <h3>Cancellation reasons</h3>
                <p>Survey responses in <span x-text="periodLabel || 'the selected period'"></span>.</p>
            </div>
            <div class="no-print flex flex-wrap gap-2">
                <button type="button" @click="toggleCancelReason('all')" x-show="cs().rows.length"
                        class="inline-flex items-center rounded-ui-control border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-ui-secondary transition hover:bg-slate-50"
                        x-text="cancelSurvey.open && cancelSurvey.filter === 'all' ? 'Hide list' : `View all ${cs().rows.length}`"></button>
                <a :href="cancelSurveyExportHref()" x-show="cs().rows.length"
                   class="inline-flex items-center gap-1.5 rounded-ui-control border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-ui-secondary transition hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    Export CSV
                </a>
            </div>
        </div>

        <p x-show="cancelSurvey.loading && !cancelSurvey.loaded" x-cloak class="px-5 pb-5 text-sm text-ui-muted">Loading…</p>
        <p x-show="cancelSurvey.error" x-cloak class="mx-5 mb-5 rounded-ui-control bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="cancelSurvey.error"></p>
        <div x-show="cancelSurvey.loaded && !cs().rows.length && !cancelSurvey.error" x-cloak class="premium-empty-survey">
            <span class="premium-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-6 3V6a2 2 0 0 1 2-2Z"/><path d="M8 9h8m-8 4h5"/></svg>
            </span>
            <div>
                <p class="font-semibold text-ui-heading">No cancellation responses for this period</p>
                <p x-show="cs().synced" class="mt-1 text-sm text-ui-secondary">Answers sync from the store with WooCommerce. Nobody used the cancellation form in this period.</p>
                <p x-show="!cs().synced" class="mt-1 text-sm text-ui-secondary">Upload a cancellation-form CSV to see reasons and retention offers here.</p>
            </div>
            <a x-show="!cs().synced" href="{{ route('uploads.index') }}" class="workspace-link no-print premium-action">Upload CSV <span aria-hidden="true">&#8599;&#65038;</span></a>
        </div>

        <div x-show="cs().rows.length" x-cloak class="mt-(--ui-gap-layout) grid grid-cols-1 gap-(--ui-gap-layout) lg:grid-cols-5">
            {{-- Reasons --}}
            <div class="lg:col-span-3">
                <p class="ui-eyebrow mb-2">
                    Why they cancelled <span x-text="`· ${cs().surveys} forms`"></span>
                </p>
                <div class="space-y-1.5">
                    <template x-for="r in cs().reasons" :key="r.reason ?? 'none'">
                        <button type="button" @click="toggleCancelReason(r.reason)"
                                class="group block w-full rounded-ui-control px-2 py-1 text-left transition hover:bg-slate-50"
                                :aria-pressed="cancelSurvey.open && cancelSurvey.filter === r.reason"
                                :class="cancelSurvey.open && cancelSurvey.filter === r.reason ? 'bg-rose-50' : ''">
                            <div class="flex items-baseline justify-between gap-3 text-xs">
                                <span class="font-medium text-ui-body" x-text="r.label"></span>
                                <span class="tabular-nums text-ui-muted"><span class="font-semibold text-ui-body" x-text="r.count"></span> · <span x-text="`${r.share}%`"></span></span>
                            </div>
                            <div class="premium-track mt-2" aria-hidden="true">
                                <div class="premium-fill" :style="{ width: r.share + '%' }"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Retention offer + how they felt --}}
            <div class="space-y-3 lg:col-span-2">
                <button type="button" @click="toggleCancelReason('retention')"
                        class="block w-full rounded-ui-row border border-emerald-200/70 bg-emerald-50/50 p-4 text-left transition hover:border-emerald-300"
                        :class="cancelSurvey.open && cancelSurvey.filter === 'retention' ? 'ring-2 ring-emerald-500' : ''">
                    <p class="text-xs font-medium text-emerald-700">Retention discount</p>
                    <p class="mt-1 text-sm text-ui-body">
                        <span class="text-2xl font-semibold text-emerald-700" x-text="cs().retention.accepted ?? 0"></span>
                        accepted · <span class="font-semibold" x-text="cs().retention.declined ?? 0"></span> declined
                    </p>
                    <p class="mt-1 text-xs text-ui-secondary">
                        <span class="font-semibold" x-text="cs().retention.spent ?? 0"></span> used it on a paid renewal ·
                        <span class="font-semibold" x-text="cs().retention.stayed ?? 0"></span> still subscribed ·
                        <span class="font-semibold" x-text="cs().retention.cancelled_anyway ?? 0"></span> cancelled anyway
                    </p>
                    <p x-show="cs().offers_without_survey > 0" class="mt-1 text-xs text-ui-muted"
                       x-text="`incl. ${cs().offers_without_survey} who accepted with no form on record`"></p>
                </button>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-ui-row border border-slate-200/70 p-3">
                        <p class="ui-eyebrow mb-1.5">Satisfaction</p>
                        <template x-for="[k, v] in Object.entries(cs().satisfaction ?? {})" :key="k">
                            <div class="flex justify-between gap-2" x-show="v > 0">
                                <span class="text-ui-secondary" x-text="pretty(k)"></span><span class="font-semibold tabular-nums text-ui-body" x-text="v"></span>
                            </div>
                        </template>
                    </div>
                    <div class="rounded-ui-row border border-slate-200/70 p-3">
                        <p class="ui-eyebrow mb-1.5">Would return</p>
                        <template x-for="[k, v] in Object.entries(cs().would_return ?? {})" :key="k">
                            <div class="flex justify-between gap-2" x-show="v > 0">
                                <span class="text-ui-secondary" x-text="pretty(k)"></span><span class="font-semibold tabular-nums text-ui-body" x-text="v"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        @include('dashboard.partials.cancellation-records')
    </div>

    {{-- Month-by-month subscriber history --}}
    <section id="subscriber-history" class="workspace-tab-panel" role="tabpanel" aria-labelledby="retention-tab-subscriber-history" tabindex="0" :hidden="activeTab !== 'subscriber-history'">
        <p class="insight-empty" x-show="!churn.rows.length">No monthly history is available for this period.</p>
        <div class="print-block overflow-hidden rounded-ui-card border border-slate-200/70 bg-white" x-show="churn.rows.length" x-cloak>
        <div class="border-b border-slate-100 p-5">
            <h3 class="text-sm font-semibold text-ui-body">
                Subscriber History <span class="font-medium text-ui-muted">· 12 months to <span x-text="historyEndLabel()"></span></span>
            </h3>
            <p class="mt-1 text-xs text-ui-muted">
                Each month is counted from the sign-up and end dates of every subscription, so a closed month never
                changes. Somebody who was subscribed in March and cancels in June stays in March's count — only June's
                row moves.
            </p>
            <template x-if="churn.coverage !== null && churn.coverage < 100">
                <p class="mt-2 rounded-ui-control bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    <span class="font-semibold" x-text="`${churn.coverage}%`"></span> of ended subscriptions carry a real
                    end date from the CSV. For the rest the last linked order is used as the end date, which can place a
                    cancellation slightly early. Include an <code class="font-mono">ended_at</code> (or
                    <code class="font-mono">date_cancelled_gmt</code>) column in the export to make this exact.
                </p>
            </template>
        </div>
        @include('dashboard.partials.history-records')
        </div>
    </section>
    </div>
    </div>

    {{-- =================== ACQUISITION =================== --}}
    <div data-workspace-view="acquisition" :hidden="view !== 'acquisition'" x-cloak
         class="insight-panel record-browser" x-data="workspaceTabs('acquisition')">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'acquisition',
            'tablistLabel' => 'Acquisition insights',
            'countLoading' => 'renewals.loading',
            'tabs' => [
                'acquisition' => ['Performance'],
                'renewal-pipeline' => ['Upcoming renewals', 'renewals.total'],
                'failed-renewals' => ['Failed first renewals', 'renewals.failed.total'],
            ],
        ])
        @include('dashboard.partials.acquisition-ranking')
        @include('dashboard.partials.renewal-pipeline')
        @include('dashboard.partials.failed-renewals')
    </div>

    {{-- =================== CUSTOMERS =================== --}}
    <div data-workspace-view="customers" x-show="view === 'customers'" x-cloak class="customer-workspace" x-data="workspaceTabs('ranking')">
        <section id="customers" data-section="customers" class="page-anchor print-block" aria-label="Customer metrics">
            <h2 class="hidden print:block mb-2 font-semibold">Customers <span x-text="periodLabel ? '· ' + periodLabel : ''"></span></h2>
            <div class="metric-grid customer-metrics">
                @foreach ($customerCards as $key => $c)
                    @include('dashboard.partials.card', ['key' => $key, 'm' => $c])
                @endforeach
            </div>
        </section>

        <div class="insight-panel record-browser">
            @include('dashboard.partials.workspace-tabs', [
                'tabPrefix' => 'customer',
                'tablistLabel' => 'Customer insights',
                'tabs' => [
                    'ranking' => ['Top customers'],
                    'audiences' => ['Campaign lists'],
                    'upsell' => ['Conversions'],
                ],
            ])
            @include('dashboard.partials.customer-ranking')
            @include('dashboard.partials.campaign-audiences')
            @include('dashboard.partials.customer-conversions')
        </div>
    </div>

    @include('dashboard.partials.revenue')

    {{-- =================== COHORTS =================== --}}
    <div data-workspace-view="cohorts" :hidden="view !== 'cohorts'" x-cloak class="insight-panel record-browser"
         x-data="workspaceTabs('cohort-engagement')">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'cohorts',
            'tablistLabel' => 'Cohort insights',
            'tabs' => [
                'cohort-engagement' => ['Survival and activity'],
                'cohort-value' => ['Lifetime value'],
            ],
        ])
        <section id="cohort-engagement" class="workspace-tab-panel" role="tabpanel"
                 aria-labelledby="cohorts-tab-cohort-engagement" tabindex="0" :hidden="activeTab !== 'cohort-engagement'">
            <p class="insight-empty" x-show="cohortsLoading" role="status">Loading cohort heatmap&hellip;</p>
            <div class="insight-empty" x-show="cohortsError && !cohortsLoading">
                The cohort heatmap could not be loaded.
                <button type="button" class="workspace-link ml-2" @click="fetchCohorts()">Retry</button>
            </div>
            <p class="insight-empty" x-show="!cohortsLoading && !cohortsError && !cohorts.rows.length">No subscription cohorts to show for this period.</p>
            @include('dashboard.partials.cohort-heatmap')
        </section>
        <section id="cohort-value" class="workspace-tab-panel" role="tabpanel"
                 aria-labelledby="cohorts-tab-cohort-value" tabindex="0" :hidden="activeTab !== 'cohort-value'">
            <p class="insight-empty" x-show="cohortValueLoading" role="status">Loading cohort lifetime value&hellip;</p>
            <div class="insight-empty" x-show="cohortValueError && !cohortValueLoading">
                Cohort lifetime value could not be loaded.
                <button type="button" class="workspace-link ml-2" @click="fetchCohortValue()">Retry</button>
            </div>
            <p class="insight-empty" x-show="!cohortValueLoading && !cohortValueError && !cohortValue.rows.length">No lifetime value data for this period.</p>
            @include('dashboard.partials.cohort-value-ranking')
        </section>
    </div>
    @include('dashboard.partials.email')
</div>

@endif
@include('dashboard.partials.google-marketing')
@endsection
