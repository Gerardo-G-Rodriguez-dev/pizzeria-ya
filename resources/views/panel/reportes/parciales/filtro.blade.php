<form method="GET" action="{{ $accion }}" class="d-flex flex-wrap align-items-end gap-2 mb-2">
    <div>
        <label class="form-label small mb-1" for="desde">Desde</label>
        <input type="date" id="desde" name="desde" value="{{ old('desde', $desde->format('Y-m-d')) }}"
               max="{{ now()->format('Y-m-d') }}"
               class="form-control form-control-sm @error('desde') is-invalid @enderror">
        @error('desde')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div>
        <label class="form-label small mb-1" for="hasta">Hasta</label>
        <input type="date" id="hasta" name="hasta" value="{{ old('hasta', $hasta->format('Y-m-d')) }}"
               max="{{ now()->format('Y-m-d') }}"
               class="form-control form-control-sm @error('hasta') is-invalid @enderror">
        @error('hasta')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-sm">Aplicar</button>
</form>

<div class="d-flex flex-wrap gap-2 mb-2">
    @foreach ($atajos as $etiqueta => $url)
        <a class="btn btn-light btn-sm" href="{{ $url }}">{{ $etiqueta }}</a>
    @endforeach
</div>

<p class="text-muted small mb-4">
    Periodo: {{ $desde->translatedFormat('j M Y') }} al {{ $hasta->translatedFormat('j M Y') }} · {{ $textoSucursal }}
</p>

@php
    $rutaExportar = request()->routeIs('panel.reportes.quejas')
        ? 'panel.exportar.reportes.quejas'
        : 'panel.exportar.reportes';
@endphp

<div class="mb-4">
    <x-botones-exportar :ruta="$rutaExportar" />
</div>