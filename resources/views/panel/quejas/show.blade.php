@extends('layouts.panel')

@section('titulo', 'Queja #' . $queja->id)

@section('contenido')
    <a class="btn btn-light btn-sm mb-3" href="{{ route('panel.quejas.index') }}">← Volver a quejas</a>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge text-bg-{{ $queja->estado->claseBootstrap() }}">{{ $queja->estado->etiqueta() }}</span>
                        <span class="small text-muted">{{ $queja->tipo->etiqueta() }}</span>
                    </div>

                    <h2 class="h6 fw-bold">Descripción original</h2>
                    <p class="mb-3">{!! nl2br(e($queja->descripcion)) !!}</p>

                    @if (filled($queja->comentario_repartidor))
                        <h2 class="h6 fw-bold">Comentario del repartidor</h2>
                        <p class="mb-3">{!! nl2br(e($queja->comentario_repartidor)) !!}</p>
                    @endif

                    @if (filled($queja->solucion))
                        <h2 class="h6 fw-bold">Solución</h2>
                        <p class="mb-0">{!! nl2br(e($queja->solucion)) !!}</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h2 class="h6 fw-bold">Seguimiento</h2>
                    <ul class="linea-tiempo list-unstyled small">
                        @foreach ($queja->notas->sortBy('id') as $nota)
                            <li>
                                <strong>{{ $nota->autor?->nombre ?? 'Sistema' }}</strong>
                                · {{ $nota->created_at->translatedFormat('j M, g:i a') }}
                                <div class="{{ $nota->es_sistema ? 'text-muted' : '' }}">{!! nl2br(e($nota->texto)) !!}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body small">
                    <div>
                        Pedido:
                        @can('ver', $queja->pedido)
                            <a href="{{ route('panel.pedidos.show', $queja->pedido) }}">#{{ $queja->pedido_id }}</a>
                        @else
                            #{{ $queja->pedido_id }}
                        @endcan
                    </div>
                    <div>Sucursal: {{ $queja->sucursal->nombre }}</div>
                    <div>Registrada por: {{ $queja->registradaPor?->nombre ?? 'Sistema' }}</div>
                    <div>Fecha: {{ $queja->created_at->translatedFormat('j M Y, g:i a') }}</div>
                    @if ($queja->resuelta_en)
                        <div>Resuelta: {{ $queja->resuelta_en->translatedFormat('j M Y, g:i a') }}</div>
                    @endif
                </div>
            </div>

            @if ($puedeGestionar)
                <div class="card mb-3">
                    <div class="card-body">
                        <h2 class="h6 fw-bold">Cambiar estado</h2>

                        @foreach ($siguientes as $siguiente)
                            @if ($siguiente === \App\Enums\EstadoQueja::Resuelta)
                                <form method="POST" action="{{ route('panel.quejas.estado', $queja) }}" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="estado" value="resuelta">
                                    <textarea name="solucion" rows="3" maxlength="1000" placeholder="Solución aplicada"
                                              class="form-control mb-2 @error('solucion') is-invalid @enderror">{{ old('solucion') }}</textarea>
                                    @error('solucion')
                                        <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                                    @enderror
                                    <button type="submit" class="btn btn-primary w-100">Marcar como resuelta</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('panel.quejas.estado', $queja) }}" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                                    <button type="submit" class="btn btn-light w-100">
                                        {{ $queja->estado === \App\Enums\EstadoQueja::Resuelta ? 'Reabrir (en seguimiento)' : 'Pasar a ' . $siguiente->etiqueta() }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('panel.quejas.notas', $queja) }}" class="card">
                    @csrf
                    <div class="card-body">
                        <h2 class="h6 fw-bold">Agregar nota</h2>
                        <textarea name="texto" rows="3" maxlength="1000" required placeholder="Seguimiento o corrección"
                                  class="form-control mb-2 @error('texto') is-invalid @enderror">{{ old('texto') }}</textarea>
                        @error('texto')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-outline-primary w-100">Agregar nota</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection