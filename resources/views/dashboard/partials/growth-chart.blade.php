<section class="insight-panel premium-chart-panel print-block"
         :hidden="!churn.rows.length" x-cloak x-insight-motion aria-labelledby="growth-chart-title">
    <div class="premium-heading">
        <div>
            <h3 id="growth-chart-title">Subscriber growth</h3>
            <p>12 months to <span x-text="historyEndLabel()"></span></p>
        </div>
        <span class="premium-period" x-show="partialMonthLabel()" x-text="partialMonthLabel() + ' in progress'"></span>
    </div>
    <div class="premium-chart-featurebar">
        <div>
            <p class="premium-chart-kpi-label">Active at the end of <span x-text="historyEndLabel()"></span></p>
            <strong class="premium-chart-kpi" x-effect="renderMetric($el, listCount(latestHistoryRow().active_end))"></strong>
        </div>
        <div class="premium-chart-callouts" aria-label="Latest month">
            <span class="premium-chip premium-tone-teal"><span class="premium-color-dot"></span> New <strong x-text="listCount(latestHistoryRow().new)"></strong></span>
            <span class="premium-chip premium-tone-red"><span class="premium-color-dot"></span> Lost <strong x-text="listCount(latestHistoryRow().churned)"></strong></span>
        </div>
    </div>

    {{-- Two charts on the same months, each with one scale: the size of the
         book, then the sign-ups and losses that move it. --}}
    <p class="premium-chart-kpi-label mb-2">Active subscribers at month end</p>
    <div class="premium-chart-well premium-chart-level">
        <canvas x-ref="growthLevelCanvas" role="img" aria-label="Active subscriptions at the end of each month"></canvas>
    </div>
    <p class="premium-chart-kpi-label mt-4 mb-2">New and lost each month</p>
    <div class="premium-chart-well premium-chart-growth">
        <canvas x-ref="growthCanvas" role="img" aria-label="Monthly subscriber sign-ups above the line and losses below it"></canvas>
    </div>
    <p class="premium-chart-note">Sign-ups are above the zero line and losses below. The active count also reflects other status changes, such as on-hold.</p>
    <p x-show="partialMonthLabel()" x-cloak class="premium-chart-note premium-note-partial">
        Striped bars and the dashed line show the partial month.
    </p>
</section>
