<?php

namespace App\Services;

use App\Models\Record;
use App\Support\Clock;
use App\Support\OrderType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Trial packs for a period: what sold, who it brought in, and how many of
 * those went on to pay a full-price renewal.
 *
 * A trial pack order is one WooCommerce flagged `trial_pack` (see
 * {@see OrderType}). A trial subscription is one whose parent order was a
 * trial pack. The figures about the trial-started book as a whole (active,
 * MRR, churn) come from {@see MetricsService} narrowed to trial, so they mean
 * exactly what the same cards mean everywhere else on the dashboard.
 */
class TrialPackService
{
    /** Statuses that mean the subscriber is leaving or has left. */
    private const LEAVING = ['cancelled', 'expired', 'pending-cancel'];

    public function __construct(private readonly MetricsService $metrics) {}

    /**
     * @return array{
     *   available: bool,
     *   sold: array{orders:int, revenue:float, with_subscription:int, one_off:int},
     *   started: array{total:int, converted:int, awaiting:int, cancelled_before_paying:int, conversion_rate:?float},
     *   converted_in_period: int,
     *   book: array{new_subscribers:int, subscribers_active:int, paying_subscribers:int, mrr:float, churned:int, churn_rate:?float},
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function forPeriod(CarbonImmutable $start, CarbonImmutable $end, int $limit = 200): array
    {
        $startS = Clock::gmt($start);
        $endS = Clock::gmt($end);

        $trial = fn (string $alias = 'records') => OrderType::table(OrderType::TRIAL, $alias);

        // ---- Trial pack orders sold in the period ----
        // In the trial view a parent or one-off order IS the trial pack (its
        // renewals are the full-price orders that follow).
        $sold = $trial()
            ->where('record_type', 'shop_order')
            ->whereIn('status', Record::PAID_STATUSES)
            ->where(fn (Builder $q) => $q->where('order_relationship', 'parent')->orWhereNull('subscription_id'))
            ->where('date_created_gmt', '>=', $startS)
            ->where('date_created_gmt', '<', $endS)
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total_amount), 0) as revenue,'
                .' SUM(CASE WHEN subscription_id IS NOT NULL THEN 1 ELSE 0 END) as with_sub')
            ->first();

        // ---- Trial subscriptions that started in the period ----
        $subs = $trial()
            ->where('record_type', 'shop_subscription')
            ->where('date_created_gmt', '>=', $startS)
            ->where('date_created_gmt', '<', $endS)
            ->orderByDesc('date_created_gmt')
            ->get(['id', 'status', 'date_created_gmt', 'ended_at', 'billing_email', 'customer_id']);

        $ids = $subs->pluck('id')->all();
        $trialOrders = [];
        $renewals = [];

        foreach (array_chunk($ids, 1000) as $chunk) {
            foreach ($trial()->where('record_type', 'shop_order')->whereIn('subscription_id', $chunk)
                ->where('order_relationship', 'parent')
                ->get(['subscription_id', 'total_amount', 'date_created_gmt']) as $o) {
                $trialOrders[(int) $o->subscription_id] ??= $o;
            }

            foreach ($trial()->where('record_type', 'shop_order')->whereIn('subscription_id', $chunk)
                ->where('order_relationship', 'renewal')
                ->whereIn('status', Record::PAID_STATUSES)
                ->groupBy('subscription_id')
                ->selectRaw('subscription_id, COUNT(*) as n, SUM(total_amount) as spend, MIN(date_created_gmt) as first_at')
                ->get() as $r) {
                $renewals[(int) $r->subscription_id] = $r;
            }
        }

        $converted = $awaiting = $cancelledBefore = 0;
        $rows = [];

        foreach ($subs as $s) {
            $r = $renewals[(int) $s->id] ?? null;
            $outcome = match (true) {
                $r !== null => 'converted',
                in_array($s->status, self::LEAVING, true) => 'cancelled_before_paying',
                default => 'awaiting',
            };

            match ($outcome) {
                'converted' => $converted++,
                'cancelled_before_paying' => $cancelledBefore++,
                default => $awaiting++,
            };

            if (count($rows) < $limit) {
                $o = $trialOrders[(int) $s->id] ?? null;
                $rows[] = [
                    'id' => (int) $s->id,
                    'customer' => $s->billing_email,
                    'started_at' => $s->date_created_gmt,
                    'trial_price' => $o === null ? null : round((float) $o->total_amount, 2),
                    'status' => $s->status,
                    'renewals_paid' => $r === null ? 0 : (int) $r->n,
                    'renewal_spend' => $r === null ? 0.0 : round((float) $r->spend, 2),
                    'first_renewal_at' => $r?->first_at,
                    'outcome' => $outcome,
                ];
            }
        }

        // Of the trials that have been decided either way. The ones still
        // waiting for their first renewal would only drag a recent period's
        // rate down for not having had the time yet.
        $decided = $converted + $cancelledBefore;

        // ---- Trials (from any period) whose first full-price payment fell in this one ----
        $convertedInPeriod = DB::query()
            ->fromSub(
                $trial()->where('record_type', 'shop_order')
                    ->where('order_relationship', 'renewal')
                    ->whereIn('status', Record::PAID_STATUSES)
                    ->whereNotNull('subscription_id')
                    ->groupBy('subscription_id')
                    ->selectRaw('subscription_id, MIN(date_created_gmt) as first_at'),
                'firsts',
            )
            ->where('first_at', '>=', $startS)
            ->where('first_at', '<', $endS)
            ->count();

        // ---- The trial-started book, on the dashboard's own definitions ----
        $book = $this->metrics->forOrderType(OrderType::TRIAL)->compute($start, $end);

        return [
            'available' => OrderType::available(),
            'sold' => [
                'orders' => (int) ($sold->n ?? 0),
                'revenue' => round((float) ($sold->revenue ?? 0), 2),
                'with_subscription' => (int) ($sold->with_sub ?? 0),
                'one_off' => (int) ($sold->n ?? 0) - (int) ($sold->with_sub ?? 0),
            ],
            'started' => [
                'total' => $subs->count(),
                'converted' => $converted,
                'awaiting' => $awaiting,
                'cancelled_before_paying' => $cancelledBefore,
                'conversion_rate' => $decided > 0 ? round($converted / $decided * 100, 1) : null,
            ],
            'converted_in_period' => $convertedInPeriod,
            'book' => [
                'new_subscribers' => (int) ($book['new_subscribers'] ?? 0),
                'subscribers_active' => (int) ($book['subscribers_active'] ?? 0),
                'paying_subscribers' => (int) ($book['paying_subscribers'] ?? 0),
                'mrr' => (float) ($book['mrr'] ?? 0),
                'churned' => (int) ($book['churned_net_of_failed'] ?? 0),
                'churn_rate' => $book['monthly_churn_rate_net'] ?? null,
            ],
            'rows' => $rows,
        ];
    }
}
