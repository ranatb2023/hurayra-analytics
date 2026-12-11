<div class="record-pagination" x-show="paginationRows.length && !({{ $loading }})" x-cloak>
    <p role="status" aria-atomic="true">
        <span x-text="listCount(recordPageStart + 1) + '–' + listCount(recordPageEnd) + ' of ' + listCount(paginationRows.length)"></span>
        {{ $unit ?? 'customers' }}
    </p>
    <div class="record-page-controls no-print" role="group" aria-label="Pagination" x-show="recordPageCount > 1">
        <button type="button" class="record-page-button" @click="recordPage > 1 && recordPage--" :aria-disabled="recordPage === 1" aria-label="Previous page">
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m12 5-5 5 5 5"/></svg>
        </button>
        <span x-text="recordPage + ' / ' + recordPageCount"></span>
        <button type="button" class="record-page-button" @click="recordPage < recordPageCount && recordPage++" :aria-disabled="recordPage === recordPageCount" aria-label="Next page">
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m8 5 5 5-5 5"/></svg>
        </button>
    </div>
</div>
