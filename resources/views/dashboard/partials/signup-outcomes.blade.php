<section class="insight-panel premium-module premium-signups mt-4" aria-labelledby="signup-outcomes-title" x-insight-motion>
    <div class="premium-heading">
        <div>
            <h3 id="signup-outcomes-title">Cancellation outcomes</h3>
            <p>Sign-ups from <span x-text="periodLabel || 'the selected period'"></span>, tracked through today.</p>
        </div>
    </div>
    <div class="premium-outcome-grid">
        @foreach ([
            'cancelled_without_purchase' => ['No purchase', 'Never completed an order.', 'pink'],
            'cancelled_with_purchase' => ['Purchased', 'Completed at least one order.', 'teal'],
        ] as $key => [$label, $description, $tone])
            <div class="premium-outcome premium-tone-{{ $tone }}" title="{{ $signupCohortCards[$key]['help'] }}">
                <span class="premium-reason-label"><span class="premium-color-dot" aria-hidden="true"></span>{{ $label }}</span>
                <strong x-effect="renderMetric($el, value('{{ $key }}'))"></strong>
                <span class="premium-reason-note">{{ $description }}</span>
            </div>
        @endforeach
    </div>
</section>
