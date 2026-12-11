<div x-show="cancelSurvey.open && cs().rows.length" x-cloak class="border-t border-slate-100 p-5">
    <p x-show="!cancelSurveyRows().length" class="insight-empty">No responses match this selection.</p>
    <div class="insight-records">
        <template x-for="(r, i) in cancelSurveyRows()" :key="r.survey_id ?? ('subscription-' + r.subscription_id + '-' + i)">
            <x-dashboard.record group="cancellation-records" heading="r.customer || (r.subscription_id ? 'Subscription #' + r.subscription_id : 'Cancellation response')"
                                caption="r.submitted_at || 'Submission date unavailable'">
                <x-slot:highlight>
                    <span class="insight-badge" x-text="r.reason_label"></span>
                </x-slot:highlight>
                <dl class="insight-detail-grid">
                    <div><dt>Subscription</dt><dd x-text="r.subscription_id ? '#' + r.subscription_id : '—'"></dd></div>
                    <div><dt>Status now</dt><dd x-text="pretty(r.subscription_status)"></dd></div>
                    <div><dt>Satisfaction</dt><dd x-text="pretty(r.satisfaction)"></dd></div>
                    <div><dt>Would return</dt><dd x-text="pretty(r.would_return)"></dd></div>
                    <div><dt>Retention discount</dt><dd x-text="r.retention_accepted ? (r.retention_percent ? Math.round(r.retention_percent) + '% · ' : '') + (r.retention_spent ? 'Used' : 'Unused') : 'Declined'"></dd></div>
                </dl>
                <div x-show="r.feedback" class="mt-3 border-t border-slate-100 pt-3 text-sm text-ui-body">
                    <p class="mb-1 text-xs font-semibold text-ui-secondary">Feedback</p>
                    <p class="wrap-anywhere whitespace-pre-wrap" x-text="r.feedback"></p>
                </div>
            </x-dashboard.record>
        </template>
    </div>
</div>
