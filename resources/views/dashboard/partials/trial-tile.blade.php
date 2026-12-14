{{--
    One figure in a Trial packs panel. Values are JS expressions on the
    dashboard scope ($value, $sub); $help is the plain-English definition.
--}}
@php
    $sub ??= null;
    $help ??= null;
    $tone ??= 'text-ui-heading';
@endphp
<div class="relative rounded-ui-row border border-slate-200/70 bg-white px-4 py-3 shadow-sm">
    <p class="ui-eyebrow flex items-center gap-1">
        <span>{{ $label }}</span>
        @if ($help)
            @include('dashboard.partials.help-tip', ['label' => $label, 'help' => $help])
        @endif
    </p>
    <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums {{ $tone }}"
       :class="trials.loading ? 'animate-pulse text-slate-300' : ''" x-text="{{ $value }}"></p>
    @if ($sub)
        <p class="mt-0.5 text-xs text-ui-muted" x-text="{{ $sub }}"></p>
    @endif
</div>
