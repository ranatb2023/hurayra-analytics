<?php

namespace App\Http\Controllers;

use App\Models\GoogleMarketingSnapshot;
use App\Services\GoogleMarketingSync;
use App\Services\GoogleSearchConsoleService;
use App\Support\Period;
use App\Support\PeriodResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GoogleMarketingController extends Controller
{
    public function index(Request $request, PeriodResolver $resolver): JsonResponse
    {
        $period = $resolver->resolve($request->validate([
            'granularity' => ['required', 'in:week,month,year,custom'],
            'year' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'week' => ['nullable', 'integer', 'between:1,6'],
            'from' => ['required_if:granularity,custom', 'nullable', 'date_format:Y-m-d'],
            'to' => ['required_if:granularity,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]));

        return response()->json(DB::transaction(fn () => [
            'gsc' => $this->report('gsc', $period),
            'ads' => $this->report('ads', $period),
        ]))->header('Cache-Control', 'private, no-store');
    }

    private function report(string $source, Period $period): array
    {
        $account = GoogleMarketingSync::account($source);
        if ($account === null) {
            return ['state' => 'not_configured'];
        }
        $key = hash('sha256', $account);
        $snapshot = GoogleMarketingSnapshot::where(['source' => $source, 'account_key' => $key])->first();
        if (! $snapshot?->synced_at) {
            return ['state' => $snapshot?->failed ? 'failed' : 'pending'];
        }

        // Google's rows are already bucketed by date in each account's time zone.
        $start = max($period->start->toDateString(), $snapshot->start_date);
        $end = min($period->end->subDay()->toDateString(), $snapshot->end_date);
        $overlap = $start <= $end;
        $details = $snapshot->details ?? [];
        $table = $source === 'gsc' ? 'gsc_daily_metrics' : 'google_ads_daily_campaigns';
        $rows = $overlap
            ? DB::table($table)->where('account_key', $key)->whereBetween('date', [$start, $end])->orderByDesc('date')->get()
            : collect();

        return [
            'state' => $snapshot->failed ? 'stale' : 'ok',
            'synced_at' => $snapshot->synced_at->toIso8601String(),
            'coverage' => [$snapshot->start_date, $snapshot->end_date],
            'date_range' => $overlap ? [$start, $end] : null,
        ] + ($source === 'gsc' ? $this->searchConsole($rows, $details, $overlap) : $this->ads($rows, $details, $overlap));
    }

    private function searchConsole(Collection $rows, array $details, bool $overlap): array
    {
        $impressions = (int) $rows->sum('impressions');
        $clicks = (int) $rows->sum('clicks');

        return [
            'timezone' => GoogleSearchConsoleService::TIMEZONE,
            'incomplete_from' => $details['incomplete_from'] ?? null,
            'summary' => $overlap ? [
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $impressions ? $clicks / $impressions : null,
                'position' => $impressions ? $rows->sum(fn ($row) => $row->position * $row->impressions) / $impressions : null,
            ] : null,
            'daily' => $rows->map(fn ($row) => [
                'date' => $row->date,
                'clicks' => (int) $row->clicks,
                'impressions' => (int) $row->impressions,
                'ctr' => (float) $row->ctr,
                'position' => (float) $row->position,
            ])->values(),
            'queries' => $details['queries'] ?? [],
            'pages' => $details['pages'] ?? [],
        ];
    }

    private function ads(Collection $rows, array $details, bool $overlap): array
    {
        $totals = fn (Collection $group) => [
            'cost_micros' => (int) $group->sum('cost_micros'),
            'impressions' => (int) $group->sum('impressions'),
            'clicks' => (int) $group->sum('clicks'),
            'conversions' => (float) $group->sum('conversions'),
            'conversions_value' => (float) $group->sum('conversions_value'),
        ];

        return [
            'currency' => $details['currency'],
            'timezone' => $details['timezone'],
            'summary' => $overlap ? $totals($rows) : null,
            'daily' => $rows->groupBy('date')->map(fn ($group, $date) => ['date' => $date] + $totals($group))->values(),
            'campaigns' => $rows->groupBy('campaign_id')->map(fn ($group) => [
                'id' => $group->first()->campaign_id,
                'name' => $group->first()->campaign_name,
                'status' => $group->first()->campaign_status,
            ] + $totals($group))->sortByDesc('cost_micros')->values(),
        ];
    }
}
