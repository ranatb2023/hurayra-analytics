@php
    $googleReports = [
        'gsc' => [
            'title' => 'Google Search Console',
            'cards' => [
                ['Clicks', 'check_circle', 'googleMetric(report.summary.clicks)', "'From Google Search'"],
                ['Impressions', 'users', 'googleMetric(report.summary.impressions)', "'Times a result was shown'"],
                ['Click-through rate', 'arrow_path', "googleFormat('gsc', 'percent', report.summary.ctr)", "'Clicks ÷ impressions'"],
                ['Average position', 'scale', "googleFormat('gsc', 'position', report.summary.position)", "'Lower is better'"],
            ],
        ],
        'ads' => [
            'title' => 'Google Ads',
            'cards' => [
                ['Spend', 'dollar', "googleFormat('ads', 'money', googleAdsTotals().cost)", "'Cost per click ' + googleFormat('ads', 'money', googleAdsTotals().cpc)"],
                ['Clicks', 'check_circle', "googleFormat('ads', 'count', googleAdsTotals().clicks)", "'Click-through rate ' + googleFormat('ads', 'percent', googleAdsTotals().ctr)"],
                ['Conversions', 'check_badge', "googleFormat('ads', 'count', googleAdsTotals().conversions)", "'Cost per conversion ' + googleFormat('ads', 'money', googleAdsTotals().cpa)"],
                ['Conversion value', 'dollar', "googleFormat('ads', 'money', googleAdsTotals().conversions_value)", "'Return on ad spend ' + googleFormat('ads', 'ratio', googleAdsTotals().roas)"],
            ],
        ],
    ];
    $bands = ['all' => 'All positions', 'top3' => '1–3', 'page1' => '4–10', 'page2' => '11–20', 'deep' => '21+'];
    $statuses = ['all' => 'All', 'ENABLED' => 'Active', 'PAUSED' => 'Paused'];
    $searchIcon = 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z';
@endphp

<div data-workspace-view="marketing" :hidden="view !== 'marketing'" x-cloak
     class="insight-panel record-browser" x-data="workspaceTabs('gsc')" :aria-busy="googleMarketingLoading">
    @include('dashboard.partials.workspace-tabs', [
        'tabPrefix' => 'marketing',
        'tablistLabel' => 'Google marketing reports',
        'tabs' => ['gsc' => ['Search Console'], 'ads' => ['Google Ads']],
    ])
    @foreach ($googleReports as $provider => $config)
        <section id="{{ $provider }}" role="tabpanel" aria-labelledby="marketing-tab-{{ $provider }}" tabindex="0"
                 class="workspace-tab-panel" :hidden="activeTab !== '{{ $provider }}'"
                 x-data="{ get report() { return googleMarketing.{{ $provider }} || {} }, get ui() { return googleUi.{{ $provider }} } }">
            <div class="gm-heading">
                <div class="min-w-0">
                    <h2>{{ $config['title'] }}</h2>
                    <p class="workspace-panel-description" x-show="report.synced_at && !googleMarketingLoading">
                        <span x-show="report.date_range" x-text="googleDayLabel((report.date_range || [])[0]) + ' – ' + googleDayLabel((report.date_range || [])[1])"></span>
                        <span x-show="report.date_range"> · </span>
                        Synced <time :datetime="report.synced_at" x-text="report.synced_at ? new Date(report.synced_at).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' }) : ''"></time>
                        · <span x-text="report.timezone"></span><span x-show="report.currency"> · <span x-text="report.currency"></span></span>
                    </p>
                </div>
                <a href="{{ route('integrations.index') }}" class="workspace-link no-print">
                    <x-google-icon :name="$provider === 'gsc' ? 'search-console' : 'ads'" class="size-4" />
                    Manage connection
                </a>
            </div>

            <p class="insight-empty mt-3" role="status" x-show="googleMarketingLoading">Loading {{ $config['title'] }}…</p>
            <div class="insight-empty mt-3" role="alert" x-show="googleMarketingError && !googleMarketingLoading">
                The report could not be loaded.
                <button type="button" class="workspace-link ml-2" @click="fetchGoogleMarketing()">Retry</button>
            </div>

            <div x-show="!googleMarketingLoading && !googleMarketingError">
                <p class="insight-empty mt-3" x-show="report.state === 'not_configured'">
                    {{ $config['title'] }} is not connected.
                    <a href="{{ route('integrations.index') }}" class="workspace-link ml-1">Connect it in Integrations</a>
                </p>
                <p class="insight-empty mt-3" x-show="report.state === 'pending'">The first sync is pending.</p>
                <p class="insight-empty mt-3" x-show="report.state === 'failed'" role="alert">
                    The first sync failed.
                    <a href="{{ route('integrations.index') }}" class="workspace-link ml-1">Check the connection in Integrations</a>
                </p>

                <div x-show="report.synced_at">
                    <p class="premium-note-partial mt-2 text-xs" x-show="report.state === 'stale'" role="status">
                        The last sync failed. Showing the previous successful snapshot.
                        <a href="{{ route('integrations.index') }}" class="workspace-link ml-1">Check Integrations</a>
                    </p>
                    <p class="insight-empty mt-3" x-show="!report.date_range"
                       x-text="'The selected period is outside the synced dates (' + (report.coverage || []).map((d) => googleDayLabel(d)).join(' – ') + '). Pick a period inside them.'"></p>

                    <div x-show="report.date_range" class="mt-(--ui-gap-layout) space-y-(--ui-gap-layout)">
                        <div class="metric-grid customer-metrics">
                            @foreach ($config['cards'] as [$label, $icon, $expression, $note])
                                @include('dashboard.partials.card', [
                                    'm' => ['label' => $label, 'icon' => $icons[$icon], 'note' => "report.summary ? $note : ''"],
                                    'valueExpression' => "report.summary ? $expression : '—'",
                                ])
                            @endforeach
                        </div>

                        {{-- Daily trend: one metric at a time, one axis. --}}
                        <section class="premium-trend-tile premium-tone-teal gm-trend" aria-labelledby="{{ $provider }}-trend-title">
                            <div class="gm-trend-head">
                                <h3 id="{{ $provider }}-trend-title">Daily trend</h3>
                                <div class="gm-toolbar no-print">
                                    <div class="insight-switch" role="group" aria-label="Metric to chart">
                                        <template x-for="m in googleMetricDefs('{{ $provider }}')" :key="m.key">
                                            <button type="button" @click="ui.metric = m.key" :aria-pressed="(ui.metric === m.key).toString()" x-text="m.label"></button>
                                        </template>
                                    </div>
                                    <div class="insight-switch" role="group" aria-label="Show as">
                                        <button type="button" @click="ui.display = 'chart'" :aria-pressed="(ui.display === 'chart').toString()">Chart</button>
                                        <button type="button" @click="ui.display = 'table'" :aria-pressed="(ui.display === 'table').toString()">Table</button>
                                    </div>
                                </div>
                            </div>

                            <div class="premium-chart-featurebar mt-3">
                                <div class="min-w-0">
                                    <p class="premium-chart-kpi-label" x-text="googleTrendSummary('{{ $provider }}').label"></p>
                                    <strong class="premium-chart-kpi" x-effect="renderMetric($el, googleTrendSummary('{{ $provider }}').value)"></strong>
                                </div>
                                <div class="premium-chart-callouts">
                                    <span class="premium-chip" x-show="googleTrendSummary('{{ $provider }}').perDay" x-text="googleTrendSummary('{{ $provider }}').perDay"></span>
                                    <span class="premium-chip" x-show="googleTrendSummary('{{ $provider }}').best">
                                        <span class="premium-color-dot"></span>
                                        <span x-text="googleTrendSummary('{{ $provider }}').best"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="premium-chart-well mt-3" x-show="ui.display === 'chart'">
                                <canvas role="img"
                                        :aria-label="'Daily ' + googleMetricDef('{{ $provider }}', ui.metric).label.toLowerCase() + ', {{ $config['title'] }}'"
                                        x-effect="activeTab; drawGoogleTrend('{{ $provider }}', $el)"></canvas>
                            </div>

                            <div x-show="ui.display === 'table'" x-cloak role="region" tabindex="0" aria-label="Daily {{ $config['title'] }} figures"
                                 class="gm-table-wrap mt-3">
                                <table class="gm-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Date</th>
                                            <template x-for="m in googleMetricDefs('{{ $provider }}')" :key="m.key">
                                                <th scope="col" class="text-right" x-text="m.label"></th>
                                            </template>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="row in googleDaily('{{ $provider }}').slice().reverse()" :key="row.date">
                                            <tr :class="googleIsPartial('{{ $provider }}', row.date) && 'gm-row-partial'">
                                                <th scope="row" x-text="googleDayLabel(row.date, true)"></th>
                                                <template x-for="m in googleMetricDefs('{{ $provider }}')" :key="m.key">
                                                    <td class="text-right" x-text="googleFormat('{{ $provider }}', m.unit, row[m.key])"></td>
                                                </template>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            @if ($provider === 'gsc')
                                <p class="premium-chart-note premium-note-partial" x-show="report.incomplete_from"
                                   x-text="'Striped bars and dashed lines from ' + googleDayLabel(report.incomplete_from || '') + ' are preliminary and may still change.'"></p>
                            @else
                                <p class="premium-chart-note">ROAS and cost per conversion are unavailable on days with no spend or no conversions.</p>
                            @endif
                        </section>

                        {{-- Ranked breakdown with filters, paging and export. --}}
                        <section class="gm-breakdown" aria-labelledby="{{ $provider }}-breakdown-title">
                            <div class="gm-trend-head">
                                <h3 id="{{ $provider }}-breakdown-title">{{ $provider === 'gsc' ? 'Top searches and pages' : 'Campaigns' }}</h3>
                                @if ($provider === 'gsc')
                                    <div class="insight-switch no-print" role="group" aria-label="Breakdown">
                                        <button type="button" @click="ui.list = 'queries'" :aria-pressed="(ui.list === 'queries').toString()">Search queries</button>
                                        <button type="button" @click="ui.list = 'pages'" :aria-pressed="(ui.list === 'pages').toString()">Landing pages</button>
                                    </div>
                                @endif
                            </div>

                            <div class="gm-filters no-print">
                                <label class="gm-search">
                                    <span class="sr-only">Search {{ $provider === 'gsc' ? 'queries or pages' : 'campaigns' }}</span>
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $searchIcon }}"/></svg>
                                    <input type="search" class="insight-input" x-model.debounce.200ms="ui.search"
                                           placeholder="{{ $provider === 'gsc' ? 'Search queries or pages' : 'Search campaigns' }}">
                                </label>
                                @if ($provider === 'gsc')
                                    <div class="insight-switch" role="group" aria-label="Google position">
                                        @foreach ($bands as $band => $bandLabel)
                                            <button type="button" @click="ui.band = '{{ $band }}'" :aria-pressed="(ui.band === '{{ $band }}').toString()">{{ $bandLabel }}</button>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="insight-switch" role="group" aria-label="Campaign status">
                                        @foreach ($statuses as $status => $statusLabel)
                                            <button type="button" @click="ui.status = '{{ $status }}'" :aria-pressed="(ui.status === '{{ $status }}').toString()">{{ $statusLabel }}</button>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="gm-sort">
                                    <span class="gm-filter-label" id="{{ $provider }}-sort-label">Rank by</span>
                                    <div class="insight-switch" role="group" aria-labelledby="{{ $provider }}-sort-label">
                                        <template x-for="[key, label] in googleSortOptions('{{ $provider }}')" :key="key">
                                            <button type="button" @click="ui.sort = key" :aria-pressed="(ui.sort === key).toString()" x-text="label"></button>
                                        </template>
                                    </div>
                                </div>
                                <button type="button" class="ui-button-secondary gm-export" @click="exportGoogleCsv('{{ $provider }}')"
                                        :disabled="!googleRankSource('{{ $provider }}').length">
                                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    Export CSV
                                </button>
                            </div>

                            @if ($provider === 'gsc')
                                <p class="workspace-panel-description"
                                   x-text="'Top 500 by clicks for the whole synced window, ' + (report.coverage || []).map((d) => googleDayLabel(d)).join(' – ') + ', not only the selected period. Striped bars have fewer than 20 impressions, so their CTR and position are less reliable.'"></p>
                            @else
                                <p class="workspace-panel-description">Campaign totals for the selected period.</p>
                            @endif

                            <div x-data="recordPagination" x-init="recordPageSize = 10" x-effect="setPageRows(googleRankRows('{{ $provider }}'))" class="mt-3">
                                <div class="insight-empty" x-show="!paginationRows.length">
                                    <span x-text="googleFiltersActive('{{ $provider }}') ? 'Nothing matches these filters.' : 'No {{ $provider === 'gsc' ? 'search data' : 'campaign activity' }} in this window.'"></span>
                                    <button type="button" class="workspace-link ml-2" x-show="googleFiltersActive('{{ $provider }}')" @click="clearGoogleFilters('{{ $provider }}')">Clear filters</button>
                                </div>
                                <ol class="gm-rank-list" x-show="paginationRows.length" :aria-label="'Ranked ' + googleRankUnit('{{ $provider }}')">
                                    <template x-for="(row, i) in recordPageRows" :key="row.id">
                                        <li class="gm-rank-row" :style="'--i:' + i">
                                            <span class="gm-rank-index" x-text="row.rank"></span>
                                            <div class="gm-rank-main">
                                                <div class="gm-rank-head">
                                                    <span class="gm-rank-label" :title="row.title">
                                                        <span x-text="row.label"></span>
                                                        <a x-show="row.url" :href="row.url" target="_blank" rel="noopener noreferrer"
                                                           class="gm-rank-link" :aria-label="'Open ' + row.label + ' in a new tab'">
                                                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-3M11 4h5v5M16 4l-7 7"/></svg>
                                                        </a>
                                                        <span x-show="row.status" class="insight-badge"
                                                              :class="row.status === 'ENABLED' ? 'insight-badge-info' : ''"
                                                              x-text="googleStatusLabel(row.status)"></span>
                                                    </span>
                                                    <span class="gm-rank-value">
                                                        <span class="insight-value" x-text="row.value"></span>
                                                        <span class="gm-rank-share" x-show="row.share" x-text="row.share"></span>
                                                    </span>
                                                </div>
                                                <span class="rank-track" :class="{ 'rank-small-sample': row.small }">
                                                    <span class="rank-fill gm-rank-fill" :style="'width:' + row.width + '%'"></span>
                                                </span>
                                                <p class="gm-rank-meta" x-text="row.meta.join(' · ')"></p>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                                @include('dashboard.partials.record-pagination', ['loading' => 'googleMarketingLoading', 'unit' => $provider === 'gsc' ? 'rows' : 'campaigns'])
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </section>
    @endforeach
</div>
