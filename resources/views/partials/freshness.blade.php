{{--
    Data freshness strip, on every page.

    Every figure on the dashboard is only as current as the newest data behind
    it. A week-old export looks exactly like a quiet week, so the age of the
    data is stated before any number is read: green under 12 hours since the
    last order, amber under 24, red beyond that.

    Expects $freshness from DataFreshness::summary() (null hides the strip).
--}}
@if ($freshness)
    @php
        $f = $freshness;
        $tone = [
            'green' => ['bg-emerald-50 text-emerald-900 border-emerald-200', 'bg-emerald-500'],
            'amber' => ['bg-amber-50 text-amber-900 border-amber-200', 'bg-amber-500'],
            'red' => ['bg-rose-50 text-rose-900 border-rose-200', 'bg-rose-500'],
        ][$f['level']];
        $fmt = fn ($t) => $t ? $t->format('j M Y, H:i') : '—';
        $synced = $f['last_sync_at'] ?? null;
        $imported = $f['last_import_at'] ?? null;
        $latest = $f['latest_order'];
        $age = $f['hours_since_order'];
        $ageLabel = $age === null ? null : ($age < 48 ? $age.' hours' : intdiv($age, 24).' days');
        $source = $f['source_orders'];
    @endphp
    <details class="freshness-pill group relative min-w-0 rounded-ui-card border text-xs {{ $tone[0] }}" data-freshness="{{ $f['level'] }}">
        <summary class="flex min-h-9 cursor-pointer list-none items-center justify-between gap-3 px-3 py-2 [&::-webkit-details-marker]:hidden">
            <span class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 font-semibold">
                <span class="h-2 w-2 shrink-0 rounded-ui-pill {{ $tone[1] }}"></span>
                @if ($latest === null)
                    No orders in the data
                @elseif ($f['level'] === 'green')
                    Data is current
                @else
                    No new order for {{ $ageLabel }}
                @endif
            </span>

            <span class="flex min-w-0 items-center gap-2">
                <svg class="size-4 shrink-0 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        </summary>
        <div class="freshness-details absolute z-50 grid gap-2 rounded-ui-card border border-slate-200 bg-white p-4 text-slate-600 shadow-xl">
            @hasSection('app_data')
                <span x-show="dataEndsNote()" x-cloak class="font-semibold" x-text="dataEndsNote()"></span>
            @endif
            <span>
                @if ($synced)
                    Last sync <span class="font-semibold">{{ $fmt($synced) }}</span>
                    @if ($imported) <span class="opacity-70">· last import {{ $fmt($imported) }}</span> @endif
                @else
                    Last import <span class="font-semibold">{{ $fmt($imported) }}</span>
                @endif
            </span>

            @if ($latest)
                <span>
                    Latest order <span class="font-semibold">#{{ $latest['id'] }}</span>,
                    <span class="font-semibold">{{ $fmt($latest['created_at']) }}</span>
                    <span class="opacity-70">({{ $ageLabel }} ago)</span>
                </span>
            @endif

            <a href="{{ route('data-health.index') }}#status_counts" class="hover:underline"
               title="Dashboard counts real order statuses only. The difference is listed on the Data Health page.">
                Orders <span class="font-semibold">{{ number_format($f['dashboard_orders']) }}</span> on dashboard
                · <span class="font-semibold">{{ number_format($source['count']) }}</span> in {{ $source['from'] }}
            </a>
        </div>
    </details>
@endif
