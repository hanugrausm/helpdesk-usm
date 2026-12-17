@if($pages->total() || $pages->currentPage()>1)
<div class="pager">
    <span>{{ $pages->firstItem() ?? 0 }}–{{ $pages->lastItem() ?? 0 }} dari {{ $pages->total() }} hasil</span>
    <div class="row">
        @if($pages->previousPageUrl())<a class="square" aria-label="Sebelumnya" href="{{ $pages->previousPageUrl() }}"><i aria-hidden="true" class="icon-chevron-left"></i></a>@endif
        <b>{{ $pages->currentPage() }} / {{ $pages->lastPage() }}</b>
        @if($pages->nextPageUrl())<a class="square" aria-label="Berikutnya" href="{{ $pages->nextPageUrl() }}"><i aria-hidden="true" class="icon-chevron-right"></i></a>@endif
    </div>
</div>
@endif
