<section class="cohort-workspace print-block" aria-labelledby="cohort-heatmap-title"
         x-show="!cohortsLoading && cohorts.rows.length" x-cloak x-insight-motion>
    <div class="premium-heading">
        <div>
            <h3 id="cohort-heatmap-title" x-text="cohortMode === 'survival' ? 'Cohort survival' : 'Cohort order activity'"></h3>
            <p x-show="cohortMode === 'survival'">Share of each group whose subscription was still open at month end. Includes subscriptions on hold.</p>
            <p x-show="cohortMode === 'activity'">Share of each group with a completed order in that month. Billing cycles can span several months.</p>
        </div>
        <div class="insight-switch no-print" role="group" aria-label="Cohort metric">
            <button type="button" @click="cohortMode = 'survival'" :aria-pressed="cohortMode === 'survival'">Survival</button>
            <button type="button" @click="cohortMode = 'activity'" :aria-pressed="cohortMode === 'activity'">Order activity</button>
        </div>
    </div>

    <div class="cohort-inspector" aria-live="polite" :class="{ 'premium-tone-teal': cohortMode === 'activity' }">
        <template x-if="selectedCohortDetail">
            <div class="cohort-detail">
                <div>
                    <p class="premium-chart-kpi-label" x-text="cohortMonthLabel(selectedCohortDetail.cohort) + ' cohort · M' + selectedCohortDetail.offset"></p>
                    <p class="font-semibold text-ui-heading" x-text="cohortObservationLabel(selectedCohortDetail.cohort, selectedCohortDetail.offset)"></p>
                </div>
                <strong class="premium-chart-kpi" x-text="pctOrDash(selectedCohortDetail.pct)"></strong>
                <p class="text-sm text-ui-secondary">
                    <span class="font-semibold" x-text="listCount(selectedCohortDetail.count) + ' of ' + listCount(selectedCohortDetail.size) + ' subscribers'"></span>
                    <span x-text="cohortMode === 'survival' ? ' still open' : ' placed a completed order'"></span>
                </p>
                <span class="insight-badge insight-badge-warning" x-show="selectedCohortDetail.partial">In progress</span>
            </div>
        </template>
        <p class="text-sm text-ui-secondary" x-show="!selectedCohortDetail">Select a cell to see the count, cohort size, and calendar month.</p>
    </div>

    <div class="cohort-matrix-scroll" role="region" aria-label="Cohort heatmap" tabindex="0">
        <table class="cohort-matrix">
            <thead>
                <tr>
                    <th scope="col" class="cohort-row-label">Sign-up month</th>
                    <th scope="col">Subscribers</th>
                    <template x-for="offset in cohorts.offsets" :key="offset">
                        <th scope="col" x-text="'M' + offset"></th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <template x-for="(row, index) in cohorts.rows" :key="row.cohort">
                    <tr :style="{ '--stagger': index }">
                        <th scope="row" class="cohort-row-label" x-text="cohortMonthLabel(row.cohort)"></th>
                        <td x-text="listCount(row.size)"></td>
                        <template x-for="offset in cohorts.offsets" :key="offset">
                            <td>
                                <template x-if="cohortCell(row, offset)">
                                    <button type="button" class="cohort-cell"
                                            :style="cohortStyle(cohortCell(row, offset).pct)"
                                            :class="{ 'cohort-cell-partial': cohortCell(row, offset).partial }"
                                            :aria-pressed="isSelectedCohortCell(row, offset)"
                                            :aria-label="cohortMonthLabel(row.cohort) + ' cohort, month ' + offset + ', ' + pctOrDash(cohortCell(row, offset).pct)"
                                            @click="selectCohortCell(row, offset)" x-text="pctOrDash(cohortCell(row, offset).pct)"></button>
                                </template>
                                <span class="cohort-cell cohort-cell-future" x-show="!cohortCell(row, offset)" aria-label="Month unavailable">—</span>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <div class="cohort-legend" :class="{ 'premium-tone-teal': cohortMode === 'activity' }">
        <span>M0 is the sign-up month</span>
        <span class="cohort-legend-range"><span>0%</span><span aria-hidden="true"></span><span>100%</span></span>
        <span class="cohort-legend-partial"><span aria-hidden="true"></span> Month in progress</span>
    </div>
</section>
