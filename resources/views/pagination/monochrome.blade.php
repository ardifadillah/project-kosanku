@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Navigasi halaman">
        <div class="pager-info">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }}
        </div>

        <div class="pager-links">
            @if ($paginator->onFirstPage())
                <span class="pager-link disabled" aria-disabled="true">‹ Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   class="pager-link"
                   rel="prev">
                    ‹ Sebelumnya
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pager-link disabled" aria-disabled="true">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pager-link active" aria-current="page">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="pager-link">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   class="pager-link"
                   rel="next">
                    Berikutnya ›
                </a>
            @else
                <span class="pager-link disabled" aria-disabled="true">Berikutnya ›</span>
            @endif
        </div>
    </nav>
@endif
