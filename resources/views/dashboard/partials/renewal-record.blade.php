@php $failed ??= false; @endphp
<details name="{{ $failed ? 'failed-renewals' : 'upcoming-renewals' }}" class="insight-record">
    <summary class="insight-summary renewal-summary">
        <span class="min-w-0">
            <span class="insight-record-title" x-text="row.customer || 'Subscription #' + row.id"></span>
            <span class="mt-0.5 block text-xs text-ui-muted" x-text="{{ $failed ? "'On hold since ' + shortDate(row.held_at)" : "'#' + row.id" }}"></span>
        </span>
        <span class="flex min-w-0 flex-col items-end gap-1">
            <strong class="insight-value" x-text="moneyOrDash(row.amount)"></strong>
            @unless ($failed)
                <span x-show="row.first_renewal" class="insight-badge insight-badge-warning">First renewal</span>
            @endunless
        </span>
        @include('dashboard.partials.disclosure-chevron')
    </summary>
    <div class="insight-disclosure">
        <dl class="insight-detail-grid">
            <div><dt>Subscription</dt><dd x-text="'#' + row.id"></dd></div>
            @if ($failed)
                <div><dt>First paid</dt><dd x-text="shortDate(row.first_paid_at)"></dd></div>
                <div><dt>On hold since</dt><dd x-text="shortDate(row.held_at)"></dd></div>
            @else
                <div><dt>Scheduled payment</dt><dd x-text="shortDate(row.due_at)"></dd></div>
                <div><dt>Payments so far</dt><dd x-text="listCount(row.payments_so_far)"></dd></div>
            @endif
            <div><dt>Acquisition source</dt><dd x-text="sourceLabel(row.source)"></dd></div>
        </dl>
    </div>
</details>
