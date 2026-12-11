<section id="failed-renewals" role="tabpanel" aria-labelledby="acquisition-tab-failed-renewals" tabindex="0"
         class="page-anchor print-block insight-workspace workspace-tab-panel" :aria-busy="renewals.loading"
         :hidden="activeTab !== 'failed-renewals'" x-cloak
         x-data="recordPagination" x-effect="setPageRows(renewals.failed.rows)">
    <div class="workspace-panel-heading">
        <div class="min-w-0">
            <h2 id="failed-renewals-title">Failed first renewals</h2>
            <p class="workspace-panel-description">Subscriptions on hold after their first renewal payment failed.</p>
        </div>
        <div class="workspace-panel-actions no-print" x-show="!renewals.loading && !renewals.error && renewals.failed.total">
            <a :href="`${renewalsExportHref()}&list=failed_first_renewal`" class="ui-button-secondary">Export CSV</a>
        </div>
    </div>
    <div class="metric-grid" x-show="!renewals.loading && !renewals.error" x-cloak>
        @foreach ([
            ['Subscriptions on hold', 'pause', 'bad', 'listCount(renewals.failed.total)'],
            ['Value per cycle', 'dollar', 'flat', 'money(renewals.failed.value)'],
        ] as [$metricLabel, $metricIcon, $metricDirection, $metricValue])
            @include('dashboard.partials.card', [
                'm' => ['label' => $metricLabel, 'icon' => $icons[$metricIcon], 'dir' => $metricDirection],
                'valueExpression' => $metricValue,
            ])
        @endforeach
    </div>
    <p class="insight-empty" role="status" x-show="renewals.loading">Loading failed renewals…</p>
    <div class="insight-empty" role="status" x-show="renewals.error && !renewals.loading">
        Failed renewals could not be loaded.
        <button type="button" @click="fetchRenewals()" class="workspace-link ml-2">Retry</button>
    </div>
    <p class="insight-empty" role="status" x-show="!renewals.loading && !renewals.error && !renewals.failed.total">No failed first renewals are currently on hold.</p>
    <p class="acquisition-note" x-show="!renewals.loading && renewals.failed.total > renewals.failed.rows.length"
       x-text="'Showing ' + listCount(renewals.failed.rows.length) + ' of ' + listCount(renewals.failed.total) + '. Export CSV for the full list.'"></p>
    <div class="insight-records" x-show="!renewals.loading && paginationRows.length">
        <template x-for="row in recordPageRows" :key="row.id">
            @include('dashboard.partials.renewal-record', ['failed' => true])
        </template>
    </div>
    @include('dashboard.partials.record-pagination', ['loading' => 'renewals.loading', 'unit' => 'subscriptions'])
</section>
