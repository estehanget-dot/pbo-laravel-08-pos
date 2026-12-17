@if ($paginator->hasPages())
    <nav class="pager" aria-label="Navigasi Halaman">
        @if ($paginator->onFirstPage())
            <span class="pager-item disabled" aria-disabled="true">‹ Sebelumnya</span>
        @else
            <a class="pager-item" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pager-item disabled" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pager-item active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pager-item" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pager-item" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya ›</a>
        @else
            <span class="pager-item disabled" aria-disabled="true">Berikutnya ›</span>
        @endif
    </nav>
@endif
