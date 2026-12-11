<section id="upsell" data-section="upsell" role="tabpanel" aria-labelledby="customer-tab-upsell" tabindex="0"
         class="workspace-tab-panel print-block" x-show="activeTab === 'upsell'" x-cloak
         x-data="recordPagination" x-effect="setPageRows(upsellMatches())">
    <div class="workspace-panel-heading">
        <div>
            <h2>One-time buyers who subscribed</h2>
            <p class="workspace-panel-description">First paid one-time order in <span x-text="periodLabel || 'the selected period'"></span>.</p>
        </div>
        <div class="workspace-panel-actions no-print">
            <a :href="upsellExportHref()" class="ui-button-secondary">Export CSV</a>
        </div>
    </div>

    <div class="metric-grid customer-metrics mt-3" x-show="!upsellLoading && !upsellError">
        @foreach ([
            ['Converted customers', 'user_plus', 'listCount(upsell.summary.converted || 0)', "'of ' + listCount(upsell.summary.one_time_customers || 0) + ' one-time buyers'"],
            ['Conversion rate', 'check_circle', 'pctOrDash(upsell.summary.conversion_rate)', null],
            ['Avg. time to convert', 'clock', 'daysLabel(upsell.summary.avg_days_to_convert)', null],
            ['Lifetime subscription revenue', 'dollar', 'money(upsell.summary.subscription_revenue || 0)', null],
        ] as [$metricLabel, $metricIcon, $metricValue, $metricNote])
            @include('dashboard.partials.card', [
                'm' => ['label' => $metricLabel, 'icon' => $icons[$metricIcon], 'note' => $metricNote],
                'valueExpression' => $metricValue,
            ])
        @endforeach
    </div>

    <div class="customer-filters no-print mt-3">
        <input type="search" aria-label="Search conversion records" x-model="upsellSearch"
               placeholder="Email, source, customer or subscription ID" class="insight-input">
        <x-dashboard.switch model="upsellConversionsOnly" change="fetchUpsell()">
            Conversions only
        </x-dashboard.switch>
        <x-dashboard.switch model="upsellIncludeSameDay" change="fetchUpsell()"
                            title="Count subscriptions started on the same UK day as the one-time order">
            Include same-day sign-ups
        </x-dashboard.switch>
    </div>

    <p class="insight-empty mt-3" role="status" x-show="upsellLoading">Loading conversion records…</p>
    <div class="insight-empty mt-3" x-show="upsellError && !upsellLoading" role="status">
        <span x-text="upsellError"></span>
        <button type="button" class="workspace-link ml-2" @click="fetchUpsell()">Retry</button>
    </div>
    @include('dashboard.partials.conversion-records')
    @include('dashboard.partials.record-pagination', ['loading' => 'upsellLoading'])
    <p class="mt-2 text-xs text-ui-muted" x-show="!upsellLoading && upsell.total > upsell.rows.length"
       x-text="'Preview of ' + listCount(upsell.rows.length) + ' customers. Export all ' + listCount(upsell.total) + ' via CSV.'"></p>
</section>
