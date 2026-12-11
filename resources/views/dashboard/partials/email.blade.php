@php
    // [metric key, label, icon, explanation, supporting metric]
    $emailSections = [
        'email-campaigns' => [
            'Campaigns',
            'Performance of one-off emails sent to a list or segment.',
            [
                ['revenue', 'Attributed revenue', 'dollar', 'Order revenue attributed to campaigns by Klaviyo.', null],
                ['conversions', 'Attributed orders', 'bag', 'Orders attributed to campaigns by Klaviyo.', null],
                ['click_rate', 'Click rate', 'arrow_path', 'Unique clicks divided by delivered emails.', 'clicks_unique'],
                ['delivery_rate', 'Delivery rate', 'check_circle', 'Delivered emails divided by recipients.', null],
                ['open_rate', 'Open rate', 'users', 'Apple Mail Privacy Protection can preload messages and inflate opens. Use click rate to assess engagement.', 'opens_unique'],
                ['subscribers', 'New list subscribers', 'user_plus', 'Profiles that joined the Klaviyo newsletter list during the selected period.', null],
                ['sub_created_conversions', 'New subscriptions', 'user_plus', 'WooCommerce subscription sign-ups attributed to campaigns.', 'sub_created_revenue'],
                ['sub_renewal_conversions', 'Subscription renewals', 'arrow_path', 'WooCommerce subscription renewals attributed to campaigns.', 'sub_renewal_revenue'],
            ],
        ],
        'email-flows' => [
            'Automated flows',
            'Performance of automated emails triggered by customer activity.',
            [
                ['flow_revenue', 'Attributed revenue', 'dollar', 'Order revenue attributed to automated flows by Klaviyo.', null],
                ['flow_conversions', 'Attributed orders', 'bag', 'Orders attributed to automated flows by Klaviyo.', null],
                ['flow_click_rate', 'Click rate', 'arrow_path', 'Unique clicks divided by delivered emails.', 'flow_clicks_unique'],
                ['flow_delivery_rate', 'Delivery rate', 'check_circle', 'Delivered emails divided by recipients.', null],
                ['flow_open_rate', 'Open rate', 'users', 'Apple Mail Privacy Protection can preload messages and inflate opens. Use click rate to assess engagement.', 'flow_opens_unique'],
                ['flow_sub_created_conversions', 'New subscriptions', 'user_plus', 'WooCommerce subscription sign-ups attributed to automated flows.', 'flow_sub_created_revenue'],
                ['flow_sub_renewal_conversions', 'Subscription renewals', 'arrow_path', 'WooCommerce subscription renewals attributed to automated flows.', 'flow_sub_renewal_revenue'],
            ],
        ],
    ];
@endphp
<div data-workspace-view="email" x-show="view === 'email'" x-cloak class="analytics-workspace" x-data="workspaceTabs('email-campaigns')">
    <section class="insight-panel email-status" aria-labelledby="klaviyo-title">
        <div class="workspace-panel-heading">
            <div>
                <h2 id="klaviyo-title">Klaviyo performance</h2>
                <p class="workspace-panel-description" x-show="klaviyo.syncedAt">
                    Last synced <span x-text="klaviyo.syncedAt ? new Date(klaviyo.syncedAt).toLocaleString('en-GB', { timeZone: 'Europe/London', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' UK' : ''"></span>
                </p>
            </div>
            <div class="workspace-panel-actions no-print" x-show="klaviyo.state !== 'not_configured'">
                <button type="button" @click="refreshKlaviyo()" :disabled="klaviyoRefreshing" class="ui-button-secondary">
                    <svg aria-hidden="true" class="size-4" :class="klaviyoRefreshing ? 'motion-safe:animate-spin' : ''"
                         fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['arrow_path'] }}"/>
                    </svg>
                    <span x-text="klaviyoRefreshing ? 'Refreshing…' : 'Refresh now'"></span>
                </button>
            </div>
        </div>
        <p class="workspace-panel-description mt-2" role="status" x-show="klaviyo.state === 'syncing'">Syncing the selected period with Klaviyo…</p>
    </section>

    <div class="insight-empty" role="status" x-show="klaviyo.state === 'loading'">Loading email metrics…</div>
    <div class="insight-empty" role="status" x-show="klaviyo.state === 'syncing' && !Object.keys(klaviyo.tiles || {}).length">
        The metrics will appear when the first sync for this period completes.
    </div>
    <div class="insight-empty" x-show="klaviyo.state === 'pending'">Email metrics are pending for this period.</div>
    <div class="insight-empty" x-show="klaviyo.state === 'not_configured'">
        Klaviyo isn’t connected. Set <code>KLAVIYO_API_KEY</code> and <code>KLAVIYO_LIST_ID</code> in <code>.env</code> to connect it.
    </div>
    <div class="insight-empty" role="alert" x-show="['failed', 'error'].includes(klaviyo.state)">
        <span class="font-semibold">Klaviyo sync failed.</span>
        <span x-text="klaviyo.error || 'Unknown error.'"></span>
    </div>

    <div class="insight-panel record-browser"
         x-show="klaviyo.state === 'ok' || (klaviyo.state === 'syncing' && Object.keys(klaviyo.tiles || {}).length)">
        @include('dashboard.partials.workspace-tabs', [
            'tabPrefix' => 'email',
            'tablistLabel' => 'Email performance',
            'tabs' => ['email-campaigns' => ['Campaigns'], 'email-flows' => ['Automated flows']],
        ])

        @foreach ($emailSections as $tab => [$heading, $description, $tiles])
            <section id="{{ $tab }}" class="workspace-tab-panel" role="tabpanel" aria-labelledby="email-tab-{{ $tab }}"
                     tabindex="0" x-show="activeTab === '{{ $tab }}'">
                <h2>{{ $heading }}</h2>
                <p class="workspace-panel-description">{{ $description }}</p>
                <div class="email-metrics mt-3">
                    @foreach ($tiles as [$k, $label, $icon, $tip, $sub])
                        @include('dashboard.partials.klaviyo-tile', compact('k', 'label', 'icon', 'tip', 'sub'))
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <details class="insight-record email-attribution" x-show="klaviyo.state !== 'not_configured'">
        <summary class="insight-summary">
            <span class="insight-record-title">How email revenue is attributed</span>
            @include('dashboard.partials.disclosure-chevron')
        </summary>
        <p class="insight-disclosure text-sm text-ui-secondary">
            Klaviyo credits orders and subscription events, including automatic renewals, within its attribution window after an email open or click.
            Acquisition credits new subscriptions to the last tracked click before sign-up, so the two views can report different counts.
        </p>
    </details>
</div>
