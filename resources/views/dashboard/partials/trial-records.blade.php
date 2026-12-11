<div class="px-5 py-4">
    <div class="insight-records">
        <template x-for="r in trialRows().slice(0, trials.shown)" :key="r.id">
            <x-dashboard.record group="trial-records" data-trial-row
                                heading="r.customer || 'Subscription #' + r.id"
                                caption="'#' + r.id + ' · Started ' + shortDate(r.started_at)">
                <x-slot:highlight>
                    <span class="rounded-ui-pill px-2 py-0.5 text-center text-[11px] font-semibold"
                          :class="trialOutcomeClass(r.outcome)" x-text="trialOutcomeLabel(r.outcome)"></span>
                </x-slot:highlight>
                <dl class="insight-detail-grid">
                    <div><dt>Trial price</dt><dd x-text="moneyOrDash(r.trial_price)"></dd></div>
                    <div><dt>Subscription status</dt><dd x-text="pretty(r.status)"></dd></div>
                    <div><dt>Renewals paid</dt><dd x-text="listCount(r.renewals_paid)"></dd></div>
                    <div><dt>Renewal spend</dt><dd x-text="money(r.renewal_spend)"></dd></div>
                </dl>
            </x-dashboard.record>
        </template>
    </div>
    <p x-show="!trials.loading && !trialRows().length" class="insight-empty">No trial subscriptions match this selection.</p>
</div>
