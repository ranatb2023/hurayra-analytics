@props(['group', 'heading', 'caption' => null])

<details name="{{ $group }}" {{ $attributes->class(['insight-record']) }}>
    <summary class="insight-summary renewal-summary">
        <span class="min-w-0">
            <span class="insight-record-title block" x-text="{{ $heading }}"></span>
            @if ($caption)
                <span class="mt-0.5 block text-xs text-ui-muted" x-text="{{ $caption }}"></span>
            @endif
        </span>
        <span class="flex min-w-0 flex-wrap items-center justify-end gap-1 text-right">{{ $highlight ?? '' }}</span>
        @include('dashboard.partials.disclosure-chevron')
    </summary>
    <div class="insight-disclosure">{{ $slot }}</div>
</details>
