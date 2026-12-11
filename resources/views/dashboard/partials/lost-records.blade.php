<div class="px-5 py-4">
    <p class="insight-empty" x-show="!lost.rows.length">No ended subscriptions in this period.</p>
    <div class="insight-records">
        <template x-for="r in lost.rows" :key="r.id">
            <x-dashboard.record group="lost-records" heading="r.customer || 'Subscription #' + r.id"
                                caption="'#' + r.id + ' · Ended ' + shortDate(r.ended)">
                <x-slot:highlight>
                    <span x-show="r.plan_switch" class="insight-badge insight-badge-info">Plan switch</span>
                    <span x-show="!r.plan_switch" class="insight-value" x-text="money(r.spend)"></span>
                </x-slot:highlight>
                <dl class="insight-detail-grid">
                    <div><dt>Signed up</dt><dd x-text="shortDate(r.created)"></dd></div>
                    <div><dt>Tenure</dt><dd x-text="daysLabel(r.tenure_days)"></dd></div>
                    <div><dt>Paid orders</dt><dd x-text="listCount(r.completed_orders)"></dd></div>
                    <div><dt>Lifetime spend</dt><dd x-text="money(r.spend)"></dd></div>
                    <div><dt>Resubscription</dt><dd x-text="returnLabel(r)"></dd></div>
                    <div x-show="r.returned && r.returned_status"><dt>New subscription status</dt><dd x-text="returnStateLabel(r)"></dd></div>
                    <div x-show="r.returned && r.returned_subscription_id"><dt>New subscription</dt><dd x-text="'#' + r.returned_subscription_id"></dd></div>
                    <div x-show="r.joined_in_period"><dt>Sign-up period</dt><dd>Joined in this period</dd></div>
                </dl>
            </x-dashboard.record>
        </template>
    </div>
</div>
