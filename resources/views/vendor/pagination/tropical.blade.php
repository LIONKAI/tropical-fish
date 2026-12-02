@if ($paginator->hasPages() || $paginator->total() > 0)
<nav class="paginador" role="navigation" aria-label="Paginación">
    <span class="paginador-info">
        Mostrando {{ $paginator->firstItem() ?? 0 }} a {{ $paginator->lastItem() ?? 0 }} de {{ $paginator->total() }} registros
    </span>
    @if ($paginator->hasPages())
    <span class="paginador-botones">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm btn-secundario deshabilitado" aria-disabled="true">‹ Anterior</span>
        @else
            <a class="btn btn-sm btn-secundario" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="paginador-sep">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="btn btn-sm btn-primario" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="btn btn-sm btn-secundario" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a class="btn btn-sm btn-secundario" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente ›</a>
        @else
            <span class="btn btn-sm btn-secundario deshabilitado" aria-disabled="true">Siguiente ›</span>
        @endif
    </span>
    @endif
</nav>
@endif
