@extends('layouts.comercial')

@section('titulo', 'Arma tu pizza | Pizzería Ya')

@section('contenido')
    <div id="armador" class="container py-4 contenedor-armador">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong id="texto-paso">Paso 1 de 6</strong>
            <a class="btn btn-light btn-sm" href="{{ route('inicio') }}">Cerrar</a>
        </div>

        <div class="progress mb-4">
            <div class="progress-bar" id="barra-progreso"></div>
        </div>

        <div id="mensaje-error" class="alert alert-danger d-none"></div>

        <div class="row g-4">
            <div class="col-lg-8">
                <h2 id="titulo-paso"></h2>
                <div id="contenido-paso"></div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-light" id="boton-atras">Atrás</button>
                    <button type="button" class="btn btn-primary" id="boton-siguiente">Siguiente</button>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sticky-top resumen-fijo">
                    <div class="card-body">
                        <strong>Tu pizza</strong>
                        <div id="resumen-nombre" class="text-muted small my-1"></div>
                        <div id="resumen-precio" class="precio fs-2">$0</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalIngredientes" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <h3 class="h5">Agregar ingrediente</h3>
                    <input id="buscador-ingredientes" type="search" class="form-control rounded-pill my-2" placeholder="🔍 Buscar">
                    <div id="lista-ingredientes"></div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="boton-confirmar-ingredientes">Agregar (0)</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalOtraPizza" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <h3 class="h5">¿Deseas agregar otra pizza o realizar el pedido?</h3>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a class="btn btn-light" href="{{ route('inicio') }}">Cancelar</a>
                        <a class="btn btn-outline-primary" href="{{ route('armador') }}">Otra pizza</a>
                        <a class="btn btn-primary" href="{{ route('carrito') }}">Realizar pedido</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.datosArmador = @json($datosArmador);
    </script>
@endsection