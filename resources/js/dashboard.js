/**
 * Alpine component driving the metrics dashboard.
 *
 * It owns the filter state, fetches the JSON endpoints on every change, and
 * keeps a Chart.js instance in sync for the trend. No full page reloads.
 */
export default (config = {}) => ({
    // --- filter state ---
    granularity: 'month',
    year: config.defaultYear ?? new Date().getFullYear(),
    month: new Date().getMonth() + 1,
    // Week-of-month index: today's week, so W opens on the current week.
    week: Math.min(Math.ceil(new Date().getDate() / 7), 5),
    from: '',
    to: '',
    compare: false,
    strict: false,
    trendMetric: 'new_subscribers',
    trendType: 'line',
    trendBreakdown: '',   // '' = one line; otherwise an attribution column
    trendOther: 0,        // segments the split left unplotted
    trendYoY: false,      // overlay the same metric a year earlier
    smoothRates: true,    // 3-month average over the noisy rate charts
    chartLabels: [],      // buckets the trend last drew, for the YoY guard
    openDropdown: null, // id of the currently open custom dropdown

    // Which view is on screen. The rail switches this rather than navigating,
    // so fetched data survives moving between views. Arriving from another page
    // (?view=acquisition) opens straight on that view.
    view: (() => {
        const wanted = new URLSearchParams(window.location.search).get('view');
        const known = ['overview', 'subscribers', 'retention', 'acquisition', 'customers', 'cohorts', 'revenue', 'email'];
        return known.includes(wanted) ? wanted : 'overview';
    })(),

    // --- results ---
    loading: false,
    error: null,
    metrics: {},
    comparison: null,
    periodLabel: '',
    period: null,
    chart: null,
    statusChart: null,
    revenueChart: null,
    growthChart: null,
    churnRateChart: null,
    nrrChart: null,
    mrrChart: null,
    sparks: {},
    topCustomers: [],
    // Shaped, not null: x-show hides a section but still evaluates the
    // x-for inside it, so a null here throws on every first paint.
    cohorts: { offsets: [], rows: [] },
    // Survival (retention) or order activity, for the cohort grid.
    cohortMode: 'survival',
    // Lifetime value by sign-up month (period-independent).
    cohortValue: { rows: [] },
    // Acquisition-segment performance; dimension is user-switchable.
    // scope: 'period' = subscribers who signed up in the selected period;
    // 'all' = the whole book (what reconciles with the Overview).
    segments: { dimension: 'channel', scope: 'period', rows: [], dimensions: [], totals: null, loading: false },
    // The live renewal pipeline.
    renewals: { days: 14, total: 0, at_first_renewal: 0, value: 0, rows: [], failed: { total: 0, value: 0, rows: [] }, loading: false },
    // Campaign audiences: lists you can push straight to Klaviyo.
    audience: { key: 'cross_sell', label: '', total: 0, subscriptions: 0, value: 0, rows: [], audiences: {}, loading: false },
    // Month-by-month subscriber history. Fixed once a month closes — a later
    // cancellation moves that month's row, never the ones before it.
    churn: { rows: [], coverage: null },
    copied: false,

    // The subscriptions behind the period's churn number, fetched on demand so
    // the dashboard does not pay for the list unless somebody opens it.
    lost: { open: false, loading: false, error: null, rows: [], total: 0, returned: 0, summary: {} },
    // Cancellation form for the period: reasons, retention offer, rows.
    cancelSurvey: { loaded: false, loading: false, error: null, data: null, filter: null, open: false },
    // On-hold drill-down: who is paused at the period end, and why.
    onHold: { open: false, loaded: false, loading: false, error: null, rows: [], filter: 'all', asOf: '' },

    // Trial packs for the period: what sold and what became of it. Shaped,
    // not null, so the panels can render before the first answer.
    trials: {
        loading: false, error: null, available: !!config.trialAvailable,
        sold: { orders: 0, revenue: 0, with_subscription: 0, one_off: 0 },
        started: { total: 0, converted: 0, awaiting: 0, cancelled_before_paying: 0, conversion_rate: null },
        converted_in_period: 0,
        book: { new_subscribers: 0, subscribers_active: 0, paying_subscribers: 0, mrr: 0, churned: 0, churn_rate: null },
        rows: [], filter: 'all', shown: 25,
    },

    // One-time buyers who later subscribed (lifetime, independent of the filter).
    upsell: { rows: [], summary: {}, total: 0 },
    upsellLoading: false,
    upsellError: null,
    upsellConversionsOnly: true,   // subscription must start on/after the one-time order
    upsellIncludeSameDay: false,   // count a same-day sign-up as a conversion
    upsellSearch: '',
    upsellShown: 25,

    // Klaviyo email-performance tiles (read from stored snapshots).
    klaviyo: { state: 'loading', tiles: {}, syncedAt: null, error: null, revision: '', configured: false },
    klaviyoPolls: 0,
    klaviyoRefreshing: false,

    // value formatting
    currencyKeys: ['total_revenue', 'average_order_value', 'subscription_revenue', 'one_time_revenue',
        'revenue_at_risk', 'revenue_per_customer', 'mrr', 'arr', 'arpu',
        'gross_revenue', 'net_revenue', 'tax_collected', 'shipping_collected', 'refunded',
        'net_revenue_after_refunds', 'contribution', 'revenue_at_risk_dormant', 'revenue_at_risk_failed_renewals', 'revenue_at_risk_pending_renewals'],
    percentKeys: ['churn_rate', 'monthly_churn_rate', 'monthly_churn_rate_net', 'monthly_churn_rate_adjusted', 'net_revenue_retention',
        'gross_revenue_retention', 'renewal_success_rate', 'repeat_rate', 'end_date_coverage',
        'customer_churn_rate', 'churn_rate_gross'],

    init() {
        // React to filter changes without wiring each input by hand.
        this.$watch('granularity', () => this.apply());
        // Month/year drive several granularities; clamp the week then refresh once.
        this.$watch('month', () => { this.clampWeek(); this.apply(); });
        this.$watch('year', () => { this.clampWeek(); this.apply(); });
        this.$watch('view', (v) => {
            this.renderChartsFor(v);
            // Keep ?view= in the address bar so refresh and shared links land
            // on the same view, and start each view at its top.
            const url = new URL(window.location.href);
            url.searchParams.set('view', v);
            window.history.replaceState(null, '', url);
            window.scrollTo({ top: 0 });
        });
        // refresh() also loads every table that follows the period filter.
        this.refresh();
        // Live work lists, "as of today" whatever the period — fetch once.
        this.fetchSparklines();
        this.fetchRenewals();
        this.fetchAudience();
        this.$nextTick(() => this.trackSections());
    },

    /** Day-based weeks within the selected month: 1–7, 8–14, … */
    weekOptions() {
        const daysInMonth = new Date(this.year, this.month, 0).getDate();
        const count = Math.ceil(daysInMonth / 7);
        const short = new Date(this.year, this.month - 1, 1).toLocaleString('en-GB', { month: 'short' });
        return Array.from({ length: count }, (_, i) => {
            const start = i * 7 + 1;
            const end = Math.min((i + 1) * 7, daysInMonth);
            return { value: i + 1, label: `Wk ${i + 1} · ${start}–${end} ${short}` };
        });
    },

    clampWeek() {
        const max = this.weekOptions().length;
        if (this.week > max) this.week = max;
        // Moving to the current year can leave a month that has not happened yet.
        const months = this.monthOptions().length;
        if (this.month > months) this.month = months;
    },

    /** Today as Y-m-d (local), the latest date a range may end on. */
    todayIso() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    },

    /**
     * Why the selected period cannot be shown, or null when it can. Checked
     * before anything is fetched so the cards never keep the last period's
     * numbers under a period that did not load.
     */
    periodProblem() {
        const now = new Date();
        if (this.granularity === 'custom') {
            if (!this.from || !this.to) return 'Pick both a From and a To date.';
            if (this.from > this.to) return '"To" must be on or after "From".';
            if (this.from > this.todayIso()) return 'That range has not started yet, so there is no data for it.';
            return null;
        }
        const start = this.granularity === 'year'
            ? new Date(this.year, 0, 1)
            : this.granularity === 'week'
                ? new Date(this.year, this.month - 1, (this.week - 1) * 7 + 1)
                : new Date(this.year, this.month - 1, 1);
        return start > now ? 'That period has not started yet, so there is no data for it.' : null;
    },

    // --- option sources for the custom dropdowns ---
    /** Months of the selected year, never past the current month: no data exists there. */
    monthOptions() {
        const now = new Date();
        const last = this.year >= now.getFullYear() ? now.getMonth() + 1 : 12;
        return Array.from({ length: last }, (_, i) => ({
            value: i + 1,
            label: new Date(2000, i, 1).toLocaleString('en-GB', { month: 'long' }),
        }));
    },

    yearOptions() {
        return (config.years ?? []).map((y) => ({ value: y, label: String(y) }));
    },

    trendOptions() {
        return (config.trendMetrics ?? []).map((m) => ({ value: m.key, label: m.label }));
    },

    /** Any metric can be split by any attribution column travelling on a row. */
    breakdownOptions() {
        return [{ value: '', label: 'No split' }].concat(
            (config.segmentDimensions ?? []).map((d) => ({ value: d, label: `By ${this.dimensionLabel(d).toLowerCase()}` })),
        );
    },

    /** Resolve the display label for the currently selected value. */
    labelFor(options, value) {
        const found = options.find((o) => o.value == value);
        return found ? found.label : '';
    },

    filterParams() {
        const p = new URLSearchParams({ granularity: this.granularity });
        if (this.granularity === 'week') { p.set('year', this.year); p.set('month', this.month); p.set('week', this.week); }
        if (this.granularity === 'month') { p.set('year', this.year); p.set('month', this.month); }
        if (this.granularity === 'year') p.set('year', this.year);
        if (this.granularity === 'custom') { p.set('from', this.from); p.set('to', this.to); }
        if (this.compare) p.set('compare', '1');
        if (this.strict) p.set('strict', '1');
        return p;
    },

    /** Called by the "Apply" button and toggles. */
    apply() {
        this.refresh();
    },

    /** Blank every period figure, so a period that did not load never shows the last one's. */
    clearPeriod() {
        this.metrics = {};
        this.comparison = null;
        this.periodLabel = '';
        this.period = null;
    },

    async refresh() {
        const problem = this.periodProblem();
        if (problem) {
            this.error = problem;
            this.clearPeriod();
            return;
        }
        this.loading = true;
        this.error = null;

        // Everything that follows the filter starts at once rather than
        // waiting on the cards. Each table fails quietly on its own so one
        // slow panel cannot blank the cards.
        this.fetchKlaviyo();
        this.fetchSegments();
        this.fetchCohorts();
        this.fetchCohortValue();
        this.fetchChurn();
        this.fetchTopCustomers();
        this.fetchUpsell();
        this.fetchTrials();

        try {
            await Promise.all([this.fetchSummary(), this.fetchTrend()]);
        } catch (e) {
            this.error = e.message ?? 'Something went wrong loading metrics.';
            this.clearPeriod();
        } finally {
            this.loading = false;
        }
    },

    async fetchTrials() {
        if (!this.trials.available) return;
        this.trials.loading = true;
        this.trials.error = null;
        try {
            const res = await fetch(`/api/metrics/trial-packs?${this.periodQuery()}`, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(`Could not load trial packs (HTTP ${res.status}).`);
            const d = await res.json();
            this.trials = { ...this.trials, available: d.available, sold: d.sold, started: d.started,
                converted_in_period: d.converted_in_period, book: d.book, rows: d.rows ?? [], shown: 25 };
        } catch (e) {
            // Never leave last period's trial figures under this period's label.
            this.trials = { ...this.trials, error: e.message, rows: [],
                sold: { orders: 0, revenue: 0, with_subscription: 0, one_off: 0 } };
        } finally {
            this.trials.loading = false;
        }
    },

    /** Share of the period's new subscribers who started on a trial pack. */
    trialShareOfNew() {
        const all = Number(this.metrics?.new_subscribers ?? 0);
        return all > 0 ? Math.round(this.trials.book.new_subscribers / all * 1000) / 10 : null;
    },

    trialRows() {
        const f = this.trials.filter;
        return f === 'all' ? this.trials.rows : this.trials.rows.filter((r) => r.outcome === f);
    },

    trialOutcomeLabel(o) {
        return { converted: 'Paid a renewal', awaiting: 'Awaiting 1st renewal', cancelled_before_paying: 'Cancelled before paying' }[o] ?? o;
    },

    trialOutcomeClass(o) {
        return { converted: 'bg-emerald-50 text-emerald-700', awaiting: 'bg-amber-50 text-amber-700',
            cancelled_before_paying: 'bg-rose-50 text-rose-700' }[o] ?? 'bg-slate-50 text-slate-600';
    },

    /** The filter bar's period alone (no compare/strict), for the table endpoints. */
    periodQuery() {
        const p = this.filterParams();
        p.delete('compare');
        p.delete('strict');
        return p.toString();
    },

    async fetchSummary() {
        const res = await fetch(`/api/metrics/summary?${this.filterParams().toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) {
            // The API answers bad input with a JSON 422 that says what is wrong.
            const body = await res.json().catch(() => null);
            throw new Error(body?.message ?? `Could not load metrics (HTTP ${res.status}).`);
        }
        const data = await res.json();
        this.metrics = data.metrics;
        this.comparison = data.comparison;
        this.periodLabel = data.period?.label ?? '';
        this.period = data.period ?? null;
        // The drill-down belongs to the period it was fetched for; drop it so a
        // filter change cannot leave last period's rows under this period's
        // count. Refetched only if the panel is still open.
        this.lost = { ...this.lost, rows: [], total: 0, returned: 0, summary: {}, error: null };
        if (this.lost.open) this.fetchLost();
        this.onHold = { ...this.onHold, rows: [], loaded: false, error: null };
        if (this.onHold.open) this.fetchOnHold();
        this.fetchCancelSurvey();
        this.$nextTick(() => { this.renderRevenueDonut(); });
    },

    async fetchSparklines() {
        try {
            const res = await fetch('/api/metrics/sparklines?granularity=month', { headers: { Accept: 'application/json' } });
            if (res.ok) this.sparks = await res.json();
        } catch (_) { /* sparklines are non-critical */ }
    },

    async fetchTopCustomers() {
        try {
            const res = await fetch(`/api/metrics/top-customers?limit=10&${this.periodQuery()}`, { headers: { Accept: 'application/json' } });
            if (res.ok) this.topCustomers = (await res.json()).customers ?? [];
        } catch (_) { /* non-critical */ }
    },

    async fetchCohorts() {
        try {
            const res = await fetch(`/api/metrics/cohorts?offset=6&${this.periodQuery()}`, { headers: { Accept: 'application/json' } });
            if (res.ok) this.cohorts = await res.json();
        } catch (_) { /* non-critical */ }
    },

    async fetchSegments(dimension = null, scope = null) {
        if (dimension) this.segments.dimension = dimension;
        if (scope) this.segments.scope = scope;
        this.segments.loading = true;
        try {
            const res = await fetch(`/api/metrics/segments?dimension=${this.segments.dimension}&min=5&scope=${this.segments.scope}&${this.periodQuery()}`,
                { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const d = await res.json();
                this.segments = { ...this.segments, rows: d.rows ?? [], dimensions: d.dimensions ?? [], totals: d.totals ?? null };
            }
        } catch (_) { /* non-critical */ } finally { this.segments.loading = false; }
    },

    /** Human label for a raw column name. */
    dimensionLabel(d) {
        return ({
            channel: 'Channel', utm_source: 'Raw source', utm_medium: 'Medium', utm_campaign: 'Campaign',
            attribution_type: 'Type', device_type: 'Device', coupon_code: 'Coupon',
            billing_period: 'Cycle', primary_product: 'Product',
        })[d] ?? d;
    },

    /** Hover text for a channel row: the raw sources it was built from. */
    segmentSourcesTitle(r) {
        if (!(r.sources ?? []).length) return '';
        return 'Raw sources: ' + r.sources.map((s) => `${s.source} (${s.subs})`).join(', ');
    },

    /** Bar width for the repeat-rate meter, on a 0-100 scale. */
    repeatBarWidth(pct) {
        if (pct === null || pct === undefined) return '0%';
        return `${Math.max(2, Math.min(100, pct)).toFixed(1)}%`;
    },

    async fetchRenewals(days = null) {
        if (days) this.renewals.days = days;
        this.renewals.loading = true;
        try {
            const res = await fetch(`/api/metrics/renewals?days=${this.renewals.days}`,
                { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const d = await res.json();
                this.renewals = { ...this.renewals, total: d.total ?? 0, at_first_renewal: d.at_first_renewal ?? 0,
                    value: d.value ?? 0, rows: d.rows ?? [],
                    failed: d.failed_first_renewal ?? { total: 0, value: 0, rows: [] } };
            }
        } catch (_) { /* non-critical */ } finally { this.renewals.loading = false; }
    },

    async fetchAudience(key = null) {
        if (key) this.audience.key = key;
        this.audience.loading = true;
        try {
            const res = await fetch(`/api/metrics/audience?audience=${this.audience.key}`,
                { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const d = await res.json();
                this.audience = { ...this.audience, label: d.label ?? '', total: d.total ?? 0,
                    subscriptions: d.subscriptions ?? 0, value: d.value ?? 0, rows: d.rows ?? [], audiences: d.audiences ?? {} };
            }
        } catch (_) { /* non-critical */ } finally { this.audience.loading = false; }
    },

    audienceExportHref() {
        return `/api/metrics/audience/export?audience=${this.audience.key}`;
    },

    /**
     * An attribution value for display. Blank, null or the literal "NULL" a
     * MySQL export writes all mean none was recorded.
     */
    sourceLabel(v) {
        const s = v === null || v === undefined ? '' : String(v).trim();
        return s === '' || s.toLowerCase() === 'null' ? '(none)' : s;
    },

    /** Currency, or an em dash when the figure has not been supplied. */
    moneyOrDash(v) {
        return v === null || v === undefined ? '—' : this.money(v);
    },

    pctOrDash(v) {
        return v === null || v === undefined ? '—' : `${v}%`;
    },

    renewalsExportHref() {
        return `/api/metrics/renewals/export?days=${this.renewals.days}`;
    },

    async fetchCohortValue() {
        try {
            const res = await fetch(`/api/metrics/cohort-value?cohorts=12&${this.periodQuery()}`, { headers: { Accept: 'application/json' } });
            if (res.ok) this.cohortValue = await res.json();
        } catch (_) { /* non-critical */ }
    },

    /**
     * On Hold split by why it is paused (the two always add up to On Hold),
     * plus the dormant ones: the part that will never churn on its own.
     */
    onHoldNote() {
        const m = this.metrics ?? {};
        const parts = [];
        if (m.on_hold_manual !== undefined) {
            parts.push(`${this.value('on_hold_manual')} paused manually`, `${this.value('on_hold_payment_due')} payment pending`);
        }
        const d = m.on_hold_dormant ?? 0;
        if (d) parts.push(`${d} dormant 1.5 cycles+`);
        return parts.length ? parts.join(' · ') : 'live state, as of the period end';
    },

    /** ARPU's own denominator, so ARPU × it visibly equals MRR. */
    arpuNote() {
        const m = this.metrics ?? {};
        if (m.paying_subscribers === undefined) return '';
        return `${this.value('paying_subscribers')} paying of ${this.value('subscribers_active')} active, per month`;
    },

    /** What the Revenue at Risk figure is made of. */
    revenueAtRiskNote() {
        const m = this.metrics ?? {};
        if (m.revenue_at_risk_dormant === undefined) return '';
        return `${this.money(m.revenue_at_risk_dormant)}/mo dormant + ${this.money(m.revenue_at_risk_failed_renewals)} failed`
            + ` + ${this.money(m.revenue_at_risk_pending_renewals ?? 0)} awaiting payment`;
    },

    /**
     * A segment value as a person reads it. Ad platforms pass a numeric
     * campaign id as utm_campaign; shown raw it reads as a bug.
     */
    segmentName(v) {
        const s = String(v ?? '');
        return /^\d{10,}$/.test(s) ? `Ad campaign …${s.slice(-6)}` : s;
    },

    /**
     * NRR over a year is the opening book a year later, and most monthly
     * subscribers turn over inside a year, so it reads tiny. Say so.
     */
    nrrNote() {
        return this.granularity === 'year' || this.granularity === 'custom'
            ? 'of the opening book, over the whole period: compare monthly'
            : 'of the opening book';
    },

    /** Failed and awaiting payment, from the same rows as the count. */
    failedRenewalsNote() {
        const m = this.metrics ?? {};
        if (m.failed_renewals === undefined) return '';
        return `${this.money(m.revenue_at_risk_failed_renewals ?? 0)} · ${m.renewals_awaiting_payment ?? 0} more awaiting payment`;
    },

    onHoldDormant() {
        return this.metrics.on_hold_dormant ?? 0;
    },

    /** Bar width for the cohort-value column, scaled to the richest cohort. */
    valueBarWidth(row) {
        const peak = Math.max(...(this.cohortValue.rows ?? []).map((r) => r.value_per_subscriber), 0);
        if (!peak || !row.value_per_subscriber) return '0%';
        return `${Math.max(2, (row.value_per_subscriber / peak) * 100).toFixed(1)}%`;
    },

    async fetchChurn() {
        try {
            // /history is /churn plus net churn and NRR per month: the charts
            // and the table below them read from the same rows.
            const res = await fetch(`/api/metrics/history?months=12&${this.periodQuery()}`, { headers: { Accept: 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                this.churn = { rows: data.rows ?? [], coverage: data.end_date_coverage ?? null };
                this.deriveSparks();
                this.$nextTick(() => this.renderHistoryCharts());
            }
        } catch (_) { /* non-critical */ }
    },

    /**
     * Sparklines for the month-walked headline metrics, taken from the history
     * rows already on hand rather than a second pass over the whole book.
     *
     * The in-progress month is dropped: a card showing a number for August
     * beside a line that dives at August is telling two different stories.
     */
    deriveSparks() {
        const closed = (this.churn.rows ?? []).filter((r) => !r.partial);
        const series = (field) => closed.map((r) => r[field]).filter((v) => v !== null && v !== undefined);

        this.sparks = {
            ...this.sparks,
            mrr: series('mrr'),
            net_revenue_retention: series('nrr'),
            monthly_churn_rate_net: series('churn_net'),
        };
    },

    /** The values behind one card's sparkline, or [] when it has none. */
    sparkFor(key) {
        return this.sparks?.[key] ?? [];
    },

    /** Title for the top bar; mirrors the sidebar labels. */
    viewLabel() {
        return ({
            overview: 'Overview',
            subscribers: 'Subscribers',
            retention: 'Retention & Churn',
            acquisition: 'Acquisition',
            customers: 'Customers',
            cohorts: 'Cohort Analysis',
            revenue: 'Revenue & Orders',
            email: 'Email Performance',
        })[this.view] ?? 'Dashboard';
    },

    /** Newest month first, the way you read a history table. */
    churnRows() {
        return [...this.churn.rows].reverse();
    },

    churnRateLabel(rate) {
        return rate === null || rate === undefined ? '—' : `${rate}%`;
    },

    /** Bar width for the inline churn-rate meter, capped at a 25% full scale. */
    churnBarWidth(rate) {
        if (!rate) return '0%';
        const peak = Math.max(...(this.churn.rows ?? []).map((r) => r.churn_rate ?? 0), 1);
        return `${Math.min(100, (rate / peak) * 100).toFixed(1)}%`;
    },

    netChangeLabel(row) {
        const net = row.active_end - row.active_start;
        return net > 0 ? `+${net}` : String(net);
    },

    // --- tenure at churn (how long the period's leavers had been subscribed) ---
    tenure() {
        return this.metrics.tenure_at_churn ?? { total: 0, median_days: null, buckets: [] };
    },

    /**
     * Bars are scaled against the biggest bucket, not against 100%, so the
     * shape of the distribution stays readable when churn is concentrated.
     */
    tenureBarWidth(bucket) {
        const peak = Math.max(...this.tenure().buckets.map((b) => b.count), 0);
        if (!peak || !bucket.count) return '0%';
        return `${Math.max(2, (bucket.count / peak) * 100).toFixed(1)}%`;
    },

    tenureMedianLabel() {
        const d = this.tenure().median_days;
        return d === null || d === undefined ? '—' : `${d} days`;
    },

    // --- drill-down: the individual subscriptions counted as churn ---
    async toggleLost() {
        this.lost.open = !this.lost.open;
        if (!this.lost.open) return;
        // The list sits further down the page: bring it into view so the
        // click visibly does something, then fill it.
        this.$nextTick(() => this.$refs.lostPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        if (this.lost.rows.length === 0) await this.fetchLost();
    },

    async fetchLost() {
        this.lost.loading = true;
        this.lost.error = null;
        try {
            const res = await fetch(`/api/metrics/churned-subscriptions?${this.filterParams().toString()}`, {
                headers: { Accept: 'application/json' },
            });
            // An empty list on failure would read as "nobody churned", which is
            // a claim, not an error state.
            if (!res.ok) throw new Error(`Could not load the list (HTTP ${res.status}).`);
            const data = await res.json();
            this.lost = {
                ...this.lost,
                rows: data.rows ?? [],
                total: data.total ?? 0,
                returned: data.returned ?? 0,
                summary: data.summary ?? {},
            };
        } catch (e) {
            this.lost.error = e.message;
        } finally {
            this.lost.loading = false;
        }
    },

    // --- cancellation form: why people cancelled, and the retention offer ---
    async fetchCancelSurvey() {
        this.cancelSurvey.loading = true;
        this.cancelSurvey.error = null;
        try {
            const res = await fetch(`/api/metrics/cancellation-surveys?${this.filterParams().toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(`Could not load the cancellation form (HTTP ${res.status}).`);
            this.cancelSurvey.data = await res.json();
            this.cancelSurvey.loaded = true;
        } catch (e) {
            this.cancelSurvey.error = e.message;
        } finally {
            this.cancelSurvey.loading = false;
        }
    },

    cs() {
        return this.cancelSurvey.data ?? { surveys: 0, reasons: [], satisfaction: {}, would_return: {}, retention: {}, rows: [] };
    },

    /** Bar width for a reason, scaled to the most common one. */
    cancelReasonWidth(row) {
        const peak = Math.max(...this.cs().reasons.map((r) => r.count), 0);
        return peak ? `${Math.max(2, (row.count / peak) * 100).toFixed(1)}%` : '0%';
    },

    /** Click a reason to list who gave it; click it again to clear. */
    toggleCancelReason(reason) {
        if (this.cancelSurvey.open && this.cancelSurvey.filter === reason) {
            this.cancelSurvey.open = false;
            return;
        }
        this.cancelSurvey.filter = reason;
        this.cancelSurvey.open = true;
    },

    cancelSurveyRows() {
        const f = this.cancelSurvey.filter;
        const rows = this.cs().rows ?? [];
        if (f === 'all') return rows;
        if (f === 'retention') return rows.filter((r) => r.retention_accepted);
        return rows.filter((r) => (r.reason ?? null) === f);
    },

    cancelSurveyExportHref() {
        return `/api/metrics/cancellation-surveys/export?${this.filterParams().toString()}`;
    },

    pretty(slug) {
        if (!slug) return '—';
        const s = String(slug).replace(/[-_]/g, ' ');
        return s.charAt(0).toUpperCase() + s.slice(1);
    },

    // --- drill-down: who is on hold, and why ---
    /** Open the list on a reason; clicking the reason already shown closes it. */
    async showOnHold(filter) {
        if (this.onHold.open && this.onHold.filter === filter) {
            this.onHold.open = false;
            return;
        }
        this.onHold.filter = filter;
        this.onHold.open = true;
        if (!this.onHold.loaded) await this.fetchOnHold();
    },

    async fetchOnHold() {
        this.onHold.loading = true;
        this.onHold.error = null;
        try {
            const res = await fetch(`/api/metrics/on-hold?${this.filterParams().toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(`Could not load the list (HTTP ${res.status}).`);
            const data = await res.json();
            this.onHold = { ...this.onHold, rows: data.rows ?? [], asOf: data.as_of ?? '', loaded: true };
        } catch (e) {
            this.onHold.error = e.message;
        } finally {
            this.onHold.loading = false;
        }
    },

    onHoldRows() {
        const f = this.onHold.filter;
        return f === 'all' ? this.onHold.rows : this.onHold.rows.filter((r) => r.reason === f);
    },

    onHoldReasonLabel(reason) {
        return reason === 'manual' ? 'Paused manually' : 'Payment pending';
    },

    onHoldExportHref() {
        return `/api/metrics/on-hold/export?${this.filterParams().toString()}`;
    },

    /** Share of On Hold in one reason, for the split bar. */
    onHoldShare(key) {
        const total = this.metrics?.on_hold ?? 0;
        return total ? `${((this.metrics?.[key] ?? 0) / total) * 100}%` : '0%';
    },

    lostExportHref() {
        return `/api/metrics/churned-subscriptions/export?${this.filterParams().toString()}`;
    },

    lostSummary() {
        return this.lost.summary ?? {};
    },

    /** When they came back: "switched", "next day", "29d later". */
    returnLabel(r) {
        if (r.returned === null) return 'unknown';
        if (!r.returned) return '\u2014';
        if (r.same_day_switch) return 'switched';
        return r.days_to_return === 0 ? 'next day' : `${r.days_to_return}d later`;
    },

    /**
     * Whether that comeback is still running. A win-back that has since
     * cancelled again is not a recovered customer, so the two facts are shown
     * separately rather than collapsed into one "returned" flag.
     */
    returnStateLabel(r) {
        if (!r.returned || !r.returned_status) return '';
        return r.returned_status === 'active' ? 'still active' : `now ${r.returned_status}`;
    },

    returnStateClass(r) {
        return r.returned_status === 'active'
            ? 'bg-emerald-50 text-emerald-700'
            : 'bg-slate-100 text-slate-500';
    },

    returnBadgeClass(r) {
        if (r.returned === null) return 'bg-slate-100 text-slate-400';
        if (!r.returned) return 'text-slate-300';
        // A same-day restart is a plan change, not a recovered customer.
        if (r.same_day_switch) return 'bg-sky-50 text-sky-700';
        return 'bg-emerald-50 text-emerald-700';
    },

    /**
     * A stored "Y-m-d H:i:s" GMT stamp as an instant. Dates are shown on the
     * UK calendar: 23:30 GMT on 30 Sep is 1 Oct to the business.
     */
    gmtInstant(value) {
        if (!value) return null;
        const d = new Date(`${String(value).replace(' ', 'T')}Z`);
        return Number.isNaN(d.getTime()) ? null : d;
    },

    /** Short date for the drill-down table. */
    shortDate(value) {
        const d = this.gmtInstant(value);
        if (!d) return value ? String(value) : '—';
        return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: '2-digit', timeZone: 'Europe/London' });
    },

    // --- one-time -> subscription upsell list ---
    upsellParams() {
        const p = new URLSearchParams(this.periodQuery());
        p.set('conversions_only', this.upsellConversionsOnly ? '1' : '0');
        p.set('include_same_day', this.upsellIncludeSameDay ? '1' : '0');
        return p;
    },

    async fetchUpsell() {
        this.upsellLoading = true;
        this.upsellError = null;
        try {
            const p = this.upsellParams();
            p.set('limit', '500');
            const res = await fetch(`/api/metrics/one-time-to-subscription?${p.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            // Never fall back to an empty list on failure — a silent 0 reads as
            // "nobody converted", which is a very different claim.
            if (!res.ok) throw new Error(`Could not load the list (HTTP ${res.status}).`);
            const data = await res.json();
            this.upsell = { rows: data.customers ?? [], summary: data.summary ?? {}, total: data.total ?? 0 };
            this.upsellShown = 25;
        } catch (e) {
            this.upsellError = e.message ?? 'Could not load the list.';
            this.upsell = { rows: [], summary: {}, total: 0 };
        } finally {
            this.upsellLoading = false;
        }
    },

    upsellExportHref() {
        return `/api/metrics/one-time-to-subscription/export?${this.upsellParams().toString()}`;
    },

    /** Search-filtered rows (email / source / customer id / subscription id). */
    upsellMatches() {
        const q = this.upsellSearch.trim().toLowerCase();
        if (!q) return this.upsell.rows;
        return this.upsell.rows.filter((r) =>
            (r.email ?? '').toLowerCase().includes(q)
            || (r.one_time_source ?? '').toLowerCase().includes(q)
            || (r.one_time_campaign ?? '').toLowerCase().includes(q)
            || String(r.customer_id ?? '').includes(q)
            || String(r.subscription_id ?? '').includes(q));
    },

    /**
     * The medium / campaign / attribution bucket shown under the source.
     * Anything that merely repeats the source itself is dropped, so a row
     * reading "google" does not get a second line reading "google".
     */
    upsellSourceDetail(c) {
        const source = (c.one_time_source ?? '').toLowerCase();
        const parts = [c.one_time_medium, c.one_time_campaign, c.one_time_attribution]
            .filter((v) => v && v.toLowerCase() !== 'null' && v.toLowerCase() !== source);
        return [...new Set(parts)].join(' · ');
    },

    upsellVisible() {
        return this.upsellMatches().slice(0, this.upsellShown);
    },

    /** Format a stored "Y-m-d H:i:s" GMT stamp as its UK calendar date. */
    dateLabel(value) {
        const d = this.gmtInstant(value);
        if (!d) return value ? String(value) : '—';
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Europe/London' });
    },

    daysLabel(days) {
        if (days === null || days === undefined) return '—';
        if (days === 0) return 'same day';
        return `${new Intl.NumberFormat('en-GB').format(days)} day${days === 1 ? '' : 's'}`;
    },

    subStatusClass(status) {
        return {
            active: 'bg-emerald-50 text-emerald-700',
            'on-hold': 'bg-amber-50 text-amber-700',
            cancelled: 'bg-rose-50 text-rose-700',
            'pending-cancel': 'bg-orange-50 text-orange-700',
            expired: 'bg-slate-100 text-slate-600',
            pending: 'bg-sky-50 text-sky-700',
        }[status] ?? 'bg-slate-100 text-slate-600';
    },

    /**
     * The trend follows the selected period: it ends where the period ends.
     * Month mode fetches 24 months (12 shown, 12 more for the year-earlier
     * line), week mode 26 weeks (13 shown); a range is used as given. Year
     * mode keeps every year, which is the point of a yearly trend.
     *
     * @returns {[string, string] | null} [from, to] as Y-m-d, inclusive
     */
    trendWindow() {
        const pad = (n) => String(n).padStart(2, '0');
        const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        if (this.granularity === 'month') {
            return [iso(new Date(this.year, this.month - 24, 1)), iso(new Date(this.year, this.month, 0))];
        }
        if (this.granularity === 'week') {
            const end = new Date(this.year, this.month - 1, Math.min(this.week * 7, new Date(this.year, this.month, 0).getDate()));
            const start = new Date(end);
            start.setDate(start.getDate() - 7 * 26 + 1);
            return [iso(start), iso(end)];
        }
        if (this.granularity === 'custom' && this.from && this.to) return [this.from, this.to];
        return null;
    },

    /** Buckets the chart shows; the rest of the window only feeds the year-earlier line. */
    trendShown() {
        return { month: 12, week: 13 }[this.granularity] ?? Infinity;
    },

    /** A bucket key as a person reads it: 2026-03 -> Mar 26, 2026-W10 -> Wk 10 '26. */
    bucketLabel(key) {
        const k = String(key);
        if (/^\d{4}-\d{2}$/.test(k)) return this.cohortMonthLabel(k);
        const w = k.match(/^(\d{4})-W(\d{2})$/);
        if (w) return `Wk ${+w[2]} '${w[1].slice(2)}`;
        if (/^\d{4}-\d{2}-\d{2}$/.test(k)) {
            const [y, m, d] = k.split('-');
            return new Date(+y, +m - 1, +d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
        }
        return k;
    },

    async fetchTrend() {
        const p = new URLSearchParams({ metric: this.trendMetric, granularity: this.granularity });
        const window = this.trendWindow();
        if (window) {
            p.set('from', window[0]);
            p.set('to', window[1]);
        }
        if (this.trendBreakdown) p.set('breakdown', this.trendBreakdown);
        const res = await fetch(`/api/metrics/trend?${p.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) throw new Error('Failed to load trend.');
        const data = await res.json();
        this.renderChart(data);
    },

    // Split-trend series colours, in plotting order (brand palette).
    seriesColors: ['#d46681', '#61bac0', '#e4b450', '#4a9aa0', '#a23e58', '#94a3b8'],

    /** A trend value in its own unit — money, a rate, or a plain count. */
    /** Chart types the trend offers. Counts read better as bars. */
    trendTypeOptions() {
        return [{ value: 'line', label: 'Line' }, { value: 'bar', label: 'Bars' }];
    },

    setTrendType(type) {
        this.trendType = type;
        this.fetchTrend().catch(() => {});
    },

    toggleTrendYoY() {
        this.trendYoY = !this.trendYoY;
        this.fetchTrend().catch(() => {});
    },

    /** Enough history for a year-on-year overlay to have anything to say. */
    canCompareYear() {
        return (this.chartLabels ?? []).length > 12 && this.granularity === 'month';
    },

    trendValueLabel(v, unit) {
        if (v === null || v === undefined) return '—';
        if (unit === 'currency') return this.money(v);
        if (unit === 'percent') return `${v}%`;
        return new Intl.NumberFormat('en-GB').format(v);
    },

    /** The same, shortened: an axis has no room for £4,984.16 twelve times. */
    axisLabel(v, unit) {
        if (unit === 'currency') {
            return new Intl.NumberFormat('en-GB', {
                style: 'currency', currency: 'GBP', notation: 'compact', maximumFractionDigits: 1,
            }).format(v || 0);
        }
        if (unit === 'percent') return `${v}%`;
        return new Intl.NumberFormat('en-GB', { notation: 'compact' }).format(v || 0);
    },

    renderChart(data) {
        const ctx = this.$refs.trendCanvas;
        if (!ctx) return;

        const unit = data.unit ?? 'count';
        // One shape either way: an unsplit trend is a single series.
        const series = (data.series ?? []).length
            ? data.series
            : [{ label: data.label ?? this.trendMetricLabel(), values: data.values ?? [] }];
        const split = !!data.breakdown;

        this.trendOther = data.other_segments ?? 0;
        this.chartLabels = data.labels ?? [];

        // Only the buckets up to the period are shown; the earlier ones in the
        // window are there for the year-earlier line.
        const allLabels = data.labels ?? [];
        const from = Math.max(0, allLabels.length - this.trendShown());
        const shownKeys = allLabels.slice(from);

        // Which point is a bucket still filling up, so the last segment can be
        // drawn dashed instead of reading as a collapse.
        const partialAt = shownKeys.indexOf(data.partial_bucket);
        const partialSegment = partialAt >= 0
            ? { borderDash: (c) => (c.p1DataIndex === partialAt ? [5, 4] : undefined) }
            : {};

        // Recreate rather than mutate config.type — changing a chart's type at
        // runtime is unreliable in Chart.js v4.
        if (this.chart) {
            this.chart.destroy();
            this.chart = null;
        }

        this.chart = new window.Chart(ctx, {
            type: this.trendType,
            data: {
                labels: shownKeys.map((k) => this.bucketLabel(k)),
                datasets: series.map((s, i) => {
                    const color = this.seriesColors[i % this.seriesColors.length];

                    return {
                        label: s.label,
                        data: (s.values ?? []).slice(from),
                        borderColor: color,
                        backgroundColor: split ? color : 'rgba(212, 102, 129, 0.22)',
                        tension: 0.3,
                        // One line reads well as an area; six areas drawn over
                        // each other read as mud.
                        fill: !split,
                        borderWidth: 2,
                        pointRadius: split ? 2 : 3,
                        // Ratios and net revenue are null where the month has
                        // no denominator; join across rather than break.
                        spanGaps: true,
                        segment: partialSegment,
                    };
                }).concat(this.yoyDataset(data, split, from)),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10, usePointStyle: true } },
                    tooltip: {
                        callbacks: { label: (c) => `${c.dataset.label}: ${this.trendValueLabel(c.parsed.y, unit)}` },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    // A rate lives in a narrow band near its own level; forcing
                    // its axis to zero flattens every move that matters.
                    y: { beginAtZero: unit !== 'percent', ticks: { callback: (v) => this.axisLabel(v, unit) } },
                },
            },
        });
    },

    /**
     * The same metric a year earlier, laid over this one.
     *
     * Built by shifting the series twelve buckets rather than by a second
     * query: the trend already spans all the data. Only meaningful unsplit —
     * six channels against six ghosts is unreadable.
     */
    yoyDataset(data, split, from = 0) {
        if (!this.trendYoY || split || this.granularity !== 'month') return [];

        const values = data.values ?? [];
        if (values.length <= 12) return [];

        const shifted = values.map((_, i) => (i >= 12 ? values[i - 12] : null)).slice(from);

        return [{
            label: 'Same month last year',
            data: shifted,
            borderColor: '#cbd5e1',
            backgroundColor: 'rgba(203, 213, 225, 0.25)',
            borderWidth: 1.5,
            borderDash: [4, 3],
            fill: false,
            tension: 0.3,
            pointRadius: 0,
            spanGaps: true,
        }];
    },

    trendMetricLabel() {
        const found = (config.trendMetrics ?? []).find((m) => m.key === this.trendMetric);
        return found ? found.label : this.trendMetric;
    },

    // --- formatting helpers used by the Blade cards ---
    value(key) {
        const v = this.metrics?.[key];
        if (v === null || v === undefined) return '—';
        if (this.currencyKeys.includes(key)) {
            return this.money(v);
        }
        if (this.percentKeys.includes(key)) {
            return `${v}%`;
        }
        return new Intl.NumberFormat('en-GB').format(v);
    },

    /**
     * The instant the snapshot cards are measured at, as a date a person reads.
     *
     * Read from the server's `snapshot_at`, never the period end: a period
     * still in progress is measured at the data's own timestamp, so October
     * reads "as of 08 Oct", not "as of 31 Oct". When the period is complete,
     * `snapshot_at` is its exclusive end (1 May for April), shown as the last
     * day actually inside it.
     */
    periodEndNote() {
        const at = this.metrics?.snapshot_at;
        if (!at) return '';
        const [date, time = '00:00:00'] = String(at).split(' ');
        const [y, m, d] = date.split('-');
        if (!y || !m || !d) return '';
        const [hh, mm] = time.split(':');
        const fmt = { day: '2-digit', month: 'short', year: 'numeric' };

        if (this.metrics.snapshot_capped) {
            const when = new Date(+y, +m - 1, +d, +hh, +mm);
            return `as of ${when.toLocaleDateString('en-GB', fmt)}, ${String(hh).padStart(2, '0')}:${mm}`;
        }

        return `as of ${new Date(+y, +m - 1, +d - 1).toLocaleDateString('en-GB', fmt)}`;
    },

    /**
     * When the selected period runs past the data, say where the data stops.
     * An October that has only been imported up to the 8th otherwise shows
     * the rest of the month as zeros that look like a collapse.
     */
    dataEndsNote() {
        if (!this.metrics?.snapshot_capped || !this.metrics.snapshot_at) return '';
        const [y, m, d] = String(this.metrics.snapshot_at).split(' ')[0].split('-');
        const when = new Date(+y, +m - 1, +d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
        return `Data ends ${when}. Figures after this are not real zeros.`;
    },

    // --- sparklines (inline SVG path from a values array) ---
    sparkPath(values) {
        if (!values || values.length < 2) return '';
        const w = 100, h = 28;
        const max = Math.max(...values), min = Math.min(...values);
        const range = max - min || 1;
        const step = w / (values.length - 1);
        return values
            .map((v, i) => `${i === 0 ? 'M' : 'L'}${(i * step).toFixed(1)},${(h - ((v - min) / range) * h).toFixed(1)}`)
            .join(' ');
    },

    // --- donut charts ---
    // status key => colour (brand palette; must match the donut dataset order)
    statusColors: {
        active: '#61bac0', 'on-hold': '#e4b450', cancelled: '#d46681',
        'pending-cancel': '#a23e58', expired: '#94a3b8', pending: '#4a9aa0',
    },

    // Hovered slice per donut, read by the centre label. A doughnut has a hole
    // the size of a tooltip already; floating one over the chart just covers
    // the neighbouring slices.
    donutHover: { revenue: null },

    /** Shared doughnut options: no tooltip, hover reported to the centre. */
    donutOptions(key) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            onHover: (event, elements, chart) => {
                const el = elements[0];

                if (!el) {
                    this.donutHover[key] = null;

                    return;
                }

                const ds = chart.data.datasets[0];
                this.donutHover[key] = {
                    label: chart.data.labels[el.index],
                    value: ds.data[el.index],
                    color: ds.backgroundColor[el.index],
                };
            },
        };
    },

    /** Chart.js reports no hover once the pointer leaves the canvas entirely. */
    clearDonut(key) {
        this.donutHover[key] = null;
    },

    // Statuses a subscription can currently be in. `cancelled`/`expired` are
    // cumulative history and are reported separately rather than plotted
    // alongside these — see partials/status-mix.
    liveStatuses: ['active', 'on-hold', 'pending-cancel', 'pending'],

    liveBookTotal() {
        return this.liveStatusRows().reduce((n, r) => n + r.count, 0);
    },

    // WooCommerce's slugs read badly: `pending` is a subscription waiting for
    // its first payment, which is nothing like `pending-cancel`.
    statusLabels: {
        active: 'Active', 'on-hold': 'On hold', pending: 'Awaiting payment',
        'pending-cancel': 'Pending cancellation', cancelled: 'Cancelled', expired: 'Expired',
    },

    statusLabel(st) {
        return this.statusLabels[st] ?? String(st).replace('-', ' ');
    },

    /**
     * Live states with a share of the live book, biggest first. Zeros are
     * dropped -- except the two pending states, which are always listed so
     * "Awaiting payment" and "Pending cancellation" are never confused by one
     * of them being missing.
     */
    liveStatusRows() {
        const b = this.metrics.subscription_status_breakdown || {};
        const always = ['pending', 'pending-cancel'];
        const rows = this.liveStatuses
            .filter((st) => (b[st] ?? 0) > 0 || always.includes(st))
            .map((st) => ({ status: st, label: this.statusLabel(st), count: b[st] ?? 0, color: this.statusColors[st] || '#cbd5e1' }));
        const total = rows.reduce((n, r) => n + r.count, 0) || 1;

        return rows
            .map((r) => ({ ...r, pct: Math.round((r.count / total) * 1000) / 10 }))
            .sort((a, z) => z.count - a.count);
    },

    endedStatusTotal() {
        const b = this.metrics.subscription_status_breakdown || {};

        return Object.entries(b)
            .filter(([st]) => ! this.liveStatuses.includes(st))
            .reduce((n, [, v]) => n + v, 0);
    },

    /**
     * Charts render at zero size inside a hidden view, so a view that was not
     * on screen when the data arrived shows a blank or clipped canvas. Redraw
     * on the way in.
     */
    renderChartsFor(view) {
        this.$nextTick(() => {
            if (view === 'overview') this.fetchTrend().catch(() => {});
            if (view === 'revenue') { this.renderRevenueDonut(); this.renderMrrChart(); }
            if (view === 'subscribers' || view === 'retention') this.renderHistoryCharts();
        });
    },

    // --- monthly history charts (growth, churn rate, NRR) ---
    historyRows() {
        return this.churn.rows ?? [];
    },

    historyLabels() {
        return this.historyRows().map((r) => this.cohortMonthLabel(r.month));
    },

    /** The trailing month, when the data stops part-way through it. */
    partialMonthLabel() {
        const rows = this.historyRows();
        const last = rows[rows.length - 1];
        return last?.partial ? this.cohortMonthLabel(last.month) : null;
    },

    /**
     * Dash the final segment of a line when that month is still filling up.
     * The point is real but incomplete; drawn solid it reads as a collapse.
     */
    partialSegment() {
        const rows = this.historyRows();
        const last = rows.length - 1;
        return {
            borderDash: (ctx) => (last >= 0 && rows[last]?.partial && ctx.p1DataIndex === last ? [5, 4] : undefined),
        };
    },

    /** Bars get the same treatment as the dashed segment: faded, not missing. */
    barColors(solid, faded) {
        return this.historyRows().map((r) => (r.partial ? faded : solid));
    },

    /**
     * Trailing n-point mean, aligned to the input.
     *
     * At 50-75 sign-ups a month a single bad fortnight moves the rate by ten
     * points, so the month-to-month line says more about sample size than
     * about behaviour. The average is drawn over the raw line, never instead
     * of it -- the real months stay visible.
     */
    rollingMean(values, window = 3) {
        return values.map((_, i) => {
            const slice = values.slice(Math.max(0, i - window + 1), i + 1).filter((v) => v !== null && v !== undefined);
            if (slice.length < window) return null;   // no half-formed averages

            return Math.round((slice.reduce((a, b) => a + b, 0) / slice.length) * 10) / 10;
        });
    },

    /** The 3-month average drawn behind a rate line, when smoothing is on. */
    smoothedDataset(label, values, color) {
        return {
            label: `${label} · 3-mo avg`,
            data: this.rollingMean(values),
            borderColor: color,
            borderWidth: 3,
            borderDash: [],
            fill: false,
            tension: 0.4,
            pointRadius: 0,
            spanGaps: true,
            order: 5,
        };
    },

    toggleSmoothing() {
        this.smoothRates = !this.smoothRates;
        this.renderChurnRateChart();
        this.renderNrrChart();
    },

    /** Shared axis styling for the two percentage charts. */
    percentScales(beginAtZero) {
        return {
            x: { grid: { display: false } },
            y: { beginAtZero, ticks: { callback: (v) => `${v}%` } },
        };
    },

    renderHistoryCharts() {
        this.renderGrowthChart();
        this.renderChurnRateChart();
        this.renderNrrChart();
        this.renderMrrChart();
    },

    /**
     * Recurring revenue month by month, with what one subscriber pays beside
     * it. MRR is those two multiplied together, so plotting only the total
     * leaves "we grew" and "we put prices up" looking identical.
     */
    renderMrrChart() {
        const ctx = this.$refs.mrrCanvas;
        const rows = this.historyRows();
        if (!ctx || !rows.length) return;

        if (this.mrrChart) this.mrrChart.destroy();
        this.mrrChart = new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: this.historyLabels(),
                datasets: [
                    {
                        label: 'MRR',
                        data: rows.map((r) => r.mrr),
                        borderColor: '#61bac0',
                        backgroundColor: 'rgba(97, 186, 192, 0.18)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2,
                        spanGaps: true,
                        segment: this.partialSegment(),
                    },
                    {
                        label: 'Per subscriber',
                        data: rows.map((r) => r.arpu),
                        yAxisID: 'per',
                        borderColor: '#e4b450',
                        borderWidth: 1.5,
                        fill: false,
                        tension: 0.3,
                        pointRadius: 0,
                        spanGaps: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10, usePointStyle: true } },
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${this.money(c.parsed.y)}` } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { callback: (v) => this.axisLabel(v, 'currency') } },
                    per: {
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false },
                        ticks: { callback: (v) => this.axisLabel(v, 'currency') },
                    },
                },
            },
        });
    },

    /**
     * The growth engine in one picture: sign-ups above the axis, losses below,
     * and the size of the book they add up to as a line on its own scale.
     */
    renderGrowthChart() {
        const ctx = this.$refs.growthCanvas;
        const rows = this.historyRows();
        if (!ctx || !rows.length) return;

        if (this.growthChart) this.growthChart.destroy();
        this.growthChart = new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: this.historyLabels(),
                datasets: [
                    {
                        label: 'Active at month end',
                        type: 'line',
                        data: rows.map((r) => r.active_end),
                        yAxisID: 'level',
                        borderColor: '#334155',
                        backgroundColor: '#334155',
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: 2,
                        segment: this.partialSegment(),
                        order: 0,
                    },
                    {
                        label: 'New',
                        data: rows.map((r) => r.new),
                        backgroundColor: this.barColors('#61bac0', 'rgba(97, 186, 192, 0.35)'),
                        borderRadius: 3,
                        order: 1,
                    },
                    {
                        // Below the axis on purpose: the month's gain and loss
                        // read as one shape instead of two columns to subtract.
                        label: 'Churned',
                        data: rows.map((r) => -r.churned),
                        backgroundColor: this.barColors('#d46681', 'rgba(212, 102, 129, 0.35)'),
                        borderRadius: 3,
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10, usePointStyle: true } },
                    // Churn is plotted negative; reporting it that way in the
                    // tooltip would read as a negative number of people.
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${Math.abs(c.parsed.y)}` } },
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, title: { display: true, text: 'New / churned' } },
                    level: {
                        position: 'right',
                        beginAtZero: true,
                        grid: { display: false },
                        title: { display: true, text: 'Active' },
                    },
                },
            },
        });
    },

    /** Monthly churn: real losses solid, gross (incl. never-billed) dashed. */
    renderChurnRateChart() {
        const ctx = this.$refs.churnRateCanvas;
        const rows = this.historyRows();
        if (!ctx || !rows.length) return;

        if (this.churnRateChart) this.churnRateChart.destroy();
        this.churnRateChart = new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: this.historyLabels(),
                datasets: [
                    {
                        label: 'Real churn',
                        data: rows.map((r) => r.churn_net),
                        borderColor: '#d46681',
                        backgroundColor: 'rgba(212, 102, 129, 0.15)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2,
                        spanGaps: true,
                        segment: this.partialSegment(),
                    },
                    {
                        label: 'Gross',
                        data: rows.map((r) => r.churn_rate),
                        borderColor: '#cbd5e1',
                        borderDash: [4, 3],
                        borderWidth: 1.5,
                        fill: false,
                        tension: 0.3,
                        pointRadius: 0,
                        spanGaps: true,
                    },
                ].concat(this.smoothRates
                    ? [this.smoothedDataset('Real churn', rows.map((r) => r.churn_net), 'rgba(162, 62, 88, 0.45)')]
                    : []),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10, usePointStyle: true } },
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${c.parsed.y}%` } },
                },
                scales: this.percentScales(true),
            },
        });
    },

    /** NRR against the 100% line: below it the book leaks faster than it grows. */
    renderNrrChart() {
        const ctx = this.$refs.nrrCanvas;
        const rows = this.historyRows();
        if (!ctx || !rows.length) return;

        if (this.nrrChart) this.nrrChart.destroy();
        this.nrrChart = new window.Chart(ctx, {
            type: 'line',
            data: {
                labels: this.historyLabels(),
                datasets: [
                    {
                        label: 'Net revenue retention',
                        data: rows.map((r) => r.nrr),
                        borderColor: '#61bac0',
                        backgroundColor: 'rgba(97, 186, 192, 0.16)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2,
                        spanGaps: true,
                        segment: this.partialSegment(),
                    },
                    {
                        label: 'Break-even',
                        data: rows.map(() => 100),
                        borderColor: '#94a3b8',
                        borderDash: [4, 3],
                        borderWidth: 1.5,
                        fill: false,
                        pointRadius: 0,
                    },
                ].concat(this.smoothRates
                    ? [this.smoothedDataset('NRR', rows.map((r) => r.nrr), 'rgba(74, 154, 160, 0.5)')]
                    : []),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, labels: { boxWidth: 10, usePointStyle: true } },
                    tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${c.parsed.y}%` } },
                },
                // Not zero-based: NRR lives near 100, and a 0-100 axis flattens
                // every move that matters into one straight line.
                scales: this.percentScales(false),
            },
        });
    },

    renderRevenueDonut() {
        const ctx = this.$refs.revenueCanvas;
        if (!ctx) return;
        const data = [this.metrics.subscription_revenue || 0, this.metrics.one_time_revenue || 0];
        if (this.revenueChart) this.revenueChart.destroy();
        this.revenueChart = new window.Chart(ctx, {
            type: 'doughnut',
            data: { labels: ['Subscription', 'One-time'], datasets: [{ data, backgroundColor: ['#d46681', '#61bac0'], borderWidth: 0, hoverOffset: 6 }] },
            options: this.donutOptions('revenue'),
        });
    },

    /** Percentage share of a value within a whole (rounded). */
    share(part, whole) {
        return whole > 0 ? Math.round((part / whole) * 100) : 0;
    },

    money(v) {
        return new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(v || 0);
    },

    // --- Klaviyo ---
    csrf() {
        return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '';
    },

    async fetchKlaviyo(poll = false) {
        if (!poll) { this.klaviyo.state = 'loading'; this.klaviyoPolls = 0; }
        try {
            const res = await fetch(`/api/klaviyo/tiles?${this.filterParams().toString()}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error('Failed to load Klaviyo metrics.');
            const data = await res.json();
            this.klaviyo = {
                state: data.state,
                tiles: data.tiles ?? {},
                syncedAt: data.synced_at ?? null,
                error: data.error ?? null,
                revision: data.revision ?? '',
                configured: !!data.configured,
            };
            // While a sync is in flight, poll for the result (syncs can be slow
            // due to Klaviyo's report rate limits).
            if (data.state === 'syncing' && this.klaviyoPolls < 10) {
                this.klaviyoPolls++;
                setTimeout(() => this.fetchKlaviyo(true), 8000);
            }
        } catch (e) {
            this.klaviyo = { ...this.klaviyo, state: 'error', error: e.message };
        }
    },

    async refreshKlaviyo() {
        this.klaviyoRefreshing = true;
        try {
            await fetch(`/api/klaviyo/refresh?${this.filterParams().toString()}`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf() },
            });
            this.klaviyo.state = 'syncing';
            this.klaviyoPolls = 0;
            setTimeout(() => this.fetchKlaviyo(true), 4000);
        } catch (_) {
            this.klaviyo = { ...this.klaviyo, state: 'error', error: 'Could not start a refresh.' };
        } finally {
            this.klaviyoRefreshing = false;
        }
    },

    klaviyoValue(key) {
        const v = (this.klaviyo.tiles ?? {})[key];
        if (v === null || v === undefined) return '—';
        if (['revenue', 'sub_created_revenue', 'sub_renewal_revenue', 'flow_revenue', 'flow_sub_created_revenue', 'flow_sub_renewal_revenue'].includes(key)) return this.money(v);
        if (['delivery_rate', 'open_rate', 'click_rate', 'flow_delivery_rate', 'flow_open_rate', 'flow_click_rate'].includes(key)) return `${v}%`;
        return new Intl.NumberFormat('en-GB').format(v);
    },

    /** The cells for the cohort grid's current view; null = not happened yet. */
    cohortCells(row) {
        return (this.cohortMode === 'activity' ? row.activity : row.cells) ?? [];
    },

    // --- cohort heatmap cell styling ---
    cohortStyle(pct) {
        const alpha = pct > 0 ? (pct / 100) * 0.82 + 0.08 : 0;
        return `background-color: rgba(212,102,129,${alpha.toFixed(2)}); color: ${pct > 75 ? '#ffffff' : '#334155'};`;
    },

    cohortMonthLabel(ym) {
        const [y, m] = String(ym).split('-');
        if (!y || !m) return String(ym);
        return new Date(y, m - 1, 1).toLocaleString('en-GB', { month: 'short', year: '2-digit' });
    },

    /** The month the 12-month history ends at (the selected period's month). */
    historyEndLabel() {
        const rows = this.churn.rows ?? [];
        return rows.length ? this.cohortMonthLabel(rows[rows.length - 1].month) : '…';
    },

    /** The newest cohort shown (cohort tables stop at the selected period). */
    cohortsEndLabel() {
        const months = (this.cohortValue.rows ?? []).filter((r) => !r.rollup).map((r) => r.cohort);
        return months.length ? this.cohortMonthLabel(months[0]) : '…';
    },

    /** The rolled-up row of every cohort older than the table shows. */
    earlierCohortLabel(row) {
        return row.from && row.to
            ? `Earlier (${this.cohortMonthLabel(row.from)} – ${this.cohortMonthLabel(row.to)})`
            : 'Earlier';
    },

    // --- reporting ---
    periodSummary() {
        const m = this.metrics;
        if (!m || !Object.keys(m).length) return '';
        return `${this.periodLabel}: ${this.value('new_subscribers')} new subscribers, `
            + `${this.value('churned_net_of_failed')} lost (real churn ${this.value('monthly_churn_rate_net')} of `
            + `${this.value('churn_base')} active at the start or joining), ${this.value('total_revenue')} revenue from `
            + `${this.value('unique_customers')} paying customers.`;
    },

    copySummary() {
        navigator.clipboard?.writeText(this.periodSummary());
        this.copied = true;
        setTimeout(() => { this.copied = false; }, 1800);
    },

    exportHref() {
        return this.periodProblem() ? null : `/api/metrics/export?${this.filterParams().toString()}`;
    },

    clientReportHref() {
        return this.periodProblem() ? null : `/report/client?${this.filterParams().toString()}`;
    },

    change(key) {
        const c = this.comparison?.[key];
        if (!c) return null;
        return c.change; // number | null (null = new, no baseline)
    },

    changeLabel(key) {
        const c = this.change(key);
        if (c === null || c === undefined) {
            return this.comparison ? 'new' : '';
        }
        const sign = c > 0 ? '+' : '';
        return `${sign}${c}%`;
    },

    changeArrow(key) {
        const c = this.change(key);
        if (c === null || c === undefined || c === 0) return '';
        return c > 0 ? '↑' : '↓';
    },

    /**
     * Green for movement in the good direction, red for the bad one.
     *
     * Which way is "good" is per metric: revenue rising is good, churn rising
     * is not. Colouring every increase green paints a worsening churn rate as
     * a win, so the direction comes from the metric table in the blade.
     */
    changeBadgeClass(key) {
        const c = this.change(key);
        if (c === null || c === undefined) return 'bg-slate-100 text-slate-500';
        if (c === 0) return 'bg-slate-100 text-slate-500';

        const dir = (config.directions ?? {})[key] ?? 'flat';
        if (dir === 'flat') return 'bg-slate-100 text-slate-600';

        const better = dir === 'good' ? c > 0 : c < 0;
        return better ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700';
    },

    /** A zero is not news; chips dim themselves rather than compete. */
    isZero(key) {
        const v = this.metrics?.[key];
        return v === 0 || v === '0';
    },

    // --- sticky section nav ---
    activeSection: '',

    /** Highlight whichever section heading is nearest the top of the viewport. */
    trackSections() {
        const ids = Array.from(document.querySelectorAll('[data-section]'));
        if (!ids.length) return;

        const pick = () => {
            let current = ids[0]?.dataset.section ?? '';
            for (const el of ids) {
                if (el.getBoundingClientRect().top <= 120) current = el.dataset.section;
            }
            this.activeSection = current;
        };

        pick();
        window.addEventListener('scroll', pick, { passive: true });
    },

    goToSection(id) {
        document.querySelector(`[data-section="${id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
});
