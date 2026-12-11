import './bootstrap';

import Alpine from 'alpinejs';
// `chart.js/auto` registers every controller, scale, element and plugin —
// avoids "Cannot read properties of undefined (reading 'axis')" from a missing
// scale registration.
import Chart from 'chart.js/auto';

import dashboard from './dashboard';

window.Alpine = Alpine;
window.Chart = Chart;

const dashboardTheme = getComputedStyle(document.documentElement);
Chart.defaults.color = dashboardTheme.getPropertyValue('--ui-secondary').trim();
Chart.defaults.font.family = dashboardTheme.getPropertyValue('--font-sans').trim();
Chart.defaults.font.size = 12;
Chart.defaults.plugins.tooltip.backgroundColor = dashboardTheme.getPropertyValue('--ui-heading').trim();
Chart.defaults.plugins.tooltip.titleColor = dashboardTheme.getPropertyValue('--ui-inverse').trim();
Chart.defaults.plugins.tooltip.bodyColor = Chart.defaults.plugins.tooltip.titleColor;
Chart.defaults.plugins.tooltip.titleFont = { weight: 600 };

window.addEventListener('beforeprint', () => {
    Object.values(Chart.instances).forEach((chart) => {
        if (!chart.options.animation) return;
        chart.stop();
        chart.update('none');
    });
});

Alpine.directive('insight-motion', (element, _, { cleanup }) => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !window.IntersectionObserver) return;

    const observer = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        element.setAttribute('data-insight-visible', '');
        observer.disconnect();
    }, { threshold: .18 });
    observer.observe(element);
    cleanup(() => observer.disconnect());
});

Alpine.data('dashboard', dashboard);

Alpine.data('dashboardDropdown', (id) => ({
    closeDropdown(returnFocus = false) {
        if (this.openDropdown !== id) return;
        this.openDropdown = null;
        if (returnFocus) this.$refs.trigger.focus();
    },

    positionOptions() {
        if (this.openDropdown !== id) return;
        const panel = this.$refs.options;
        panel.style.translate = '';
        const { left, right } = panel.getBoundingClientRect();
        const availableWidth = document.documentElement.clientWidth;
        const shift = Math.max(0, 8 - left) - Math.max(0, right - availableWidth + 8);
        if (shift) panel.style.translate = `${shift}px`;
    },

    navigateDropdown(event) {
        if (event.key === 'Escape' && this.openDropdown === id) {
            event.preventDefault();
            this.closeDropdown(true);
            return;
        }
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        const open = this.openDropdown === id;
        if (!open && !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        this.openDropdown = id;

        this.$nextTick(() => {
            if (this.openDropdown !== id) return;
            const options = [...this.$refs.options.querySelectorAll('button')];
            const index = options.indexOf(event.target);
            const last = options.length - 1;
            const next = {
                ArrowDown: Math.min(index + 1, last),
                ArrowUp: index < 0 ? last : Math.max(index - 1, 0),
                Home: 0,
                End: last,
            }[event.key];
            options[next]?.focus();
        });
    },
}));

Alpine.data('workspaceTabs', (defaultTab) => ({
    activeTab: defaultTab,

    navigateTabs(event) {
        const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
        if (!keys.includes(event.key)) return;

        const tabs = [...event.currentTarget.querySelectorAll('[role="tab"]')];
        const current = tabs.indexOf(event.target);
        if (current === -1) return;

        event.preventDefault();
        const next = {
            ArrowLeft: (current + tabs.length - 1) % tabs.length,
            ArrowRight: (current + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];
        tabs[next].click();
        tabs[next].focus();
    },
}));

Alpine.data('recordPagination', () => ({
    paginationRows: [],
    recordPage: 1,
    recordPageSize: 5,

    setPageRows(rows) {
        this.paginationRows = rows;
        this.recordPage = 1;
    },

    get recordPageCount() {
        return Math.ceil(this.paginationRows.length / this.recordPageSize);
    },

    get recordPageStart() {
        return (this.recordPage - 1) * this.recordPageSize;
    },

    get recordPageEnd() {
        return Math.min(this.recordPageStart + this.recordPageSize, this.paginationRows.length);
    },

    get recordPageRows() {
        return this.paginationRows.slice(this.recordPageStart, this.recordPageEnd);
    },
}));

Alpine.start();
