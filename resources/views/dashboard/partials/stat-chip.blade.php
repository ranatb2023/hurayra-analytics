{{--
    Tier-2 stat chip: diagnostic detail, deliberately quieter than a card.

    Same definition shape as card.blade.php. No icon, half the height, label and
    value on one line — so a section reads as "two things that matter, then some
    supporting numbers" instead of eight equal boxes.

    Zero values use muted text while the metric label stays readable.
--}}
@php
    $m = $m ?? [];
    $label = $m['label'] ?? '';
    $dir = $m['dir'] ?? 'flat';
    $note = $m['note'] ?? null;
    $help = $m['help'] ?? null;
@endphp
<div class="relative min-w-0 rounded-ui-row border border-slate-200 bg-white px-3.5 py-2.5">
    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
        <span class="flex min-w-0 items-center gap-1 text-xs font-medium text-ui-muted">
            <span class="leading-snug">{{ $label }}</span>
            @if ($help)
                <span class="shrink-0" x-data="{ tip: false }"
                      role="button" tabindex="0" aria-label="How {{ $label }} is calculated"
                      :aria-expanded="tip.toString()"
                      @mouseenter="tip = true" @mouseleave="tip = false"
                      @focus="tip = true" @blur="tip = false"
                      @click.stop.prevent="tip = !tip" @keydown.escape="tip = false">
                    <svg class="h-3 w-3 text-slate-300 transition hover:text-ui-muted" fill="none"
                         viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-show="tip" x-cloak role="tooltip"
                          class="absolute inset-x-2 top-full z-30 mt-1 max-w-60 rounded-ui-control bg-slate-800 px-3 py-2 text-[11px] font-normal leading-relaxed text-white shadow-xl">
                        {{ $help }}
                    </span>
                </span>
            @endif
        </span>
        <span class="wrap-break-word text-[17px] font-semibold tabular-nums tracking-tight"
              :class="isZero('{{ $key }}') ? 'text-ui-muted' : '{{ $dir === 'bad' ? 'text-rose-600' : 'text-ui-heading' }}'"
              x-text="value('{{ $key }}')"></span>
    </div>
    @if ($note)
        <p class="mt-0.5 text-[10px] leading-snug text-ui-muted" x-text="{{ $note }}"></p>
    @endif
    <div x-show="compare" x-cloak class="mt-1">
        <span :class="changeBadgeClass('{{ $key }}')"
              class="inline-flex items-center gap-0.5 rounded-ui-pill px-1.5 py-0.5 text-[10px] font-semibold">
            <span x-text="changeArrow('{{ $key }}')"></span>
            <span x-text="changeLabel('{{ $key }}')"></span>
        </span>
    </div>
</div>
