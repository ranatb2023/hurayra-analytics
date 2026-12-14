@extends('layouts.app')

@section('title', 'Integrations — Hurayra Pet Foods Analytics')
@section('heading', 'Integrations')
@section('description', 'Connect the Google accounts behind the Search & Ads reports.')

@php
    $products = [
        'gsc' => ['icon' => 'search-console', 'summary' => 'Clicks, impressions, queries and landing pages', 'account' => 'Property',
                  'unlocks' => ['Clicks and impressions from Google Search', 'Top search queries and landing pages', 'A daily trend for the selected period']],
        'ads' => ['icon' => 'ads', 'summary' => 'Spend, clicks and conversions by campaign', 'account' => 'Ads account',
                  'unlocks' => ['Spend, impressions and clicks by campaign', 'Conversions and conversion value', 'The last 30 days, refreshed on each sync']],
    ];
@endphp

@section('content')
<div data-workspace-page class="space-y-5">
    @if ($errors->any())
        <div role="alert" class="rounded-ui-row border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    @unless ($oauthConfigured)
        <div role="status" class="rounded-ui-row border border-amber-200 bg-(--ui-warning-tint) px-4 py-3 text-[13px] text-(--ui-warning)">
            Google sign-in is not set up yet. Add <code class="font-mono">GOOGLE_OAUTH_CLIENT_ID</code> and
            <code class="font-mono">GOOGLE_OAUTH_CLIENT_SECRET</code> to <code class="font-mono">.env</code>.
        </div>
    @endunless

    <div class="grid gap-5 xl:grid-cols-2">
        @foreach ($sources as $source => $item)
            @php
                $product = $products[$source];
                $connection = $item['connection'];
                $snapshot = $item['snapshot'];
                // The tone drives the card accent, the status pill and the mark badge:
                // success = working, warning = needs an action, info = .env fallback.
                [$statusLabel, $tone, $markState] = match (true) {
                    (bool) $connection?->reauth_required => ['Reconnect needed', 'warning', 'attention'],
                    $connection && ! $connection->account_id => ['Choose an account', 'warning', 'attention'],
                    (bool) $connection => ['Connected', 'success', 'connected'],
                    $item['fallback'] !== null && $item['fallback_via'] === 'bigquery' => ['Using BigQuery', 'info', null],
                    $item['fallback'] !== null => ['Using .env settings', 'info', null],
                    default => ['Not connected', 'warning', null],
                };
                $connectLabel = $connection?->reauth_required ? 'Reconnect '.$item['label'] : 'Connect '.$item['label'];
            @endphp
            <section aria-labelledby="integration-{{ $source }}"
                     data-tone="{{ $tone }}"
                     class="integration-card flex flex-col overflow-hidden rounded-ui-panel border border-(--ui-line) bg-white">
                <div class="integration-card-head flex items-start gap-4 px-5 pt-5 pb-1 sm:px-6">
                    <span class="integration-mark">
                        <x-google-icon :name="$product['icon']" />
                        @if ($markState)
                            <span class="integration-mark-state" data-state="{{ $markState }}">
                                @if ($markState === 'connected')
                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m2.5 6.2 2.3 2.3 4.7-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                @else
                                    <svg viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><rect x="5" y="2" width="2" height="5" rx="1"/><circle cx="6" cy="9.5" r="1.1"/></svg>
                                @endif
                            </span>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 id="integration-{{ $source }}" class="text-base font-semibold text-ui-heading">{{ $item['label'] }}</h2>
                            <span class="integration-status inline-flex items-center gap-1.5 rounded-ui-pill px-2.5 py-0.5 text-xs font-medium">
                                <span class="integration-status-dot" aria-hidden="true"></span>{{ $statusLabel }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-[13px] text-ui-secondary">{{ $product['summary'] }}</p>
                    </div>
                </div>

                <div class="flex-1 space-y-3 px-5 py-4 sm:px-6">
                    @if ($connection)
                        <dl class="grid gap-3 rounded-ui-row bg-(--ui-surface-subtle) px-4 py-3 text-sm sm:grid-cols-2">
                            <div class="min-w-0">
                                <dt class="text-xs text-ui-muted">Google account</dt>
                                <dd class="mt-0.5 wrap-break-word text-ui-heading">{{ $connection->google_email ?? 'Unknown' }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs text-ui-muted">{{ $product['account'] }}</dt>
                                <dd class="mt-0.5 wrap-break-word text-ui-heading">{{ $connection->account_name ?? 'Not chosen yet' }}</dd>
                            </div>
                        </dl>
                    @elseif ($item['fallback'] === null)
                        <div class="rounded-ui-row border border-amber-200 bg-(--ui-warning-tint) px-4 py-3">
                            <p class="text-[13px] font-medium text-(--ui-warning)">
                                Search &amp; Ads shows no {{ $source === 'gsc' ? 'search' : 'ad' }} data until this is connected.
                            </p>
                            <ul class="mt-2 space-y-1.5 text-[13px] text-ui-body">
                                @foreach ($product['unlocks'] as $unlock)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-(--ui-warning-fill)" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.25a.75.75 0 0 0-1.5 0v2.5h-2.5a.75.75 0 0 0 0 1.5h2.5v2.5a.75.75 0 0 0 1.5 0v-2.5h2.5a.75.75 0 0 0 0-1.5h-2.5v-2.5Z" clip-rule="evenodd"/></svg>
                                        {{ $unlock }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif ($item['fallback_via'] === 'bigquery')
                        <dl class="grid gap-3 rounded-ui-row bg-(--ui-surface-subtle) px-4 py-3 text-sm sm:grid-cols-2">
                            <div class="min-w-0">
                                <dt class="text-xs text-ui-muted">Ads account</dt>
                                <dd class="mt-0.5 text-ui-heading tabular-nums">{{ substr($item['fallback'], 0, 3) }}-{{ substr($item['fallback'], 3, 3) }}-{{ substr($item['fallback'], 6) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs text-ui-muted">Read from BigQuery</dt>
                                <dd class="mt-0.5 break-all text-ui-heading">{{ \App\Services\GoogleAdsBigQueryService::label() }}</dd>
                            </div>
                        </dl>
                        <p class="text-xs text-ui-secondary">Copied daily by a BigQuery Data Transfer, so figures run about a day behind. No Google Ads API access is needed.</p>
                    @else
                        <dl class="rounded-ui-row bg-(--ui-surface-subtle) px-4 py-3 text-sm">
                            <dt class="text-xs text-ui-muted">{{ $product['account'] }} from .env</dt>
                            <dd class="mt-0.5 break-all text-ui-heading">{{ $item['fallback'] }}</dd>
                        </dl>
                    @endif

                    @if ($snapshot?->synced_at || $snapshot?->failed)
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ui-secondary">
                            @if ($snapshot->synced_at)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-ui-pill {{ $snapshot->failed ? 'bg-slate-300' : 'bg-(--ui-success-fill)' }}" aria-hidden="true"></span>
                                    Last synced {{ $snapshot->synced_at->setTimezone(\App\Support\Clock::tz())->format('j M Y, H:i') }}.
                                </span>
                            @endif
                            @if ($snapshot->failed)
                                <span class="inline-flex items-center gap-1.5 font-medium text-(--ui-danger)">
                                    <span class="h-1.5 w-1.5 rounded-ui-pill bg-(--ui-danger-fill)" aria-hidden="true"></span>
                                    The latest sync failed.
                                </span>
                            @endif
                        </p>
                        @if ($snapshot->failed && ! $connection && filled($snapshot->details['error'] ?? null))
                            <p role="alert" class="rounded-ui-row border border-rose-200 bg-rose-50 px-3 py-2.5 text-[13px] text-rose-700">{{ $snapshot->details['error'] }}</p>
                        @endif
                    @endif

                    @if ($connection?->last_error)
                        <p role="alert" class="rounded-ui-row border border-amber-200 bg-(--ui-warning-tint) px-3 py-2.5 text-[13px] text-(--ui-warning)">
                            {{ $connection->last_error }}
                        </p>
                    @endif

                    @if ($item['choosing'])
                        @if ($item['choice_error'])
                            <p role="alert" class="rounded-ui-row border border-rose-200 bg-rose-50 px-3 py-2.5 text-[13px] text-rose-700">{{ $item['choice_error'] }}</p>
                        @elseif (empty($item['choices']))
                            <p class="rounded-ui-row bg-(--ui-surface-subtle) px-3 py-2.5 text-[13px] text-ui-body">
                                @if ($source === 'gsc')
                                    This Google account has no verified properties. Disconnect and use another account.
                                @else
                                    This Google account has no active Ads accounts it can report on. Check it is added to the Ads account
                                    in Google Ads &gt; Admin &gt; Access and security, then disconnect and connect again.
                                @endif
                            </p>
                        @else
                            <form method="POST" action="{{ route('integrations.select', $source) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                @method('PUT')
                                <label class="login-field min-w-0 flex-1 basis-56">
                                    Choose the {{ strtolower($product['account']) }}
                                    <select name="account" required
                                            class="min-h-10 rounded-ui-control border border-(--ui-line) bg-white px-2.5 text-sm text-ui-heading hover:border-(--ui-line-hover)">
                                        @foreach ($item['choices'] as $choice)
                                            <option value="{{ $choice['id'] }}" @selected($connection->account_id === $choice['id'])>{{ $choice['name'] }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="submit" class="ui-button-primary min-h-10">Save and sync</button>
                                @if ($connection->account_id)
                                    <a href="{{ route('integrations.index') }}" class="ui-button-secondary min-h-10">Cancel</a>
                                @endif
                            </form>
                        @endif
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-(--ui-line) px-5 py-4 sm:px-6">
                    @if (! $connection || $connection->reauth_required)
                        <form method="POST" action="{{ route('integrations.connect', $source) }}">
                            @csrf
                            <button type="submit" class="google-button" @disabled(! $oauthConfigured) aria-label="{{ $connectLabel }} with Google">
                                <x-google-icon name="g" />
                                {{ $connectLabel }}
                            </button>
                        </form>
                    @endif
                    @if ($connection?->account_id && ! $item['choosing'] && ! $connection->reauth_required)
                        <a href="{{ route('integrations.index', ['choose' => $source]) }}" class="ui-button-tone" data-tone="caution">
                            Change {{ strtolower($product['account']) }}
                        </a>
                    @endif
                    @if ($connection?->account_id || (! $connection && $item['fallback'] !== null))
                        <form method="POST" action="{{ route('integrations.sync', $source) }}">
                            @csrf
                            <button type="submit" class="ui-button-tone" data-tone="success">Sync now</button>
                        </form>
                    @endif
                    @if ($connection)
                        <form method="POST" action="{{ route('integrations.disconnect', $source) }}" class="ml-auto"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from('Disconnect '.$item['label'].' and revoke the dashboard\'s Google access?') }})">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ui-button-tone" data-tone="danger">Disconnect</button>
                        </form>
                    @endif
                </div>
            </section>
        @endforeach
    </div>

    <details class="integration-help rounded-ui-row border border-(--ui-line) bg-white px-4 py-3 text-[13px]">
        <summary class="flex cursor-pointer list-none items-center gap-2.5 font-medium text-ui-heading">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-ui-detail bg-(--ui-teal-tint) text-(--ui-teal)" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
            </span>
            <span class="flex-1">Google Cloud redirect URI</span>
            <svg class="integration-help-chevron h-4 w-4 text-ui-muted" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
        </summary>
        <p class="mt-2 text-ui-secondary">Add this as an authorized redirect URI on the OAuth client:</p>
        <code class="mt-1.5 block break-all rounded-ui-detail bg-(--ui-surface-subtle) px-2.5 py-1.5 font-mono text-xs text-ui-heading">{{ $redirectUri }}</code>
    </details>
</div>
@endsection
