<div data-workspace-view="revenue" :hidden="view !== 'revenue'" x-cloak class="analytics-workspace"
     x-data="workspaceTabs('revenue-summary')">
    <section id="totals" data-section="totals" class="page-anchor print-block" aria-label="Revenue totals">
        <div class="metric-grid analytics-metrics">
            @foreach ($totalCards as $key => $c)
                @include('dashboard.partials.card', ['key' => $key, 'm' => $c])
            @endforeach
        </div>
    </section>

    <div class="insight-panel record-browser">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'revenue',
            'tablistLabel' => 'Revenue insights',
            'tabs' => [
                'revenue-summary' => ['Breakdown'],
                'recurring-revenue' => ['Recurring revenue'],
                'orders' => ['Orders'],
            ],
        ])

        <section id="revenue-summary" class="workspace-tab-panel" role="tabpanel" aria-labelledby="revenue-tab-revenue-summary"
                 tabindex="0" :hidden="activeTab !== 'revenue-summary'" x-cloak>
            <div class="revenue-breakdown" :class="{ 'revenue-breakdown-paired': metrics.net_revenue_known }">
                <section class="revenue-analysis-card print-block" aria-labelledby="revenue-split-title" x-insight-motion
                         x-effect="if (view === 'revenue' && activeTab === 'revenue-summary' && paidRevenueTotal > 0) $nextTick(() => renderRevenueDonut())">
                    <h2 id="revenue-split-title">Revenue split</h2>
                    <p class="workspace-panel-description">Gross paid revenue from subscriptions and one-time orders.</p>
                    <div class="revenue-split-layout mt-3" :hidden="paidRevenueTotal <= 0">
                        <div class="revenue-donut" @mouseleave="clearDonut('revenue')">
                            <canvas x-ref="revenueCanvas" role="img" aria-label="Share of paid revenue by order type"></canvas>
                            <div class="revenue-donut-center" aria-hidden="true">
                                <span x-text="donutHover.revenue?.label || 'Paid revenue'"></span>
                                <strong x-text="money(donutHover.revenue?.value ?? paidRevenueTotal)"></strong>
                            </div>
                        </div>
                        <div class="revenue-split-legend">
                            @foreach ([
                                ['Subscription', 'subscription_revenue', 'pink'],
                                ['One-time', 'one_time_revenue', 'teal'],
                            ] as [$label, $key, $tone])
                                <div class="premium-tone-{{ $tone }}">
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1 text-sm">
                                        <span class="inline-flex items-center gap-2 text-ui-secondary"><span class="premium-color-dot" aria-hidden="true"></span>{{ $label }}</span>
                                        <strong class="insight-value" x-text="value('{{ $key }}')"></strong>
                                    </div>
                                    <div class="premium-track mt-1.5" aria-hidden="true">
                                        <span class="premium-fill" :style="{ width: share(metrics.{{ $key }} || 0, paidRevenueTotal) + '%' }"></span>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-1 mt-1 text-xs text-ui-muted">
                                        <span x-text="share(metrics.{{ $key }} || 0, paidRevenueTotal) + '% of paid revenue'"></span>
                                        <span class="rounded-ui-pill px-2 py-0.5 font-medium" x-show="compare" x-cloak
                                              :class="changeBadgeClass('{{ $key }}')" x-text="changeLabel('{{ $key }}')"></span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p class="insight-empty mt-3" x-show="!loading && !error && paidRevenueTotal <= 0">No paid revenue in this period.</p>
                </section>

                <section class="revenue-analysis-card print-block" aria-labelledby="gross-to-net-title" x-show="metrics.net_revenue_known">
                    <h2 id="gross-to-net-title">Gross to net</h2>
                    <p class="workspace-panel-description">How VAT, shipping, and refunds affect what you keep.</p>
                    <dl class="revenue-reconciliation mt-3">
                        <div><dt>Gross revenue</dt><dd x-text="value('gross_revenue')"></dd></div>
                        @foreach (['VAT' => 'tax_collected', 'Shipping' => 'shipping_collected', 'Refunds' => 'refunded'] as $label => $key)
                            <div class="revenue-deduction"><dt>{{ $label }}</dt><dd>−<span x-text="value('{{ $key }}')"></span></dd></div>
                        @endforeach
                        <div class="revenue-net"><dt>Net revenue kept</dt><dd x-text="value('net_revenue_after_refunds')"></dd></div>
                        <div><dt>Contribution after COGS</dt><dd x-text="moneyOrDash(metrics.contribution)"></dd></div>
                    </dl>
                    <p class="workspace-panel-description" x-show="metrics.gross_margin_pct === null">Set a gross margin to calculate contribution.</p>
                </section>
            </div>
        </section>

        <section id="recurring-revenue" class="workspace-tab-panel" role="tabpanel" aria-labelledby="revenue-tab-recurring-revenue"
                 tabindex="0" :hidden="activeTab !== 'recurring-revenue'" x-cloak>
            <div class="supporting-grid mb-(--ui-gap-layout)">
                @foreach (['arr', 'arpu'] as $key)
                    @include('dashboard.partials.stat-chip', ['key' => $key, 'm' => $totalChips[$key]])
                @endforeach
            </div>
            <div class="revenue-breakdown recurring-breakdown">
                <section class="revenue-analysis-card print-block" aria-labelledby="recurring-trend-title"
                         x-effect="if (view === 'revenue' && activeTab === 'recurring-revenue' && churn.rows.length) $nextTick(() => renderMrrChart())">
                    <h2 id="recurring-trend-title">Recurring revenue trend</h2>
                    <p class="workspace-panel-description" x-show="churn.rows.length">Monthly recurring revenue and revenue per paying subscriber · 12 months to <span x-text="historyEndLabel()"></span></p>
                    {{-- Two charts on the same months, one scale each: the total,
                         then what one subscriber pays. MRR is the two multiplied,
                         so growth and price changes read apart. --}}
                    <div :hidden="!churn.rows.length">
                        <p class="premium-chart-kpi-label mt-3 mb-2">Monthly recurring revenue</p>
                        <div class="premium-chart-well premium-tone-teal">
                            <canvas x-ref="mrrCanvas" role="img" aria-label="Monthly recurring revenue for each month"></canvas>
                        </div>
                        <p class="premium-chart-kpi-label mt-4 mb-2">Revenue per paying subscriber</p>
                        <div class="premium-chart-well premium-chart-level">
                            <canvas x-ref="arpuCanvas" role="img" aria-label="Monthly revenue per paying subscriber"></canvas>
                        </div>
                    </div>
                    <p class="premium-chart-note premium-note-partial" x-show="churn.rows.length && partialMonthLabel()">The dashed segment marks <span x-text="partialMonthLabel()"></span> as a partial month.</p>
                    <p class="insight-empty mt-3" x-show="!churn.rows.length">No recurring revenue history is available for this period.</p>
                </section>

                <section class="revenue-analysis-card print-block" aria-labelledby="revenue-status-title">
                    <h2 id="revenue-status-title">Subscription mix</h2>
                    <div class="mt-3">@include('dashboard.partials.status-mix')</div>
                </section>
            </div>
        </section>

        <section id="orders" data-section="orders" class="workspace-tab-panel page-anchor" role="tabpanel" aria-labelledby="revenue-tab-orders"
                 tabindex="0" :hidden="activeTab !== 'orders'" x-cloak>
            <h2>Orders</h2>
            <div class="metric-grid analytics-metrics mt-(--ui-gap-layout)">
                @foreach ($orderCards as $key => $c)
                    @include('dashboard.partials.card', ['key' => $key, 'm' => $c])
                @endforeach
            </div>
            <div class="supporting-grid mt-(--ui-gap-layout)">
                @foreach ($orderChips + ['average_order_value' => $totalChips['average_order_value']] as $key => $c)
                    @include('dashboard.partials.stat-chip', ['key' => $key, 'm' => $c])
                @endforeach
            </div>
            <section class="revenue-analysis-card mt-3 print-block" aria-labelledby="unpaid-orders-title">
                <div class="workspace-panel-heading">
                    <h2 id="unpaid-orders-title">Unpaid orders</h2>
                    <x-dashboard.switch model="strict" change="apply()">Strict <span class="text-ui-muted">(pending only)</span></x-dashboard.switch>
                </div>
                <div class="revenue-order-badges mt-3">
                    <template x-for="(count, status) in (metrics.not_completed_breakdown || {})" :key="status">
                        <span class="revenue-order-badge"><span class="capitalize" x-text="status"></span><strong x-text="listCount(count)"></strong></span>
                    </template>
                </div>
                <p class="insight-empty mt-3" x-show="Object.keys(metrics.not_completed_breakdown || {}).length === 0 && !loading">No unpaid orders in this period.</p>
                <dl class="revenue-reconciliation mt-3">
                    <div><dt>Standard total</dt><dd x-text="value('new_not_completed_standard')"></dd></div>
                    <div><dt>Strict total · pending only</dt><dd x-text="value('new_not_completed_strict')"></dd></div>
                </dl>
            </section>
        </section>
    </div>
</div>
