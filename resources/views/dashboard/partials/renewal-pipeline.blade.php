<section id="renewal-pipeline" data-section="renewal-pipeline" role="tabpanel" aria-labelledby="acquisition-tab-renewal-pipeline" tabindex="0"
         class="page-anchor print-block insight-workspace workspace-tab-panel" :aria-busy="renewals.loading"
         :hidden="activeTab !== 'renewal-pipeline'" x-cloak x-data="recordPagination" x-effect="setPageRows(matchingRenewals)">
    <div class="workspace-panel-heading">
        <div class="min-w-0">
            <h2 id="renewal-pipeline-title">Upcoming renewals</h2>
            <p class="workspace-panel-description">Scheduled WooCommerce payments for active subscriptions, starting today.</p>
        </div>
        <div class="workspace-panel-actions no-print">
            <div class="insight-switch" role="group" aria-label="Days ahead">
                <template x-for="days in [7, 14, 30]" :key="days">
                    <button type="button" @click="fetchRenewals(days)" :aria-pressed="renewals.days === days" x-text="days + ' days'"></button>
                </template>
            </div>
            <a :href="renewalsExportHref()" title="Export all scheduled renewals in the selected window" class="ui-button-secondary">Export CSV</a>
        </div>
    </div>

    <div class="metric-grid" x-show="!renewals.loading && !renewals.error" x-cloak>
        @foreach ([
            ['Scheduled renewals', 'clock', 'listCount(renewals.total)'],
            ['Scheduled value', 'dollar', 'money(renewals.value)'],
            ['First renewals', 'arrow_path', 'listCount(renewals.at_first_renewal)'],
        ] as [$metricLabel, $metricIcon, $metricValue])
            @include('dashboard.partials.card', [
                'm' => ['label' => $metricLabel, 'icon' => $icons[$metricIcon]],
                'valueExpression' => $metricValue,
            ])
        @endforeach
    </div>
    <p class="insight-empty" role="status" x-show="renewals.loading" x-cloak>Loading renewals…</p>
    <div class="insight-empty" role="status" x-show="renewals.error && !renewals.loading" x-cloak>
        Renewals could not be loaded.
        <button type="button" @click="fetchRenewals()" class="workspace-link ml-2">Retry</button>
    </div>

    <div x-show="!renewals.loading && !renewals.error" x-cloak>
        <div class="insight-top renewal-controls no-print" x-show="renewals.rows.length">
            <label class="insight-field min-w-0 flex-1 sm:max-w-sm">
                <span>Find a renewal</span>
                <input type="search" class="insight-input" placeholder="Customer, subscription ID, or source"
                       x-model="renewalSearch" x-ref="renewalSearch">
            </label>
            <div class="flex flex-wrap items-center gap-2">
                <x-dashboard.switch model="firstRenewalsOnly">First renewals only</x-dashboard.switch>
                <button type="button" class="workspace-link" x-show="renewalSearch.trim() || firstRenewalsOnly"
                        @click="clearRenewalFilters(); $refs.renewalSearch.focus()">Clear filters</button>
            </div>
        </div>
        <p class="acquisition-note mb-3" x-show="renewals.total > renewals.rows.length"
           x-text="'Showing the first ' + listCount(renewals.rows.length) + ' of ' + listCount(renewals.total) + ' scheduled renewals. Export CSV for the full window.'"></p>
        <p class="insight-empty" role="status" x-show="!paginationRows.length"
           x-text="renewals.rows.length ? 'No renewals match these filters.' : 'No renewals scheduled in the next ' + renewals.days + ' days.'"></p>

        <div class="insight-days" x-show="paginationRows.length">
            <template x-for="group in renewalDayGroupsFor(recordPageRows)" :key="group.day">
                <section class="insight-day">
                    <div class="insight-day-header" :class="{ 'insight-day-today': group.day === 0 }">
                        <h3>
                            <span x-text="group.label"></span>
                            <span class="insight-day-date" x-show="group.date" x-text="group.date"></span>
                        </h3>
                        <div class="insight-day-total">
                            <span x-text="listCount(group.count) + (group.count === 1 ? ' renewal' : ' renewals')"></span>
                            <strong :aria-label="'Scheduled total ' + money(group.value)" x-text="money(group.value)"></strong>
                        </div>
                    </div>
                    <div class="insight-records">
                        <template x-for="row in group.rows" :key="row.id">
                            @include('dashboard.partials.renewal-record', ['failed' => false])
                        </template>
                    </div>
                </section>
            </template>
        </div>
        @include('dashboard.partials.record-pagination', ['loading' => 'renewals.loading', 'unit' => 'renewals'])
    </div>
</section>
