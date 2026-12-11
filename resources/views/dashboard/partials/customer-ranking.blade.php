<section id="ranking" role="tabpanel" aria-labelledby="customer-tab-ranking" tabindex="0"
         class="workspace-tab-panel print-block" x-show="activeTab === 'ranking'" x-cloak x-insight-motion
         x-data="recordPagination" x-effect="setPageRows(rankedCustomers)">
    <div class="workspace-panel-heading">
        <h2>Paid spend ranking</h2>
        <label class="insight-field no-print" x-show="topCustomers.length && !topCustomerLoading" x-cloak>
            <span class="sr-only">Find a top customer</span>
            <input type="search" class="insight-input" placeholder="Email or customer ID" x-model="topCustomerSearch">
        </label>
    </div>
    <p class="insight-empty mt-4" role="status" x-show="topCustomerLoading" x-cloak>Loading customer ranking…</p>
    <div class="insight-empty mt-4" x-show="topCustomerError && !topCustomerLoading" x-cloak>
        Customer ranking could not be loaded.
        <button type="button" class="workspace-link ml-2" @click="fetchTopCustomers()">Retry</button>
    </div>
    <p class="insight-empty mt-4" role="status" x-show="!topCustomerLoading && !topCustomerError && !rankedCustomers.length" x-cloak
       x-text="topCustomers.length ? 'No ranked customers match your search.' : 'No paid customer orders in this period.'"></p>
    <ol class="premium-rank-list mt-3" x-show="!topCustomerLoading && paginationRows.length" x-cloak>
        <template x-for="(customer, index) in recordPageRows" :key="customer.customer_id">
            <li class="premium-rank-row" :class="{ 'premium-rank-leader premium-feature premium-feature-hold': customer.rank === 1 }"
                :value="customer.rank" :style="{ '--stagger': index }">
                <span class="premium-rank-number" :aria-label="'Rank ' + customer.rank" x-text="customer.rank"></span>
                <div class="min-w-0">
                    <p class="insight-record-title" x-text="customer.email || 'Customer #' + customer.customer_id"></p>
                    <p class="premium-rank-order-count" x-text="listCount(customer.orders) + (customer.orders === 1 ? ' paid order' : ' paid orders')"></p>
                </div>
                <strong class="insight-value premium-rank-spend text-right" x-effect="renderMetric($el, money(customer.spend))"></strong>
                <span class="premium-track premium-hatched premium-tone-teal" aria-hidden="true">
                    <span class="premium-fill" :style="{ width: customer.share + '%' }"></span>
                </span>
            </li>
        </template>
    </ol>
    @include('dashboard.partials.record-pagination', ['loading' => 'topCustomerLoading', 'unit' => 'ranked customers'])
</section>
