<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Report — Hurayra Pet Foods — {{ $period->label }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}">
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        @media print { .no-print { display: none !important; } body { background: #fff; } }
    </style>
</head>
@php
    $gbp = fn ($v) => '£'.number_format((float) $v, 2);
    $subscriptionRows = [
        ['New Subscribers', $m['new_subscribers']],
        ['Active Subscribers', $m['subscribers_active']],
        ['Awaiting Payment', $m['awaiting_payment'] ?? 0],
        ['Pending Cancellation', $m['pending_cancellation']],
        ['On Hold', $m['on_hold']],
        ['On Hold · Paused Manually', $m['on_hold_manual'] ?? 0],
        ['On Hold · Payment Pending', $m['on_hold_payment_due'] ?? 0],
        ['Cancelled · No Purchase', $m['cancelled_without_purchase']],
        ['Cancelled · Purchased', $m['cancelled_with_purchase']],
    ];
    $pct = fn ($v) => $v === null ? '—' : $v.'%';
    // Real churn leads, as on the dashboard: leavers who had paid at least
    // once. Gross (including never-paid sign-ups) is shown below, labelled.
    $retentionRows = [
        ['Monthly Churn Rate', $pct($m['monthly_churn_rate_net'] ?? null)],
        ['Subscribers Lost', number_format($m['churned_net_of_failed'] ?? 0)],
        ['Active at Period Start', number_format($m['active_at_period_start'] ?? 0)],
        ['Churn Base (active at start + new)', number_format($m['churn_base'] ?? 0)],
        ['Renewal Success', $pct($m['renewal_success_rate'] ?? null)],
    ];
    $orderRows = [
        ['One-time Purchase', $m['one_time_purchase']],
        ['Subscription Purchases', $m['subscription_purchases']],
        ['Renewal Purchases', $m['renewal_purchases']],
        ['Completed', $m['completed']],
        ['Not Paid', $m['new_not_completed']],
    ];
@endphp
<body class="h-full text-slate-800 antialiased">

    {{-- Toolbar (screen only) --}}
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-6">
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Back to dashboard</a>
            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500">Print / Save as PDF</button>
        </div>
    </div>

    <main class="client-report-sheet mx-3 my-4 max-w-4xl rounded-3xl border border-slate-200 bg-white p-4 shadow-sm sm:mx-6 sm:my-6 sm:p-8 lg:mx-auto print:m-0 print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">

        {{-- Header --}}
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-5">
            <div class="workspace-brand">
                <img src="{{ asset('assets/img/favicon.svg') }}" width="48" height="48" alt="" class="workspace-brand-mark">
                <div>
                    <p class="workspace-brand-name">Hurayra Pet Foods</p>
                    <h1 class="text-2xl font-semibold tracking-tight text-ui-heading">Client report</h1>
                </div>
            </div>
            <div class="text-sm sm:text-right print:text-right">
                <p class="font-semibold text-slate-800">{{ $period->label }}</p>
                @if ($orderType)
                    <p class="text-xs font-semibold text-amber-700">{{ $orderType === 'trial' ? 'Trial packs only' : 'Normal orders only (trial packs excluded)' }}</p>
                @endif
                <p class="text-slate-400">Generated {{ \App\Support\Clock::now()->format('j M Y') }}</p>
            </div>
        </div>

        {{-- Key figures --}}
        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4 print:grid-cols-4">
            @php $keyFigures = [['Total Revenue', $gbp($m['total_revenue'])], ['Active Subscribers', number_format($m['subscribers_active'])], ['New Subscribers', number_format($m['new_subscribers'])], ['Completed Orders', number_format($m['completed'])]]; @endphp
            @foreach ($keyFigures as $kf)
                <div class="rounded-xl bg-linear-to-br from-indigo-600 to-violet-700 p-4 text-white">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-indigo-200">{{ $kf[0] }}</p>
                    <p class="mt-1 wrap-break-word text-xl font-bold tabular-nums">{{ $kf[1] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Subscriptions --}}
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Subscriptions</h2>
        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
            @foreach ($subscriptionRows as $row)
                <div class="rounded-xl border border-slate-200 p-3">
                    <p class="text-[12px] font-medium text-slate-500">{{ $row[0] }}</p>
                    <p class="mt-0.5 text-2xl font-bold text-slate-900">{{ number_format($row[1]) }}</p>
                </div>
            @endforeach
        </div>

        <p class="mb-6 text-[11px] text-slate-400">
            Active Subscribers counts status <span class="font-mono">active</span> as of
            {{ \Carbon\CarbonImmutable::parse($m['snapshot_at'])->format('j M Y, H:i') }} UK time{{ ($m['snapshot_capped'] ?? false) ? ' (the latest data; the period runs on past it)' : '' }}.
            Subscriptions on hold by that date and Pending
            Cancellation are not included; one that went on hold later still counts here.
        </p>

        {{-- Retention & churn --}}
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Retention &amp; Churn</h2>
        <div class="mb-2 grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
            @foreach ($retentionRows as $row)
                <div class="rounded-xl border border-slate-200 p-3">
                    <p class="text-[12px] font-medium text-slate-500">{{ $row[0] }}</p>
                    <p class="mt-0.5 text-2xl font-bold text-slate-900">{{ $row[1] }}</p>
                </div>
            @endforeach
        </div>
        <p class="mb-1 text-[11px] text-slate-400">
            Churn counts subscribers who had paid at least once and left in the period:
            {{ number_format($m['churned_in_period'] ?? 0) }} ended in total ({{ $pct($m['monthly_churn_rate'] ?? null) }} gross),
            of which {{ number_format($m['failed_signups'] ?? 0) }} never paid.
            @if (($m['plan_switches_in_period'] ?? 0) > 0)
                {{ number_format($m['plan_switches_in_period']) }} more restarted within {{ \App\Services\MetricsService::PLAN_SWITCH_DAYS }} days and are not counted as churn.
            @endif
        </p>
        <p class="mb-4 text-[11px] text-slate-400">
            Subscriber counts are taken from each subscription's sign-up and end dates, so a closed month keeps the
            figure it had at the time — a later cancellation does not remove anyone from it.
        </p>

        {{-- Tenure at churn: the leavers above, split by how long they lasted. --}}
        @php $tenure = $m['tenure_at_churn'] ?? null; @endphp
        @if ($tenure && $tenure['total'] > 0)
            <div class="mb-6 rounded-xl border border-slate-200 p-4">
                <div class="mb-3 flex items-baseline justify-between">
                    <h3 class="text-[12px] font-bold text-slate-600">Tenure at churn</h3>
                    <p class="text-[11px] text-slate-500">
                        Median <span class="font-bold text-slate-900">{{ $tenure['median_days'] }} days</span>
                    </p>
                </div>
                @php $peak = max(array_column($tenure['buckets'], 'count')); @endphp
                @foreach ($tenure['buckets'] as $bucket)
                    <div class="mb-1.5 flex items-center gap-3">
                        <span class="w-20 shrink-0 text-[11px] text-slate-500">{{ $bucket['label'] }}</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <span class="block h-full rounded-full bg-rose-400"
                                  style="width: {{ $peak > 0 ? round($bucket['count'] / $peak * 100, 1) : 0 }}%"></span>
                        </span>
                        <span class="w-6 shrink-0 text-right text-xs font-bold text-slate-900">{{ $bucket['count'] }}</span>
                        <span class="w-10 shrink-0 text-right text-[11px] text-slate-400">{{ $bucket['pct'] }}%</span>
                    </div>
                @endforeach
                <p class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-400">
                    How long the {{ number_format($tenure['total']) }} subscribers lost this period had been subscribed,
                    measured from sign-up to their end date.
                </p>
            </div>
        @endif

        {{-- Orders --}}
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Orders</h2>
        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 print:grid-cols-3">
            @foreach ($orderRows as $row)
                <div class="rounded-xl border border-slate-200 p-3">
                    <p class="text-[12px] font-medium text-slate-500">{{ $row[0] }}</p>
                    <p class="mt-0.5 text-2xl font-bold text-slate-900">{{ number_format($row[1]) }}</p>
                </div>
            @endforeach
        </div>

        {{-- Not paid breakdown --}}
        <h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">“Not paid” breakdown</h2>
        <div class="rounded-xl border border-slate-200 p-4">
            <div class="flex flex-wrap gap-2">
                @foreach (($m['not_completed_breakdown'] ?? []) as $status => $count)
                    <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm">
                        <span class="capitalize text-slate-600">{{ $status }}</span>
                        <span class="rounded bg-white px-2 py-0.5 text-xs font-bold text-slate-900">{{ number_format($count) }}</span>
                    </span>
                @endforeach
            </div>
            <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-500">
                Standard total (≠ completed): <span class="font-bold text-slate-700">{{ number_format($m['new_not_completed_standard']) }}</span>
                <span class="mx-1.5 text-slate-300">|</span>
                Strict total (pending + processing): <span class="font-bold text-slate-700">{{ number_format($m['new_not_completed_strict']) }}</span>
            </p>
        </div>

        {{-- Twelve months behind the period's cards. A client reading one
             month in isolation cannot tell a bad month from a trend, and the
             cards above are one month by construction. --}}
        @php
            // Never a month that has not finished: a partial August read as a
            // finished one is the easiest way to report a collapse that did
            // not happen — and this page is the one that leaves the building.
            $historyRows = collect($history ?? [])->reject(fn ($r) => $r['partial'])->values();
        @endphp
        @if ($historyRows->isNotEmpty())
            <h2 id="report-history" class="mb-2 mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">The last 12 months</h2>
            <div role="region" aria-labelledby="report-history" tabindex="0" class="overflow-x-auto print:overflow-visible">
                <table class="w-full min-w-[28rem] border-collapse text-[11px] print:min-w-0">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-slate-500">
                            <th class="py-1.5 font-semibold">Month</th>
                            <th class="py-1.5 text-right font-semibold">New</th>
                            <th class="py-1.5 text-right font-semibold">Lost</th>
                            <th class="py-1.5 text-right font-semibold">Subscribers</th>
                            <th class="py-1.5 text-right font-semibold">Churn</th>
                            <th class="py-1.5 text-right font-semibold">NRR</th>
                            <th class="py-1.5 text-right font-semibold">MRR</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($historyRows as $row)
                            <tr class="border-b border-slate-100">
                                <td class="py-1.5 font-medium text-slate-700">
                                    {{ \Carbon\CarbonImmutable::parse($row['month'].'-01')->format('M Y') }}
                                </td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">{{ number_format($row['new']) }}</td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">{{ number_format($row['churned']) }}</td>
                                <td class="py-1.5 text-right font-semibold tabular-nums text-slate-900">{{ number_format($row['active_end']) }}</td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">{{ $pct($row['churn_net'] ?? null) }}</td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">{{ $pct($row['nrr'] ?? null) }}</td>
                                <td class="py-1.5 text-right tabular-nums text-slate-600">
                                    {{ $row['mrr'] === null ? '—' : $gbp($row['mrr']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-[11px] text-slate-400">
                Churn excludes sign-ups that never completed an order. NRR is what the opening book was still billing at
                the month's end, so above 100% the existing subscribers grew without any new ones. The month in progress
                is left out rather than shown part-counted.
            </p>
        @endif

        <p class="mt-8 text-center text-[11px] text-slate-400">Hurayra Pet Foods Analytics · {{ $period->label }} · generated {{ \App\Support\Clock::now()->format('j M Y, H:i') }} UK time</p>
    </main>

</body>
</html>
