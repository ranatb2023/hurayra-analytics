<section id="audiences" data-section="audiences" role="tabpanel" aria-labelledby="customer-tab-audiences" tabindex="0"
         class="workspace-tab-panel print-block" x-show="activeTab === 'audiences'" x-cloak
         x-data="recordPagination" x-effect="setPageRows(matchingAudience)">
    <div class="workspace-panel-heading">
        <div>
            <h2 id="campaign-audiences-title">Campaign lists</h2>
            <p class="workspace-panel-description">Audience membership as of today.</p>
        </div>
        <div class="workspace-panel-actions no-print">
            <a :href="audienceExportHref()" class="ui-button-secondary">Export CSV</a>
        </div>
    </div>
    <div class="customer-filters no-print mt-3">
        <label class="insight-field" x-show="Object.keys(audience.audiences).length">
            <span class="sr-only">Campaign audience</span>
            <select class="insight-input" @change="fetchAudience($event.target.value)">
                <template x-for="(label, key) in audience.audiences" :key="key">
                    <option :value="key" :selected="audience.key === key" x-text="label"></option>
                </template>
            </select>
        </label>
        <label class="insight-field" x-show="audience.rows.length">
            <span class="sr-only">Search this list</span>
            <input type="search" class="insight-input" placeholder="Customer or subscription ID" x-model="audienceSearch">
        </label>
    </div>
    <p class="insight-empty mt-4" role="status" x-show="audience.loading" x-cloak>Loading audience…</p>
    <div class="insight-empty mt-4" x-show="audience.error && !audience.loading" x-cloak>
        Could not load this audience.
        <button type="button" class="workspace-link ml-2" @click="fetchAudience()">Retry</button>
    </div>
    <div x-show="!audience.loading && !audience.error" x-cloak>
        <h4 class="hidden print:block mt-3 text-sm font-semibold text-ui-heading" x-text="audience.label"></h4>
        <div class="metric-grid customer-metrics mt-3">
            @foreach ([
                ['Customers', 'users', 'listCount(audience.total)'],
                ['Subscriptions', 'arrow_path', 'listCount(audience.subscriptions)'],
                ['Lifetime spend', 'dollar', 'money(audience.value)'],
            ] as [$metricLabel, $metricIcon, $metricValue])
                @include('dashboard.partials.card', [
                    'm' => ['label' => $metricLabel, 'icon' => $icons[$metricIcon]],
                    'valueExpression' => $metricValue,
                ])
            @endforeach
        </div>
        <p class="insight-empty mt-3" role="status" x-show="!paginationRows.length"
           x-text="audience.rows.length ? 'No customers in the preview match your search.' : 'Nobody in this audience.'"></p>
        <div class="insight-records mt-3" x-show="paginationRows.length">
            <template x-for="r in recordPageRows" :key="audience.key + '-' + r.customer">
                <x-dashboard.record group="campaign-customers" heading="r.customer"
                                    caption="listCount(r.payments) + (r.payments === 1 ? ' payment' : ' payments')">
                    <x-slot:highlight><span class="insight-value" x-text="money(r.value)"></span></x-slot:highlight>
                    <dl class="insight-detail-grid">
                        <div><dt>Subscriptions</dt><dd x-text="listCount(r.subscriptions)"></dd></div>
                        <div><dt>Billing cycle</dt><dd x-text="r.cycle || '—'"></dd></div>
                        <div><dt>Audience detail</dt><dd x-text="r.detail || '—'"></dd></div>
                        <div x-show="r.subscription_ids?.length"><dt>Subscription IDs</dt><dd x-text="r.subscription_ids?.map(id => '#' + id).join(', ')"></dd></div>
                    </dl>
                </x-dashboard.record>
            </template>
        </div>
        @include('dashboard.partials.record-pagination', ['loading' => 'audience.loading'])
        <p class="mt-2 text-xs text-ui-muted" x-show="audience.total > audience.rows.length"
           x-text="'Preview of the top ' + listCount(audience.rows.length) + ' by lifetime spend. Export all ' + listCount(audience.total) + ' via CSV.'"></p>
    </div>
</section>
