{{--
    Tier-1 KPI card: a number you would act on.

    Expects a $m definition (label, icon, dir, note, help) and a dashboard $key
    or a $valueExpression for metrics from a separate data source.
    Optional $action = Alpine expression to run on
    click, which makes the whole card a button.

    Colour is semantic, never decorative: the icon tint says whether the metric
    is a good thing or a bad thing, so a reader can rank a section without
    reading it. Anything neutral stays grey.
--}}
@php
    $m = $m ?? [];
    $label = $m['label'] ?? ($label ?? '');
    $icon = $m['icon'] ?? '';
    $dir = $m['dir'] ?? 'flat';
    $note = $m['note'] ?? null;
    $help = $m['help'] ?? null;
    $action = $action ?? null;
    $featured = $featured ?? false;
    $overviewCard = $overviewCard ?? false;
    $valueExpression = $valueExpression ?? null;

    $tint = match ($dir) {
        'good' => 'bg-emerald-50 text-emerald-600',
        'bad' => 'bg-rose-50 text-rose-600',
        default => 'bg-slate-100 text-ui-muted',
    };
@endphp
<div class="metric-card group relative flex w-full min-w-0 flex-col rounded-ui-card p-3 text-left sm:p-4 {{ $featured ? 'revenue-hero' : ($overviewCard ? 'overview-metric' : '') }}" @if ($featured) data-revenue-hero @endif>

    @if ($featured)
        <div class="revenue-contours" aria-hidden="true"></div>
    @endif
    <div class="metric-icon-row flex min-h-8 w-full items-center gap-2">
        <span class="metric-icon inline-flex size-8 shrink-0 items-center justify-center rounded-ui-detail {{ $tint }}">
            <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
            </svg>
        </span>
        @if ($valueExpression === null)
            <span x-show="compare" x-cloak
                  :class="changeBadgeClass('{{ $key }}')"
                  class="inline-flex shrink-0 items-center gap-0.5 ml-auto rounded-ui-pill px-2 py-0.5 text-xs font-semibold">
                <span x-text="changeArrow('{{ $key }}')"></span>
                <span x-text="changeLabel('{{ $key }}')"></span>
            </span>
        @endif
    </div>

    <div class="metric-copy mt-2.5 min-w-0">
        <p class="metric-label flex items-center gap-1 text-ui-secondary">
            <span class="leading-snug">{{ $label }}</span>
            @if ($action)
                <button type="button" @click="{{ $action }}" aria-label="Show details for {{ $label }}"
                        class="order-last ml-auto shrink-0 text-slate-300 after:absolute after:inset-0 after:rounded-ui-card focus-visible:after:ring-2 focus-visible:after:ring-slate-400 group-hover:text-ui-muted">
                    <svg aria-hidden="true" class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            @endif
            @if ($help)
                {{-- The explanation lives on the number it explains. --}}
                <span class="shrink-0" x-data="{ tip: false }"
                      role="button" tabindex="0" aria-label="How {{ $label }} is calculated"
                      :aria-expanded="tip.toString()"
                      @mouseenter="tip = true" @mouseleave="tip = false"
                      @focus="tip = true" @blur="tip = false"
                      @click.stop.prevent="tip = !tip" @keydown.escape="tip = false">
                    <svg class="relative h-3.5 w-3.5 text-slate-300 transition hover:text-ui-muted" fill="none"
                         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-show="tip" x-cloak role="tooltip"
                          class="absolute inset-x-3 top-full z-30 mt-1 max-w-64 rounded-ui-control bg-slate-800 px-3 py-2 text-[11px] font-normal leading-relaxed text-white shadow-xl">
                        {{ $help }}
                    </span>
                </span>
            @endif
        </p>
        <p class="metric-value mt-1 wrap-break-word text-ui-heading"
           x-effect="renderMetric($el, {{ $valueExpression ?? "value('{$key}')" }})"></p>

        @if ($note)
            <p class="metric-note mt-1 text-xs leading-snug text-ui-muted" x-text="{{ $note }}"></p>
        @endif
    </div>

    @if ($valueExpression === null)
        <div class="metric-history mt-auto w-full pt-2">
            <template x-if="sparkFor('{{ $key }}').length > 1">
                <svg class="metric-spark h-5 w-full sm:h-7" viewBox="0 0 100 28" preserveAspectRatio="none" aria-hidden="true">
                    <path :d="sparkPath(sparkFor('{{ $key }}'))" fill="none" stroke-width="2"
                          stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"
                          class="{{ $featured ? 'stroke-indigo-300' : ($dir === 'bad' ? 'stroke-rose-300' : ($dir === 'good' ? 'stroke-teal-500' : 'stroke-slate-300')) }}" />
                </svg>
            </template>
        </div>
        @if ($featured)
            <div class="revenue-footer">
                <span x-show="sparkFor('{{ $key }}').length > 1">12-month history</span>
                <button type="button" @click="view = 'revenue'" class="workspace-link">
                    Revenue details <span aria-hidden="true">&#8599;&#65038;</span>
                </button>
            </div>
        @endif
    @endif
</div>
