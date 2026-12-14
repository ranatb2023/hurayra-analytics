/**
 * Search & Ads view: daily trend charts, ranked breakdowns, filters and CSV
 * export for the Search Console and Google Ads snapshots.
 *
 * Mixed into the dashboard component, so `this` is the Alpine scope: the
 * report lives in `googleMarketing`, the panel state in `googleUi`.
 */

const TEAL = '#61bac0';
const TEAL_DEEP = '#3f8f95';

/** Rows below this many impressions make CTR and position too noisy to rank. */
export const SMALL_SAMPLE = 20;

export const googleUiState = () => ({
    gsc: { metric: 'clicks', display: 'chart', list: 'queries', search: '', band: 'all', sort: 'clicks' },
    ads: { metric: 'cost', display: 'chart', search: '', status: 'all', sort: 'cost' },
});

const METRICS = {
    gsc: {
        clicks: { label: 'Clicks', unit: 'count', total: true },
        impressions: { label: 'Impressions', unit: 'count', total: true },
        ctr: { label: 'Click-through rate', unit: 'percent' },
        position: { label: 'Average position', unit: 'position', lowerIsBetter: true },
    },
    ads: {
        cost: { label: 'Spend', unit: 'money', total: true },
        clicks: { label: 'Clicks', unit: 'count', total: true },
        conversions: { label: 'Conversions', unit: 'count', total: true },
        conversions_value: { label: 'Conversion value', unit: 'money', total: true },
        roas: { label: 'ROAS', unit: 'ratio' },
        cpa: { label: 'Cost per conversion', unit: 'money', lowerIsBetter: true },
    },
};

const POSITION_BANDS = {
    all: () => true,
    top3: (p) => p <= 3,
    page1: (p) => p > 3 && p <= 10,
    page2: (p) => p > 10 && p <= 20,
    deep: (p) => p > 20,
};

const AD_STATUS = { ENABLED: 'Active', PAUSED: 'Paused', REMOVED: 'Removed' };

/** Derived Ads ratios. Zero spend or zero conversions is unavailable, never 0. */
function adsRow(row) {
    const cost = (row.cost_micros ?? 0) / 1e6;
    const clicks = row.clicks ?? 0;
    const conversions = row.conversions ?? 0;
    const value = row.conversions_value ?? 0;
    return {
        ...row,
        cost,
        clicks,
        conversions,
        conversions_value: value,
        roas: cost > 0 ? value / cost : null,
        cpa: conversions > 0 ? cost / conversions : null,
        cpc: clicks > 0 ? cost / clicks : null,
        ctr: row.impressions > 0 ? clicks / row.impressions : null,
    };
}

function isoDays(start, end) {
    const days = [];
    const cursor = new Date(`${start}T00:00:00Z`);
    const last = new Date(`${end}T00:00:00Z`);
    while (cursor <= last && days.length < 400) {
        days.push(cursor.toISOString().slice(0, 10));
        cursor.setUTCDate(cursor.getUTCDate() + 1);
    }
    return days;
}

function csvCell(value) {
    let text = value == null ? '' : String(value);
    // A cell that starts like a formula would run in a spreadsheet.
    if (/^[=+\-@\t\r]/.test(text)) text = `'${text}`;
    return /[",\n\r]/.test(text) ? `"${text.replace(/"/g, '""')}"` : text;
}

export default {
    googleMetricDefs(provider) {
        return Object.entries(METRICS[provider]).map(([key, def]) => ({ key, ...def }));
    },

    googleMetricDef(provider, key) {
        return { key, ...METRICS[provider][key] };
    },

    /** One value, formatted for its unit. */
    googleFormat(provider, unit, value) {
        if (value == null || Number.isNaN(value)) return '—';
        switch (unit) {
            case 'percent': return new Intl.NumberFormat('en-GB', { style: 'percent', maximumFractionDigits: 1 }).format(value);
            case 'position': return new Intl.NumberFormat('en-GB', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(value);
            case 'ratio': return `${new Intl.NumberFormat('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value)}×`;
            case 'money': return this.adsMoney(value);
            default: return new Intl.NumberFormat('en-GB', { maximumFractionDigits: 1 }).format(value);
        }
    },

    /** Ads totals for the period with their derived rates. */
    googleAdsTotals() {
        const summary = this.googleMarketing.ads?.summary;
        return summary ? adsRow(summary) : {};
    },

    googleDayLabel(iso, withWeekday = false) {
        if (!iso) return '';
        const date = new Date(`${iso}T00:00:00Z`);
        return date.toLocaleDateString('en-GB', {
            ...(withWeekday ? { weekday: 'short' } : {}), day: 'numeric', month: 'short', timeZone: 'UTC',
        });
    },

    /**
     * Every day of the shown range, oldest first. A day Google returned no row
     * for has no clicks or spend, but its rates are unavailable, not zero.
     */
    googleDaily(provider) {
        const report = this.googleMarketing[provider] ?? {};
        const [start, end] = report.date_range ?? [];
        if (!start || !end) return [];
        const byDate = new Map((report.daily ?? []).map((row) => [row.date, row]));

        return isoDays(start, end).map((date) => {
            const row = byDate.get(date);
            if (provider === 'gsc') {
                return row
                    ? { date, clicks: row.clicks, impressions: row.impressions, ctr: row.impressions > 0 ? row.ctr : null, position: row.impressions > 0 ? row.position : null }
                    : { date, clicks: 0, impressions: 0, ctr: null, position: null };
            }
            return adsRow(row ?? { date, cost_micros: 0, impressions: 0, clicks: 0, conversions: 0, conversions_value: 0 });
        });
    },

    /** Search Console's last days are preliminary and still change. */
    googleIsPartial(provider, date) {
        const from = this.googleMarketing[provider]?.incomplete_from;
        return provider === 'gsc' && !!from && date >= from;
    },

    /** The headline beside the chart: the period figure and its best day. */
    googleTrendSummary(provider) {
        const ui = this.googleUi[provider];
        const def = this.googleMetricDef(provider, ui.metric);
        const rows = this.googleDaily(provider);
        const report = this.googleMarketing[provider] ?? {};
        const summary = provider === 'ads' && report.summary ? adsRow(report.summary) : report.summary;
        const value = summary?.[ui.metric] ?? null;

        const candidates = rows.filter((row) => row[ui.metric] != null && (def.total ? row[ui.metric] > 0 : true));
        const best = candidates.reduce((pick, row) => {
            if (!pick) return row;
            return def.lowerIsBetter ? (row[ui.metric] < pick[ui.metric] ? row : pick) : (row[ui.metric] > pick[ui.metric] ? row : pick);
        }, null);
        const days = rows.length;

        return {
            label: def.total ? `Total ${def.label.toLowerCase()}` : def.label,
            value: this.googleFormat(provider, def.unit, value),
            perDay: def.total && days ? `${this.googleFormat(provider, def.unit, (value ?? 0) / days)} a day` : (def.lowerIsBetter ? 'Lower is better' : ''),
            best: best ? `${def.lowerIsBetter ? 'Best' : 'Peak'} ${this.googleDayLabel(best.date)} · ${this.googleFormat(provider, def.unit, best[ui.metric])}` : '',
        };
    },

    /** Draw or redraw a provider's daily chart. Called from x-effect. */
    drawGoogleTrend(provider, canvas) {
        // Read every input here, not in the tick, so x-effect tracks them.
        const ui = this.googleUi[provider];
        const { metric } = ui;
        const rows = this.googleDaily(provider);
        const visible = this.view === 'marketing' && ui.display === 'chart';
        this.$nextTick(() => {
            if (!visible || !canvas.getClientRects().length) return;
            this.renderGoogleTrend(provider, canvas, rows, metric);
        });
    },

    renderGoogleTrend(provider, canvas, rows, metric) {
        const def = this.googleMetricDef(provider, metric);
        window.Chart.getChart(canvas)?.destroy();
        if (!rows.length) return;

        const values = rows.map((row) => row[metric]);
        const partial = rows.map((row) => this.googleIsPartial(provider, row.date));
        const asBars = !!def.total;
        const solid = asBars ? TEAL : TEAL_DEEP;
        const striped = this.stripedFill(canvas, TEAL, 'rgba(97, 186, 192, 0.22)');
        const format = (value) => this.googleFormat(provider, def.unit, value);

        const dataset = asBars
            ? {
                label: def.label,
                data: values,
                backgroundColor: partial.map((p) => (p ? striped : TEAL)),
                hoverBackgroundColor: partial.map((p) => (p ? striped : TEAL_DEEP)),
                borderRadius: 4,
                borderSkipped: 'start',
                maxBarThickness: 22,
                categoryPercentage: .86,
                barPercentage: .9,
            }
            : {
                label: def.label,
                data: values,
                borderColor: solid,
                backgroundColor: this.historyGradient('rgba(97, 186, 192, 0.30)', 'rgba(97, 186, 192, 0.02)'),
                borderWidth: 2,
                // On the reversed position axis a fill reads as the wrong side.
                fill: def.unit === 'position' ? false : 'origin',
                tension: 0.3,
                pointRadius: rows.length > 45 ? 0 : 2.5,
                pointHoverRadius: 5,
                pointBackgroundColor: solid,
                pointBorderColor: '#fff',
                pointBorderWidth: 1.4,
                spanGaps: true,
                segment: { borderDash: (ctx) => (partial[ctx.p1DataIndex] ? [5, 4] : undefined) },
            };

        const axis = this.historyAxis({ beginAtZero: !def.lowerIsBetter && def.unit !== 'ratio' });
        const chart = new window.Chart(canvas, {
            type: asBars ? 'bar' : 'line',
            plugins: [this.historyGuide],
            data: { labels: rows.map((row) => this.googleDayLabel(row.date)), datasets: [dataset] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                ...this.historyChartMotion(canvas, asBars),
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...this.historyTooltip(format),
                        displayColors: false,
                        callbacks: {
                            title: (items) => this.googleDayLabel(rows[items[0].dataIndex].date, true),
                            label: (item) => `${def.label}: ${format(item.parsed.y)}`,
                            afterLabel: (item) => (partial[item.dataIndex] ? 'Preliminary: may still change' : ''),
                        },
                    },
                },
                scales: {
                    x: { ...axis.x, ticks: { ...axis.x.ticks, maxTicksLimit: 8 } },
                    y: {
                        ...axis.y,
                        // Position 1 is the top of Google, so it belongs at the top.
                        reverse: !!def.lowerIsBetter && def.unit === 'position',
                        min: def.unit === 'position' ? 1 : undefined,
                        ticks: { ...axis.y.ticks, callback: (value) => this.googleAxisLabel(def.unit, value) },
                    },
                },
            },
        });
        this.startHistoryChart(chart);
    },

    googleAxisLabel(unit, value) {
        if (unit === 'percent') return `${Math.round(value * 1000) / 10}%`;
        if (unit === 'ratio') return `${value}×`;
        if (unit === 'position') return value;
        if (unit === 'money') {
            const currency = this.googleMarketing.ads?.currency;
            return currency
                ? new Intl.NumberFormat('en-GB', { style: 'currency', currency, notation: 'compact', maximumFractionDigits: 1 }).format(value)
                : value;
        }
        return new Intl.NumberFormat('en-GB', { notation: 'compact' }).format(value);
    },

    // --- ranked breakdowns -------------------------------------------------

    googleSortOptions(provider) {
        return provider === 'gsc'
            ? [['clicks', 'Clicks'], ['impressions', 'Impressions'], ['ctr', 'CTR'], ['position', 'Position']]
            : [['cost', 'Spend'], ['clicks', 'Clicks'], ['conversions', 'Conversions'], ['conversions_value', 'Value'], ['roas', 'ROAS'], ['cpa', 'CPA']];
    },

    googleFiltersActive(provider) {
        const ui = this.googleUi[provider];
        return ui.search.trim() !== '' || (provider === 'gsc' ? ui.band !== 'all' : ui.status !== 'all');
    },

    clearGoogleFilters(provider) {
        const ui = this.googleUi[provider];
        ui.search = '';
        if (provider === 'gsc') ui.band = 'all';
        else ui.status = 'all';
    },

    googleStatusLabel(status) {
        return AD_STATUS[status] ?? 'Unknown';
    },

    /** Filtered and sorted rows behind a ranked list and its CSV. */
    googleRankSource(provider) {
        const ui = this.googleUi[provider];
        const report = this.googleMarketing[provider] ?? {};
        const needle = ui.search.trim().toLowerCase();
        const sortDef = provider === 'gsc'
            ? { lowerIsBetter: ui.sort === 'position', noisy: ['ctr', 'position'].includes(ui.sort) }
            : { lowerIsBetter: ui.sort === 'cpa', noisy: false };

        let rows = provider === 'gsc'
            ? (report[ui.list] ?? []).map((row) => ({ ...row, name: row.label }))
            : (report.campaigns ?? []).map((row) => adsRow(row));

        if (needle) rows = rows.filter((row) => String(row.name ?? '').toLowerCase().includes(needle));
        if (provider === 'gsc') rows = rows.filter((row) => POSITION_BANDS[ui.band](row.position));
        if (provider === 'ads' && ui.status !== 'all') rows = rows.filter((row) => row.status === ui.status);

        const key = ui.sort;
        return rows.slice().sort((a, b) => {
            // Unavailable values and tiny samples sink below real ones.
            const aMissing = a[key] == null || (sortDef.noisy && a.impressions < SMALL_SAMPLE);
            const bMissing = b[key] == null || (sortDef.noisy && b.impressions < SMALL_SAMPLE);
            if (aMissing !== bMissing) return aMissing ? 1 : -1;
            const diff = sortDef.lowerIsBetter ? a[key] - b[key] : b[key] - a[key];
            return diff || (b.clicks ?? 0) - (a.clicks ?? 0);
        });
    },

    /** Display rows: bar length is the sorted metric against the list's largest. */
    googleRankRows(provider) {
        const ui = this.googleUi[provider];
        const rows = this.googleRankSource(provider);
        const key = ui.sort;
        const unit = provider === 'gsc'
            ? METRICS.gsc[key].unit
            : METRICS.ads[key].unit;
        const max = Math.max(0, ...rows.map((row) => row[key] ?? 0));
        const totalMetric = provider === 'gsc' ? METRICS.gsc[key].total : METRICS.ads[key].total;
        // Share of everything synced, so a filter never inflates it to 100%.
        const report = this.googleMarketing[provider] ?? {};
        const everything = provider === 'gsc' ? (report[ui.list] ?? []) : (report.campaigns ?? []).map((row) => adsRow(row));
        const total = totalMetric ? everything.reduce((sum, row) => sum + (row[key] ?? 0), 0) : 0;

        return rows.map((row, index) => {
            const value = row[key];
            const small = provider === 'gsc' && row.impressions < SMALL_SAMPLE;
            const url = provider === 'gsc' && ui.list === 'pages' && /^https?:\/\//i.test(row.name) ? row.name : null;
            let label = row.name || '(not set)';
            if (url) {
                try {
                    const parsed = new URL(url);
                    label = `${parsed.pathname}${parsed.search}` || '/';
                } catch (_) { /* keep the raw label */ }
            }
            const meta = provider === 'gsc'
                ? [
                    `${this.googleFormat('gsc', 'count', row.clicks)} clicks`,
                    `${this.googleFormat('gsc', 'count', row.impressions)} impressions`,
                    `CTR ${this.googleFormat('gsc', 'percent', row.ctr)}`,
                    `Position ${this.googleFormat('gsc', 'position', row.position)}`,
                ].filter((_, i) => !(['clicks', 'impressions', 'ctr', 'position'][i] === key))
                : [
                    `${this.googleFormat('ads', 'money', row.cost)} spend`,
                    `${this.googleFormat('ads', 'count', row.clicks)} clicks`,
                    `${this.googleFormat('ads', 'count', row.conversions)} conversions`,
                    `CPA ${this.googleFormat('ads', 'money', row.cpa)}`,
                    `ROAS ${this.googleFormat('ads', 'ratio', row.roas)}`,
                ].filter((_, i) => !(['cost', 'clicks', 'conversions', 'cpa', 'roas'][i] === key));

            return {
                id: `${key}:${row.id ?? row.name}`,
                rank: index + 1,
                label,
                title: row.name,
                url,
                status: provider === 'ads' ? row.status : null,
                value: this.googleFormat(provider, unit, value),
                share: total > 0 && value ? `${Math.round((value / total) * 1000) / 10}% of ${METRICS[provider][key].label.toLowerCase()}` : '',
                width: max > 0 && value != null ? Math.max(1.5, (value / max) * 100) : 0,
                missing: value == null,
                small,
                meta,
            };
        });
    },

    googleRankUnit(provider) {
        if (provider === 'ads') return 'campaigns';
        return this.googleUi.gsc.list === 'pages' ? 'pages' : 'queries';
    },

    exportGoogleCsv(provider) {
        const ui = this.googleUi[provider];
        const rows = this.googleRankSource(provider);
        const header = provider === 'gsc'
            ? [ui.list === 'pages' ? 'Page' : 'Query', 'Clicks', 'Impressions', 'CTR', 'Average position']
            : ['Campaign', 'Status', 'Spend', 'Impressions', 'Clicks', 'Conversions', 'Conversion value', 'Cost per conversion', 'ROAS'];
        const body = rows.map((row) => (provider === 'gsc'
            ? [row.name, row.clicks, row.impressions, row.ctr == null ? '' : row.ctr.toFixed(4), row.position == null ? '' : row.position.toFixed(2)]
            : [row.name, this.googleStatusLabel(row.status), row.cost.toFixed(2), row.impressions, row.clicks, row.conversions,
                row.conversions_value.toFixed(2), row.cpa == null ? '' : row.cpa.toFixed(2), row.roas == null ? '' : row.roas.toFixed(2)]));
        const csv = [header, ...body].map((line) => line.map(csvCell).join(',')).join('\r\n');

        const report = this.googleMarketing[provider] ?? {};
        const range = provider === 'gsc' ? report.coverage : report.date_range;
        const name = provider === 'gsc' ? (ui.list === 'pages' ? 'search-console-pages' : 'search-console-queries') : 'google-ads-campaigns';
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8' }));
        link.download = `${name}${range ? `-${range.join('-to-')}` : ''}.csv`;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    },
};
