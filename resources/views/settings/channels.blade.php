@extends('layouts.app')

@section('title', 'Channel rules — Hurayra Pet Foods Analytics')
@section('heading', 'Channel rules')
@section('description', 'Map WooCommerce traffic sources and mediums to the channels shown in Acquisition.')

@section('content')
<div data-workspace-page class="space-y-5">
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ implode(' ', $errors->all()) }}
        </div>
    @endif

    <section aria-labelledby="new-rule" class="rounded-2xl border border-slate-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="new-rule" class="text-lg font-bold tracking-tight text-slate-900">Add a rule</h2>
            <p class="mt-1 text-sm text-slate-500">Enter sources and mediums as comma-separated lists.</p>
        </div>
        @include('settings.partials.channel-rule-form', ['priority' => ($rules->max('priority') ?? 0) + 10])
    </section>

    <section aria-labelledby="existing-rules" class="rounded-2xl border border-slate-200/70 bg-white shadow-sm">
        <div class="px-5 py-4 sm:px-6">
            <h2 id="existing-rules" class="text-lg font-bold tracking-tight text-slate-900">Existing rules</h2>
            <p class="mt-1 text-sm text-slate-500">Lower priority numbers run first. Leave mediums blank to match any medium.</p>
            <details class="mt-2 text-xs text-slate-500">
                <summary class="cursor-pointer font-semibold text-slate-700">How sources are matched</summary>
                <p class="mt-2 max-w-2xl leading-relaxed">
                    A rule matches when the subscription's <code class="font-mono">utm_source</code> is in its source list
                    and its <code class="font-mono">utm_medium</code> matches any mediums listed. When a source is missing,
                    the rule uses WooCommerce's source type, such as <code class="font-mono">typein</code>
                    or <code class="font-mono">organic</code>. Matching ignores case. Unmatched sources appear as
                    <span class="font-semibold">Other</span>.
                </p>
            </details>
        </div>
        <div class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse ($rules as $rule)
                @include('settings.partials.channel-rule-form', ['rule' => $rule, 'priority' => $rule->priority])
            @empty
                <p class="px-5 py-6 text-sm text-slate-500 sm:px-6">No channel rules yet.</p>
            @endforelse
        </div>
    </section>

    <div class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <h2 id="unmapped-sources" class="text-lg font-bold tracking-tight text-slate-700">Unmapped sources <span class="font-medium text-slate-400">· reported as Other</span></h2>
            <p class="mt-1 text-xs text-slate-500">Raw values no rule matches yet. Add one to a rule above to give it a channel.</p>
        </div>
        <div role="region" aria-labelledby="unmapped-sources" tabindex="0" class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50/70 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-5 py-2.5">Source</th>
                        <th class="px-5 py-2.5">Medium</th>
                        <th class="px-5 py-2.5 text-right">Subscriptions</th>
                        <th class="px-5 py-2.5 text-right">Orders</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($unmapped as $u)
                        <tr>
                            <td class="px-5 py-2 font-mono text-xs text-slate-700">{{ $u['source'] }}</td>
                            <td class="px-5 py-2 font-mono text-xs text-slate-500">{{ $u['medium'] ?? '(none)' }}</td>
                            <td class="px-5 py-2 text-right tabular-nums text-slate-600">{{ number_format($u['subscriptions']) }}</td>
                            <td class="px-5 py-2 text-right tabular-nums text-slate-600">{{ number_format($u['orders']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-sm text-slate-400">Every source is mapped.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
