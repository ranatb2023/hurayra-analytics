{{--
    Tier-2 stat chip: diagnostic detail, deliberately quieter than a card.

    Same definition shape as card.blade.php and the same reading order (label,
    then value, then note), one step smaller and without an icon: 13px label,
    20px value. A section reads as "the figures that matter, then supporting
    numbers", and every chip in a row lines up whatever its label length.

    Zero values use muted text while the metric label stays readable.
--}}
@php
    $m = $m ?? [];
    $label = $m['label'] ?? '';
    $dir = $m['dir'] ?? 'flat';
    $note = $m['note'] ?? null;
    $help = $m['help'] ?? null;
@endphp
<div class="relative min-w-0 rounded-ui-row border border-slate-200 bg-white px-4 py-3">
    <p class="flex min-w-0 items-center gap-1 text-[13px] font-medium leading-snug text-ui-secondary">
        <span>{{ $label }}</span>
        @if ($help)
            @include('dashboard.partials.help-tip', ['label' => $label, 'help' => $help])
        @endif
    </p>
    <p class="mt-1 wrap-break-word text-xl leading-tight font-semibold tabular-nums tracking-tight"
       :class="isZero('{{ $key }}') ? 'text-ui-muted' : '{{ $dir === 'bad' ? 'text-rose-600' : 'text-ui-heading' }}'"
       x-text="value('{{ $key }}')"></p>
    @if ($note)
        <p class="mt-1 text-xs leading-snug text-ui-muted" x-text="{{ $note }}"></p>
    @endif
    <div x-show="compare" x-cloak class="mt-1">
        <span :class="changeBadgeClass('{{ $key }}')"
              class="inline-flex items-center gap-0.5 rounded-ui-pill px-1.5 py-0.5 text-xs font-semibold">
            <span x-text="changeArrow('{{ $key }}')"></span>
            <span x-text="changeLabel('{{ $key }}')"></span>
        </span>
    </div>
</div>
