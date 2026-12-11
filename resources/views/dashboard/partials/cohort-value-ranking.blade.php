<section class="print-block" aria-labelledby="cohort-value-title"
         x-show="!cohortValueLoading && cohortValue.rows.length" x-cloak x-insight-motion>
    <div class="premium-heading">
        <div>
            <h3 id="cohort-value-title">Lifetime value by sign-up month</h3>
            <p>Cohorts through <span x-text="cohortsEndLabel()"></span>. Bars compare value per subscriber.</p>
        </div>
    </div>
    <div class="insight-records mt-4">
        <template x-for="row in cohortValue.rows" :key="row.cohort">
            <details class="insight-record" name="cohort-value-records">
                <summary class="insight-summary segment-summary">
                    <span class="min-w-0">
                        <span class="insight-record-title block" x-text="row.rollup ? earlierCohortLabel(row) : cohortMonthLabel(row.cohort)"></span>
                        <span class="mt-0.5 block text-xs text-ui-muted" x-text="listCount(row.size) + ' sign-ups'"></span>
                    </span>
                    <span class="rank-plot" aria-hidden="true">
                        <span class="premium-track premium-hatched premium-tone-teal"><span class="premium-fill" :style="{ width: valueBarWidth(row) }"></span></span>
                    </span>
                    <span class="rank-readout">
                        <strong class="insight-value" :aria-label="money(row.value_per_subscriber) + ' per subscriber'" x-text="money(row.value_per_subscriber)"></strong>
                        <span x-show="row.immature" class="insight-badge">Recent cohort</span>
                    </span>
                    @include('dashboard.partials.disclosure-chevron')
                </summary>
                <div class="insight-disclosure">
                    <dl class="insight-detail-grid">
                        <div><dt>Still active</dt><dd x-text="listCount(row.still_active)"></dd></div>
                        <div><dt>Active share</dt><dd x-text="pctOrDash(row.retained_pct)"></dd></div>
                        <div><dt>Median tenure</dt><dd x-text="daysLabel(row.median_tenure_days)"></dd></div>
                        <div><dt>Total earned</dt><dd x-text="money(row.total_spend)"></dd></div>
                    </dl>
                </div>
            </details>
        </template>
    </div>
</section>
