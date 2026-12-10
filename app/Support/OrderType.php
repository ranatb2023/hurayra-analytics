<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Trial-pack vs normal orders: the dashboard's "Orders" filter.
 *
 * A trial pack order is one WooCommerce flagged with the `trial_pack` meta
 * field (`records.trial_pack`, written once the order completes), or, when
 * `metrics.trial_max_total` is set, one whose total is at or under it. The
 * split is by how the customer STARTED, not order by order:
 *
 *  - trial:  a one-off trial pack order, a subscription whose parent (first)
 *            order was a trial pack, and every order of such a subscription,
 *            renewals included;
 *  - normal: everything else.
 *
 * Splitting renewals away from their subscription would leave every
 * subscription metric (churn, LTV, retention, "has paid") reading half a
 * customer, so a trial subscription keeps its full-price renewals and the
 * two views stay internally consistent and add up to the whole.
 *
 * The filter is applied by swapping the `records` table for a derived table
 * of the same name, so the queries that read it need no other change.
 */
final class OrderType
{
    public const TRIAL = 'trial';

    public const NORMAL = 'normal';

    public const ALL = [self::TRIAL, self::NORMAL];

    /** The configured trial price limit, or null when the split is off. */
    public static function maxTotal(): ?float
    {
        $max = config('metrics.trial_max_total');

        return $max === null ? null : (float) $max;
    }

    /**
     * Whether there is a split to make: some order carries the `trial_pack`
     * flag, or a price limit is configured.
     */
    public static function available(): bool
    {
        if (self::maxTotal() !== null) {
            return true;
        }

        try {
            return DB::table('records')->where('trial_pack', true)->exists();
        } catch (QueryException) {
            // The trial_pack migration has not run yet: no split, rather than
            // taking the whole dashboard down with it.
            return false;
        }
    }

    /** A request value made safe: a known type when a split exists, else null (all orders). */
    public static function normalise(mixed $type): ?string
    {
        return in_array($type, self::ALL, true) && self::available() ? $type : null;
    }

    /** `records`, filtered to the type, under the given alias. */
    public static function table(?string $type, string $alias = 'records'): Builder
    {
        if ($type === null) {
            return DB::table($alias === 'records' ? 'records' : "records as {$alias}");
        }

        return DB::query()->fromSub(self::scoped($type), $alias);
    }

    /** Point an existing (sub)query's FROM at the filtered `records`. */
    public static function from(Builder $q, ?string $type, string $alias): Builder
    {
        return $type === null ? $q->from("records as {$alias}") : $q->fromSub(self::scoped($type), $alias);
    }

    /** Every `records` row of the type. */
    private static function scoped(string $type): Builder
    {
        $trialSubs = DB::table('records as tp')
            ->where('tp.record_type', 'shop_order')
            ->where('tp.order_relationship', 'parent')
            ->whereNotNull('tp.subscription_id')
            ->where(fn (Builder $q) => self::isTrialPack($q, 'tp.'))
            ->select('tp.subscription_id');

        // Every branch is NULL-guarded so it is plainly true or false: under
        // NOT, a NULL (`NULL IN (...)`) would drop the row from BOTH views.
        $isTrial = fn (Builder $q) => $q
            ->where(fn (Builder $s) => $s->where('record_type', 'shop_subscription')->whereIn('id', $trialSubs))
            ->orWhere(fn (Builder $o) => $o->where('record_type', 'shop_order')
                ->whereNotNull('subscription_id')
                ->whereIn('subscription_id', $trialSubs))
            ->orWhere(fn (Builder $o) => $o->where('record_type', 'shop_order')
                ->whereNull('subscription_id')
                ->where(fn (Builder $t) => self::isTrialPack($t)));

        $q = DB::table('records')->select('records.*');

        return $type === self::TRIAL ? $q->where($isTrial) : $q->whereNot($isTrial);
    }

    /**
     * The order itself is a trial pack: flagged by WooCommerce, or (with a
     * limit configured) priced at or under it. NULL-safe: `trial_pack` is
     * never null and a NULL total is excluded before it is compared.
     */
    private static function isTrialPack(Builder $q, string $prefix = ''): Builder
    {
        $q->where("{$prefix}trial_pack", true);

        if (($max = self::maxTotal()) !== null) {
            $q->orWhere(fn (Builder $p) => $p->whereNotNull("{$prefix}total_amount")
                ->where("{$prefix}total_amount", '<=', $max));
        }

        return $q;
    }
}
