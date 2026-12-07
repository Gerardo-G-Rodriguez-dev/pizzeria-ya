@props(['ruta'])

<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-light btn-sm" download
       href="{{ route($ruta, array_merge(request()->except('page'), ['formato' => 'pdf'])) }}">Exportar PDF</a>
    <a class="btn btn-light btn-sm" download
       href="{{ route($ruta, array_merge(request()->except('page'), ['formato' => 'xlsx'])) }}">Exportar Excel</a>
</div>