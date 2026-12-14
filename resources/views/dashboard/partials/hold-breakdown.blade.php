<section class="insight-panel premium-module print-block mt-(--ui-gap-layout)" aria-labelledby="hold-breakdown-title" x-insight-motion>
    <div class="premium-heading">
        <div>
            <h3 id="hold-breakdown-title">On hold by reason</h3>
            <p x-text="periodEndNote()"></p>
        </div>
        <button type="button" @click="showOnHold('all')" class="workspace-link no-print premium-action"
                :aria-expanded="onHold.open" aria-controls="hold-records">
            <span x-text="onHold.open && onHold.filter === 'all' ? 'Hide list' : 'View all subscriptions'"></span>
            <span aria-hidden="true">&#8599;&#65038;</span>
        </button>
    </div>

    <div class="premium-hold-grid">
        <div class="premium-feature premium-feature-hold">
            <span class="premium-feature-label">Subscriptions on hold</span>
            <strong class="premium-big-number" x-effect="renderMetric($el, value('on_hold'))"></strong>
        </div>
        @foreach ([
            'manual' => ['Paused manually', 'on_hold_manual', 'teal', 'Paused by a customer or an admin.'],
            'payment_due' => ['Payment pending', 'on_hold_payment_due', 'amber', 'Paused by WooCommerce when a renewal payment was due.'],
        ] as $reason => [$label, $metric, $tone, $description])
            <button type="button" class="premium-hold-reason premium-tone-{{ $tone }}" @click="showOnHold('{{ $reason }}')"
                    :aria-pressed="onHold.open && onHold.filter === '{{ $reason }}'" aria-controls="hold-records">
                <span class="premium-reason-label"><span class="premium-color-dot" aria-hidden="true"></span>{{ $label }}</span>
                <span class="premium-reason-figures">
                    <strong x-effect="renderMetric($el, value('{{ $metric }}'))"></strong>
                    <span class="premium-share" x-show="metrics.on_hold > 0" x-text="`${Number.parseFloat(onHoldShare('{{ $metric }}')).toFixed(1)}%`"></span>
                </span>
                <span class="premium-track premium-hatched" aria-hidden="true">
                    <span class="premium-fill" :style="{ width: onHoldShare('{{ $metric }}') }"></span>
                </span>
                <span class="premium-reason-note">{{ $description }}</span>
            </button>
        @endforeach
    </div>

    <div id="hold-records" x-show="onHold.open" x-cloak class="premium-hold-records">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
            <div class="insight-switch" role="group" aria-label="Filter by hold reason">
                @foreach (['all' => 'All', 'manual' => 'Paused manually', 'payment_due' => 'Payment pending'] as $f => $fl)
                    <button type="button" @click="onHold.filter = '{{ $f }}'"
                            :aria-pressed="onHold.filter === '{{ $f }}'">{{ $fl }}</button>
                @endforeach
            </div>
            <a :href="onHoldExportHref()" class="workspace-link no-print">Export CSV</a>
        </div>
        <p x-show="onHold.loading" x-cloak class="px-5 pb-5 text-sm text-ui-muted">Loading…</p>
        <p x-show="onHold.error" x-cloak class="mx-5 mb-5 rounded-ui-control bg-rose-50 px-3 py-2 text-sm text-rose-700" x-text="onHold.error"></p>
        <p x-show="onHold.loaded && !onHold.loading && !onHoldRows().length" x-cloak class="px-5 pb-5 text-sm text-ui-muted">Nobody in this group.</p>
        @include('dashboard.partials.on-hold-records')
    </div>
</section>
