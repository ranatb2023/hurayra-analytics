@extends('layouts.app')

@section('title', 'Upload CSV — Hurayra Pet Foods Analytics')
@section('heading', 'Upload CSV')
@section('description', 'Import WooCommerce orders and subscriptions, then track the status of each file.')

@section('content')
<div data-workspace-page class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
    {{-- ===== Upload form ===== --}}
    <section aria-labelledby="upload-title" class="min-w-0 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm sm:p-6">
        <h2 id="upload-title" class="text-lg font-bold tracking-tight text-slate-900">Upload a file</h2>
        <p class="mt-1 text-sm text-slate-500">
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
                class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-4 py-8 text-center transition focus-within:ring-2 focus-within:ring-indigo-500">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-linear-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/30">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                    </svg>
                </span>
                <span class="mt-4 text-sm font-semibold text-slate-700">
                    <span x-show="!name">Drag &amp; drop a CSV, or <span class="text-indigo-600">click to browse</span></span>
                    <span x-show="name" x-text="name" class="wrap-anywhere text-indigo-700" aria-live="polite"></span>
                </span>
                <span class="mt-1 text-xs text-slate-400">.csv up to 200 MB</span>
                <input type="file" name="file" accept=".csv,text/csv" x-ref="file" class="sr-only"
                       @change="name = $refs.file.files[0]?.name ?? ''">
            </label>

            <button type="submit" :disabled="!name"
                    class="mt-4 inline-flex min-h-10 w-full items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-500/30 transition hover:shadow-xl hover:shadow-indigo-500/40 disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none">
                Upload &amp; import
            </button>
        </form>

    </section>

    {{-- ===== Import history ===== --}}
    <section aria-labelledby="history-title" class="min-w-0 rounded-2xl border border-slate-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="history-title" class="text-lg font-bold tracking-tight text-slate-900">Import history</h2>
        </div>
        {{-- Scrolls sideways when the column is narrower than the table, so
             Skipped, When and Delete stay reachable. --}}
        <div role="region" aria-labelledby="history-title" tabindex="0" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">File</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Rows</th>
                        <th class="px-4 py-3 text-right">Imported</th>
                        <th class="px-4 py-3 text-right">Skipped</th>
                        <th class="px-4 py-3">When</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($imports as $import)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $import->original_filename }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $badge = match ($import->status) {
                                        'completed' => 'bg-emerald-100 text-emerald-700',
                                        'failed' => 'bg-rose-100 text-rose-700',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                @endphp
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">{{ $import->status }}</span>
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
                            <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $import->created_at?->diffForHumans() }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('uploads.destroy', $import) }}"
                                      onsubmit="return confirm('Delete this import and all its records?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs font-medium text-rose-600 hover:text-rose-800">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @if ($import->status === 'failed' && $import->error_log)
                            <tr class="bg-rose-50/50">
                                <td colspan="7" class="px-4 py-2 text-xs text-rose-700">
                                    {{ \Illuminate\Support\Str::limit(json_encode($import->error_log), 300) }}
                                </td>
                            </tr>
                        @elseif ($import->skipped_rows > 0)
                            <tr class="bg-amber-50/40">
                                <td colspan="7" class="px-4 py-2 text-xs text-amber-700">
                                    {{ $import->skipped_rows }} row(s) skipped (missing/invalid id or record_type, or unparseable values).
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">No imports yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500 sm:px-6">
            Re-uploading the same file is safe — rows upsert on their WooCommerce <code>id</code>, so nothing duplicates.
        </p>
    </section>

    <section aria-labelledby="format-title" class="min-w-0 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm sm:p-6 xl:col-span-2">
        <h2 id="format-title" class="mb-4 text-lg font-bold tracking-tight text-slate-900">CSV formats</h2>
        <div class="grid gap-5 lg:grid-cols-3">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Required columns</h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-slate-600">{{ implode(', ', $expectedColumns) }}</code>
                <p class="mt-2 text-xs text-slate-400">
                    Unrecognised columns are ignored, but several optional ones are <em>read</em> when present:
                    <span class="font-mono text-slate-500">ended_at</span>,
                    <span class="font-mono text-slate-500">utm_source</span>,
                    <span class="font-mono text-slate-500">utm_medium</span>,
                    <span class="font-mono text-slate-500">utm_campaign</span>,
                    <span class="font-mono text-slate-500">device_type</span>,
                    <span class="font-mono text-slate-500">billing_period</span>,
                    <span class="font-mono text-slate-500">billing_interval</span>,
                    <span class="font-mono text-slate-500">next_payment_at</span>,
                    <span class="font-mono text-slate-500">coupon_code</span>,
                    <span class="font-mono text-slate-500">primary_product</span>.
                    Use <span class="font-mono text-slate-500">03-export-with-attribution.sql</span> to include them.
                </p>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Status history (optional)</h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-slate-600">subscription_id, changed_at, note</code>
                <p class="mt-2 text-xs text-slate-400">
                    Export with <span class="font-mono text-slate-500">05-export-status-history.sql</span> and upload it here too.
                    It gives past months real On Hold, Pending Cancellation and Pending counts, which the orders file cannot.
                </p>
            </div>
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Cancellation form (optional)</h3>
                <code class="mt-2 block wrap-break-word text-xs leading-relaxed text-slate-600">survey_id, subscription_id, reason, retention_used, …</code>
                <p class="mt-2 text-xs text-slate-400">
                    Export with <span class="font-mono text-slate-500">07-export-cancellation-form.sql</span> and upload it here.
                    It fills the Cancellation reasons panel on the Subscribers tab: why people cancelled and who took the retention discount.
                </p>
            </div>
        </div>
    </section>
</div>
@endsection
