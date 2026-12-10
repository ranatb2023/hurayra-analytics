{{--
    One figure in a Trial packs panel. Values are JS expressions on the
    dashboard scope ($value, $sub); $help is the plain-English definition.
--}}
@php
    $sub ??= null;
    $help ??= null;
    $tone ??= 'text-slate-900';
@endphp
<div class="rounded-xl border border-slate-200/70 bg-white px-4 py-3 shadow-sm" @if ($help) title="{{ $help }}" @endif>
    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums {{ $tone }}"
       :class="trials.loading ? 'animate-pulse text-slate-300' : ''" x-text="{{ $value }}"></p>
    @if ($sub)
        <p class="mt-0.5 text-xs text-slate-500" x-text="{{ $sub }}"></p>
    @endif
</div>
