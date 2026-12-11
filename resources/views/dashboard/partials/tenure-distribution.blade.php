<section class="insight-panel premium-module print-block mt-4" aria-labelledby="tenure-distribution-title"
         x-show="tenure().total > 0" x-cloak x-insight-motion>
    <div class="premium-heading">
        <div>
            <h3 id="tenure-distribution-title">Tenure at churn</h3>
            <p x-text="periodLabel"></p>
        </div>
        <span class="premium-period" x-text="listCount(tenure().total) + (tenure().total === 1 ? ' subscriber lost' : ' subscribers lost')"></span>
    </div>
    <div class="premium-tenure-grid">
        <div class="premium-feature premium-feature-tenure">
            <span class="premium-feature-label">Median tenure</span>
            <strong class="premium-big-number" x-effect="renderMetric($el, tenureMedianLabel())"></strong>
            <span class="premium-feature-detail">From sign-up to subscription end</span>
        </div>
        <div class="premium-tenure-plot" aria-label="Share of subscribers lost by tenure" role="group">
            <div class="premium-tenure-scale" aria-hidden="true"><span>0%</span><span>50%</span><span>100%</span></div>
            <template x-for="(b, i) in tenure().buckets" :key="b.label">
                <div class="premium-tenure-row" :style="{ '--stagger': i }">
                    <span class="premium-tenure-label" x-text="b.label"></span>
                    <span class="premium-track premium-tenure-track" aria-hidden="true">
                        <span class="premium-fill" :class="{ 'premium-fill-empty': !b.count }" :style="{ width: b.count ? b.pct + '%' : '3px' }"></span>
                    </span>
                    <strong class="premium-tenure-count" :aria-label="listCount(b.count) + ' subscribers'" x-text="listCount(b.count)"></strong>
                    <span class="premium-tenure-pct" x-text="b.pct + '%'"></span>
                </div>
            </template>
        </div>
    </div>
    <template x-if="churn.coverage !== null && churn.coverage < 100">
        <p class="mt-3 rounded-ui-row bg-amber-50 px-3 py-2 text-xs text-amber-800">
            <span class="font-semibold" x-text="churn.coverage + '%'"></span> of ended subscriptions have a recorded end date.
            The rest use the last linked order, which can understate tenure by up to one billing cycle.
        </p>
    </template>
</section>
