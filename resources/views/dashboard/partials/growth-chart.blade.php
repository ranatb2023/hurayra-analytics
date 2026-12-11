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
            <span class="premium-chip premium-tone-pink"><span class="premium-color-dot"></span> Lost <strong x-text="listCount(latestHistoryRow().churned)"></strong></span>
        </div>
    </div>
    <div class="premium-chart-well premium-chart-growth">
        <canvas x-ref="growthCanvas" role="img" aria-label="Monthly subscriber sign-ups, losses, and active subscriptions"></canvas>
    </div>
    <p class="premium-chart-note">Bars show sign-ups and losses. The line includes changes in subscription status.</p>
    <p x-show="partialMonthLabel()" x-cloak class="premium-chart-note premium-note-partial">
        Striped bars and the dashed line show the partial month.
    </p>
</section>
