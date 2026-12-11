<div class="insight-records px-5 pb-5">
    <template x-for="row in churnRows()" :key="row.month">
        <x-dashboard.record group="subscriber-history" heading="cohortMonthLabel(row.month)"
                            caption="listCount(row.active_end) + ' active at month end'">
            <x-slot:highlight>
                <span x-show="row.partial" class="insight-badge insight-badge-warning">In progress</span>
                <span class="insight-value" x-text="churnRateLabel(row.churn_rate)"></span>
                <span class="text-xs text-ui-muted">real churn</span>
            </x-slot:highlight>
            <dl class="insight-detail-grid">
                <div><dt>Active at start</dt><dd x-text="listCount(row.active_start)"></dd></div>
                <div><dt>New subscribers</dt><dd x-text="listCount(row.new)"></dd></div>
                <div><dt>Subscribers lost</dt><dd x-text="listCount(row.churned)"></dd></div>
                <div>
                    <dt data-net-change-header>Net change on hold / pending</dt>
                    <dd>
                        <span x-text="row.paused ?? 0"></span>
                        <span class="mt-1 block text-xs font-normal text-ui-muted">Negative means more came back than left.</span>
                    </dd>
                </div>
                <div><dt>Active at end</dt><dd x-text="listCount(row.active_end)"></dd></div>
                <div><dt>Net change in active subscribers</dt><dd x-text="netChangeLabel(row)"></dd></div>
                <div><dt>Gross churn</dt><dd x-text="churnRateLabel(row.churn_rate_gross)"></dd></div>
            </dl>
            <button type="button" class="workspace-link no-print mt-3" @click="openChurnMonth(row.month)">
                View subscribers lost <span aria-hidden="true">→</span>
            </button>
        </x-dashboard.record>
    </template>
</div>
