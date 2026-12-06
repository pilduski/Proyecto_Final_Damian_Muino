@if ($paginator->hasPages())
    <nav class="row-actions mt-2" style="justify-content:center">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm" style="opacity:.5">« Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-ghost btn-sm">« Anterior</a>
        @endif

        <span class="btn btn-sm" style="background:var(--beige-200);color:var(--brown-700)">
            Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-ghost btn-sm">Siguiente »</a>
        @else
            <span class="btn btn-ghost btn-sm" style="opacity:.5">Siguiente »</span>
        @endif
    </nav>
@endif
