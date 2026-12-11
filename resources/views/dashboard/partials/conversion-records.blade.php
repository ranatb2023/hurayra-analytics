<div class="mt-3" x-show="!upsellLoading && !upsellError">
    <p class="insight-empty" role="status" x-show="!paginationRows.length" x-cloak
       x-text="upsellSearch.trim() ? 'No customers match your search.' : 'No customers match these conversion filters.'"></p>
    <div class="insight-records" x-show="paginationRows.length" x-cloak>
        <template x-for="c in recordPageRows" :key="c.key">
            <x-dashboard.record group="customer-conversions" heading="c.email || 'Customer #' + c.customer_id"
                                caption="dateLabel(c.first_one_time_at) + ' → ' + dateLabel(c.subscribed_at)">
                <x-slot:highlight>
                    <span x-show="c.is_conversion" class="insight-badge insight-badge-info" x-text="daysLabel(c.days_to_convert)"></span>
                    <span x-show="!c.is_conversion" class="insight-badge insight-badge-warning">Same day or earlier</span>
                </x-slot:highlight>
                <dl class="insight-detail-grid">
                    <div x-show="c.customer_id"><dt>Customer ID</dt><dd x-text="c.customer_id"></dd></div>
                    <div x-show="c.subscription_id"><dt>Subscription</dt><dd x-text="'#' + c.subscription_id"></dd></div>
                    <div><dt>Source</dt><dd x-text="sourceLabel(c.one_time_source)"></dd><dd x-show="upsellSourceDetail(c)" x-text="upsellSourceDetail(c)"></dd></div>
                    <div><dt>One-time orders</dt><dd x-text="listCount(c.one_time_orders)"></dd></div>
                    <div><dt>One-time spend</dt><dd x-text="money(c.one_time_spend)"></dd></div>
                    <div><dt>Subscription status</dt><dd x-text="statusLabel(c.subscription_status)"></dd></div>
                    <div><dt>Subscription spend</dt><dd x-text="money(c.subscription_spend)"></dd></div>
                </dl>
            </x-dashboard.record>
        </template>
    </div>
</div>
