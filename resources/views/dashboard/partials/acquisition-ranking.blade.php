<section id="acquisition" data-section="acquisition" role="tabpanel" aria-labelledby="acquisition-tab-acquisition" tabindex="0"
         class="page-anchor print-block insight-workspace workspace-tab-panel" :aria-busy="segments.loading"
         :hidden="activeTab !== 'acquisition'" x-cloak x-data="recordPagination" x-effect="setPageRows(rankedSegments)">
    <div class="workspace-panel-heading">
        <div class="min-w-0">
            <h2 id="acquisition-ranking-title">Acquisition performance</h2>
            <p class="workspace-panel-description" x-text="segments.scope === 'all' ? 'All sign-ups' : (periodLabel ? 'Sign-ups in ' + periodLabel : 'Sign-ups in this period')"></p>
        </div>
        <div class="acquisition-filters no-print">
            <div class="insight-field">
                <span id="acquisition-period-label">Sign-up period</span>
                <div role="group" aria-labelledby="acquisition-period-label" class="insight-switch">
                    <button type="button" @click="fetchSegments(null, 'period')" :aria-pressed="segments.scope === 'period'">This period</button>
                    <button type="button" @click="fetchSegments(null, 'all')" :aria-pressed="segments.scope === 'all'">All time</button>
                </div>
            </div>
            <label class="insight-field">
                <span>Group by</span>
                <select :value="segments.dimension" @change="fetchSegments($event.target.value)" class="insight-input">
                    <template x-for="dimension in segments.dimensions.length ? segments.dimensions : [segments.dimension]" :key="dimension">
                        <option :value="dimension" :selected="dimension === segments.dimension" x-text="dimensionLabel(dimension)"></option>
                    </template>
                </select>
            </label>
        </div>
    </div>

    <div class="metric-grid" x-show="segments.totals && !segments.loading" x-cloak>
        @foreach ([
            ['Subscriptions', 'user_plus', 'good', 'listCount(segments.totals?.subs)'],
            ['Still active', 'check_circle', 'good', 'listCount(segments.totals?.still_active)'],
            ['Segments', 'users', 'flat', 'listCount(segments.rows.length)'],
        ] as [$metricLabel, $metricIcon, $metricDirection, $metricValue])
            @include('dashboard.partials.card', [
                'm' => ['label' => $metricLabel, 'icon' => $icons[$metricIcon], 'dir' => $metricDirection],
                'valueExpression' => $metricValue,
            ])
        @endforeach
    </div>

    <div class="insight-top insight-ranking-controls no-print">
        <div role="group" aria-label="Rank segments by" class="insight-switch">
            <button type="button" @click="segmentRankPreference = 'repeat_pct'" :aria-pressed="segmentRankBy === 'repeat_pct'">Second payment rate</button>
            <button type="button" @click="segmentRankPreference = 'subs'" :aria-pressed="segmentRankBy === 'subs'">Subscribers</button>
            <button type="button" @click="segmentRankPreference = 'revenue'" :aria-pressed="segmentRankBy === 'revenue'">Revenue</button>
        </div>
        <p x-show="!segments.loading && segments.rows.length" x-cloak class="acquisition-note" role="status">
            <span x-show="segmentRankBy === 'repeat_pct' && segmentHasRates">Rates use subscriptions whose second payment was already due.</span>
            <span x-show="segmentRankBy === 'repeat_pct' && !segmentHasRates">No subscriptions are eligible for a second payment rate yet.</span>
            <span x-show="segmentRankBy === 'subs' && !segmentRankPreference && !segmentHasRates">Showing subscriber counts. Second payment rates aren’t available for this selection yet.</span>
            <span x-show="segmentRankBy === 'subs' && segmentRankPreference === 'subs'">Bar lengths compare each segment with the largest group.</span>
            <span x-show="segmentRankBy === 'revenue'">Lifetime revenue from the subscriptions in each segment.</span>
        </p>
    </div>

    <p class="insight-empty" role="status" x-show="segments.loading" x-cloak>Loading segments…</p>
    <div class="insight-empty" role="status" x-show="segments.error && !segments.loading" x-cloak>
        Segments could not be loaded.
        <button type="button" class="workspace-link ml-2" @click="fetchSegments()">Retry</button>
    </div>
    <p class="insight-empty" role="status" x-show="!segments.loading && !segments.error && !segments.rows.length" x-cloak
       x-text="segments.scope === 'all' ? 'No acquisition segments to show.' : 'No sign-ups in this period. Switch to All time to see earlier sign-ups.'"></p>

    <div class="insight-records" x-show="!segments.loading && segments.rows.length" x-cloak>
        <div class="rank-axis segment-summary" aria-hidden="true">
            <span class="rank-axis-label" x-text="dimensionLabel(segments.dimension)"></span>
            <span class="rank-axis-scale" x-show="segmentRankBy !== 'repeat_pct' || segmentHasRates">
                <span x-text="segmentRankValue(0)"></span>
                <span x-text="segmentRankValue(segmentRankScale)"></span>
            </span>
        </div>
        <template x-for="row in recordPageRows" :key="JSON.stringify([segments.dimension, row.segment])">
            <details name="acquisition-segments" class="insight-record">
                <summary class="insight-summary segment-summary">
                    <span class="min-w-0">
                        <span class="insight-record-title block" x-text="segmentName(row.segment)"></span>
                        <span x-show="row.rollup" class="insight-badge mt-1" x-text="row.rollup + ' smaller segments'"></span>
                    </span>
                    <span class="rank-plot">
                        <span x-show="row.rankValue != null" class="rank-track"
                              :class="{ 'rank-small-sample': row.smallSample, 'rank-zero': row.rankValue === 0 }" aria-hidden="true">
                            <span class="rank-fill" :style="{ width: row.barWidth }"></span>
                        </span>
                        <span x-show="row.rankValue == null" class="rank-missing"
                              x-text="segmentRankBy === 'repeat_pct' ? 'No eligible subscriptions' : 'Value unavailable'"></span>
                    </span>
                    <span class="rank-readout">
                        <strong class="insight-value" :class="{ 'insight-value-muted': row.smallSample }"
                                x-text="segmentRankValue(row.rankValue)"></strong>
                        <span x-show="row.smallSample" class="insight-badge insight-badge-warning"
                              :title="listCount(row.eligible) + ' eligible for a second payment'">Small sample</span>
                    </span>
                    @include('dashboard.partials.disclosure-chevron')
                </summary>
                <div class="insight-disclosure">
                    <dl class="insight-detail-grid">
                        <div><dt>Subscribers</dt><dd x-text="listCount(row.subs)"></dd></div>
                        <div><dt>Still active</dt><dd x-text="listCount(row.still_active)"></dd></div>
                        <div><dt>Never paid</dt><dd x-text="row.never_paid_pct + '%'"></dd></div>
                        <div><dt>Lifetime revenue</dt><dd x-text="moneyOrDash(row.revenue)"></dd></div>
                        <div><dt>Lifetime value per subscriber</dt><dd x-text="moneyOrDash(row.ltv)"></dd></div>
                        <div><dt>Reached second payment</dt><dd x-text="listCount(row.repeat_payers) + ' of ' + listCount(row.eligible) + ' eligible'"></dd></div>
                        <div x-show="row.repeat_pct != null"><dt>Second payment rate</dt><dd x-text="row.repeat_pct + '%'"></dd></div>
                        <div x-show="row.repeat_low != null && row.repeat_high != null"><dt>95% confidence interval</dt><dd x-text="row.repeat_low + '% to ' + row.repeat_high + '%'"></dd></div>
                    </dl>
                    <div class="insight-sources" x-show="row.sources?.length">
                        <p class="text-xs font-semibold text-ui-secondary">Raw sources</p>
                        <ul>
                            <template x-for="source in row.sources ?? []" :key="source.source">
                                <li><span x-text="source.source"></span><strong x-text="listCount(source.subs)"></strong></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </details>
        </template>
    </div>
    @include('dashboard.partials.record-pagination', ['loading' => 'segments.loading', 'unit' => 'segments'])
</section>
