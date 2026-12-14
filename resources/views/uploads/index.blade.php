@extends('layouts.app')

@section('title', 'Upload CSV — Hurayra Pet Foods Analytics')
@section('heading', 'Upload CSV')
@section('description', 'Import WooCommerce orders and subscriptions, then track the status of each file.')

@section('content')
<div data-workspace-page class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] xl:items-start">
    {{-- ===== Upload form ===== --}}
    <section aria-labelledby="upload-title" class="min-w-0 rounded-ui-card border border-ui-line bg-white p-5 shadow-sm sm:p-6 xl:sticky xl:top-20">
        <h2 id="upload-title">Upload a file</h2>
        <p class="mt-1 text-sm text-ui-muted">
            MySQL export of <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[12px]">wp_wc_orders</code> — orders &amp; subscriptions under HPOS.
        </p>

        @if ($errors->any())
            <div class="mt-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
                <span>{{ $errors->first('file') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('uploads.store') }}" enctype="multipart/form-data" class="mt-4"
              x-data="{ name: '', dragging: false }">
            @csrf
            <label
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="dragging = false; $refs.file.files = $event.dataTransfer.files; name = $refs.file.files[0]?.name ?? ''"
                :class="dragging ? 'border-indigo-500 bg-indigo-50/70 scale-[1.01]' : 'border-slate-300 bg-white hover:border-indigo-300 hover:bg-slate-50'"
                class="flex cursor-pointer flex-col items-center justify-center rounded-ui-card border-2 border-dashed px-4 py-8 text-center transition focus-within:ring-2 focus-within:ring-indigo-500">
                <span class="flex h-12 w-12 items-center justify-center rounded-ui-row bg-(--ui-primary-tint) text-ui-primary">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                    </svg>
                </span>
                <span class="mt-4 text-sm font-medium text-ui-body">
                    <span x-show="!name">Drag &amp; drop a CSV, or <span class="text-ui-primary underline underline-offset-2">click to browse</span></span>
                    <span x-show="name" x-text="name" class="wrap-anywhere text-indigo-700" aria-live="polite"></span>
                </span>
                <span class="mt-1 text-xs text-ui-muted">.csv up to 200 MB</span>
                <input type="file" name="file" accept=".csv,text/csv" x-ref="file" class="sr-only"
                       @change="name = $refs.file.files[0]?.name ?? ''">
            </label>

            <button type="submit" :disabled="!name"
                    class="ui-button-primary mt-4 min-h-10 w-full">
                Upload &amp; import
            </button>
        </form>

    </section>

    {{-- ===== Import history ===== --}}
    <section aria-labelledby="history-title" class="min-w-0 overflow-hidden rounded-ui-card border border-ui-line bg-white shadow-sm"
             x-data="{ all: false }">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="history-title">Import history <span class="font-medium text-ui-muted">· {{ number_format($imports->count()) }}</span></h2>
        </div>
        {{-- Scrolls sideways when the column is narrower than the table, so
             Skipped, When and Delete stay reachable. --}}
        <div role="region" aria-labelledby="history-title" tabindex="0" class="max-h-[36rem] overflow-auto">
            <table class="min-w-full text-sm">
                <thead class="ui-table-head sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">File</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">Rows</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">Imported</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">Skipped</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">When</th>
                        <th scope="col" class="px-4 py-2.5"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {{-- The newest ten; older batches behind "Show all". --}}
                    @forelse ($imports as $import)
                        @php $older = $loop->index >= 10; @endphp
                        <tr @if ($older) x-show="all" x-cloak @endif>
                            <td class="max-w-64 truncate px-4 py-3 font-medium text-ui-body" title="{{ $import->original_filename }}">{{ $import->original_filename }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $badge = match ($import->status) {
                                        'completed' => 'bg-emerald-100 text-emerald-700',
                                        'failed' => 'bg-rose-100 text-rose-700',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                @endphp
                                <span class="rounded-ui-pill px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ ucfirst($import->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($import->total_rows) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($import->imported_rows) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                @if ($import->skipped_rows > 0)
                                    <span class="text-rose-600">{{ number_format($import->skipped_rows) }}</span>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-ui-muted" title="{{ $import->created_at?->timezone(\App\Support\Clock::tz())->format('j M Y, H:i') }}">{{ $import->created_at?->diffForHumans() }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('uploads.destroy', $import) }}"
                                      onsubmit="return confirm('Delete this import and all its records?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="ui-button-danger min-h-8 px-2.5 py-1" aria-label="Delete import {{ $import->original_filename }}">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @if ($import->status === 'failed' && $import->error_log)
                            <tr class="bg-rose-50/50" @if ($older) x-show="all" x-cloak @endif>
                                <td colspan="7" class="px-4 py-2 text-xs text-rose-700">
                                    {{ \Illuminate\Support\Str::limit(json_encode($import->error_log), 300) }}
                                </td>
                            </tr>
                        @elseif ($import->skipped_rows > 0)
                            <tr class="bg-amber-50/40" @if ($older) x-show="all" x-cloak @endif>
                                <td colspan="7" class="px-4 py-2 text-xs text-amber-700">
                                    {{ $import->skipped_rows }} row(s) skipped (missing/invalid id or record_type, or unparseable values).
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-ui-muted">No imports yet. Upload a CSV to get started.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($imports->count() > 10)
            <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 sm:px-6">
                <span class="text-xs text-ui-muted" x-text="all ? 'Showing all {{ $imports->count() }} imports' : 'Showing the newest 10 of {{ $imports->count() }}'"></span>
                <button type="button" class="ui-button-secondary" @click="all = !all" :aria-expanded="all.toString()"
                        x-text="all ? 'Show newest 10' : 'Show all {{ $imports->count() }}'"></button>
            </div>
        @endif
        <p class="border-t border-slate-100 px-5 py-4 text-xs text-ui-muted sm:px-6">
            Re-uploading the same file is safe — rows upsert on their WooCommerce <code>id</code>, so nothing duplicates.
        </p>
    </section>

    <section aria-labelledby="format-title" class="min-w-0 rounded-ui-card border border-ui-line bg-white p-5 shadow-sm sm:p-6 xl:col-span-2">
        <h2 id="format-title" class="mb-4">CSV formats</h2>
        <div class="grid gap-5 lg:grid-cols-3">
            <div>
                <h3>Required columns</h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-ui-body">{{ implode(', ', $expectedColumns) }}</code>
                <p class="mt-2 text-xs leading-relaxed text-ui-muted">
                    Unrecognised columns are ignored, but several optional ones are <em>read</em> when present:
                    <span class="font-mono text-ui-secondary">ended_at</span>,
                    <span class="font-mono text-ui-secondary">utm_source</span>,
                    <span class="font-mono text-ui-secondary">utm_medium</span>,
                    <span class="font-mono text-ui-secondary">utm_campaign</span>,
                    <span class="font-mono text-ui-secondary">device_type</span>,
                    <span class="font-mono text-ui-secondary">billing_period</span>,
                    <span class="font-mono text-ui-secondary">billing_interval</span>,
                    <span class="font-mono text-ui-secondary">next_payment_at</span>,
                    <span class="font-mono text-ui-secondary">coupon_code</span>,
                    <span class="font-mono text-ui-secondary">primary_product</span>.
                    Use <span class="font-mono text-ui-secondary">03-export-with-attribution.sql</span> to include them.
                </p>
            </div>
            <div>
                <h3>Status history <span class="font-normal text-ui-muted">(optional)</span></h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-ui-body">subscription_id, changed_at, note</code>
                <p class="mt-2 text-xs leading-relaxed text-ui-muted">
                    Export with <span class="font-mono text-ui-secondary">05-export-status-history.sql</span> and upload it here too.
                    It gives past months real On Hold, Pending Cancellation and Pending counts, which the orders file cannot.
                </p>
            </div>
            <div>
                <h3>Cancellation form <span class="font-normal text-ui-muted">(optional)</span></h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-ui-body">survey_id, subscription_id, reason, retention_used, …</code>
                <p class="mt-2 text-xs leading-relaxed text-ui-muted">
                    Export with <span class="font-mono text-ui-secondary">07-export-cancellation-form.sql</span> and upload it here.
                    It fills the Cancellation reasons panel on the Subscribers tab: why people cancelled and who took the retention discount.
                    Not needed once the store has the dashboard's cancellation survey plugin: WooCommerce sync then reads it every hour.
                </p>
            </div>
        </div>
    </section>
</div>
@endsection
