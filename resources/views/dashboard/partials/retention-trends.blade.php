<section class="insight-panel premium-chart-panel print-block mt-(--ui-gap-layout)" :hidden="!churn.rows.length" x-cloak
         aria-labelledby="retention-trends-title">
    <div class="premium-heading">
        <div>
            <h3 id="retention-trends-title">Retention trends</h3>
            <p>12 months to <span x-text="historyEndLabel()"></span></p>
        </div>
        <div class="insight-switch no-print" role="group" aria-label="Trend smoothing">
            <button type="button" @click="setRateSmoothing(false)" :aria-pressed="!smoothRates">Monthly</button>
            <button type="button" @click="setRateSmoothing(true)" :aria-pressed="smoothRates">With 3-mo average</button>
        </div>
    </div>

    <div class="premium-trend-grid">
        <section class="premium-trend-tile premium-tone-red" aria-labelledby="churn-trend-title" x-insight-motion>
            <h4 id="churn-trend-title">Churn rate</h4>
            <div class="premium-chart-featurebar">
                <strong class="premium-chart-kpi" x-effect="renderMetric($el, churnRateLabel(latestHistoryRow().churn_net))"></strong>
                <span class="premium-chip"><span class="premium-color-dot"></span> Real churn · <span x-text="historyEndLabel()"></span></span>
            </div>
            <div class="premium-chart-well">
                <canvas x-ref="churnRateCanvas" role="img" aria-label="Monthly real and gross churn rates"></canvas>
            </div>
            <p class="premium-chart-note">Gross churn includes sign-ups that never paid.</p>
        </section>

        <section class="premium-trend-tile premium-tone-teal" aria-labelledby="nrr-trend-title" x-insight-motion>
            <h4 id="nrr-trend-title">Net revenue retention</h4>
            <div class="premium-chart-featurebar">
                <strong class="premium-chart-kpi" x-effect="renderMetric($el, churnRateLabel(latestHistoryRow().nrr))"></strong>
                <span class="premium-chip"><span class="premium-color-dot"></span> Retention · <span x-text="historyEndLabel()"></span></span>
            </div>
            <div class="premium-chart-well">
                <canvas x-ref="nrrCanvas" role="img" aria-label="Monthly net revenue retention"></canvas>
            </div>
            <p class="premium-chart-note">The 100% line marks break-even for existing subscriber revenue.</p>
        </section>
    </div>
    <p x-show="partialMonthLabel()" x-cloak class="premium-chart-note premium-note-partial">
        Dashed ends on the main lines mark <span x-text="partialMonthLabel()"></span> as a partial month.
    </p>
</section>
