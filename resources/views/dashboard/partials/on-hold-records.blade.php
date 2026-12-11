<div class="insight-records px-5 pb-5" x-show="onHold.loaded && !onHold.loading && onHoldRows().length" x-cloak>
    <template x-for="r in onHoldRows()" :key="r.id">
        <x-dashboard.record group="on-hold-records" heading="r.customer || 'Subscription #' + r.id"
                            caption="'#' + r.id + (r.last_payment ? ' · Last paid ' + r.last_payment : ' · No payment recorded')">
            <x-slot:highlight>
                <span class="insight-badge" :class="r.reason === 'manual' ? 'insight-badge-info' : 'insight-badge-warning'"
                      x-text="onHoldReasonLabel(r.reason)"></span>
            </x-slot:highlight>
            <dl class="insight-detail-grid">
                <div><dt>On hold since</dt><dd x-text="r.on_hold_since ?? '—'"></dd></div>
                <div><dt>Days on hold</dt><dd x-text="r.days_on_hold ?? '—'"></dd></div>
                <div><dt>Last payment</dt><dd x-text="r.last_payment ?? 'Never'"></dd></div>
                <div><dt>Payment amount</dt><dd x-text="r.amount == null ? '—' : money(r.amount) + (r.plan ? ' / ' + r.plan : '')"></dd></div>
            </dl>
            <p x-show="r.reason_from === 'estimate'" class="mt-3 text-xs text-ui-muted">Hold reason estimated from the order history.</p>
        </x-dashboard.record>
    </template>
</div>
