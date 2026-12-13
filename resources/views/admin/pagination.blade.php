@if ($paginator->total() > 0)
    <nav class="flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Pagination">
        <p class="text-muted">Showing <b class="text-navy">{{ $paginator->firstItem() }}</b>–<b class="text-navy">{{ $paginator->lastItem() }}</b> of <b class="text-navy">{{ $paginator->total() }}</b></p>
        @if ($paginator->hasPages())
            <ul class="flex flex-wrap items-center gap-1">
                <li>@if ($paginator->onFirstPage())<span class="adm-page opacity-40" aria-disabled="true">‹ Previous</span>@else<a class="adm-page" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Previous</a>@endif</li>
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li><span class="px-1 text-muted">…</span></li>
                    @else
                        @foreach ($element as $page => $url)
                            <li>@if ($page == $paginator->currentPage())<span class="adm-page !border-navy !bg-navy !text-white" aria-current="page">{{ $page }}</span>@else<a class="adm-page" href="{{ $url }}">{{ $page }}</a>@endif</li>
                        @endforeach
                    @endif
                @endforeach
                <li>@if ($paginator->hasMorePages())<a class="adm-page" href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>@else<span class="adm-page opacity-40" aria-disabled="true">Next ›</span>@endif</li>
            </ul>
        @endif
    </nav>
@endif
