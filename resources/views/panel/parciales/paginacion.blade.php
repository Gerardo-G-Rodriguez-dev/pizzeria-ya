@if ($paginator->hasPages())
    <nav class="d-flex justify-content-between align-items-center mt-3">
        <small class="text-muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</small>

        <div class="d-flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-light btn-sm disabled">Anterior</span>
            @else
                <a class="btn btn-light btn-sm" href="{{ $paginator->previousPageUrl() }}">Anterior</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="btn btn-light btn-sm" href="{{ $paginator->nextPageUrl() }}">Siguiente</a>
            @else
                <span class="btn btn-light btn-sm disabled">Siguiente</span>
            @endif
        </div>
    </nav>
@endif