@php
    $avisosServidor = [];

    if (session('estado')) {
        $avisosServidor[] = ['tipo' => 'exito', 'texto' => session('estado')];
    }

    foreach (['general', 'pedido'] as $clave) {
        if ($errors->has($clave)) {
            $avisosServidor[] = ['tipo' => 'error', 'texto' => $errors->first($clave)];
        }
    }
@endphp

<div id="avisos-servidor" class="d-none" data-avisos="{{ json_encode($avisosServidor) }}"></div>

<div id="contenedor-avisos" class="toast-container position-fixed top-0 end-0 p-3 contenedor-avisos"></div>

<div class="modal fade" id="modal-confirmacion" tabindex="-1" aria-labelledby="modal-confirmacion-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body">
                <h3 class="h5" id="modal-confirmacion-titulo">¿Estás seguro?</h3>
                <p class="small text-muted mb-0" id="modal-confirmacion-texto"></p>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Volver</button>
                    <button type="button" class="btn btn-primary" id="boton-confirmacion-aceptar">Sí, continuar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="pantalla-carga" class="pantalla-carga" role="status" aria-live="polite" aria-hidden="true">
    <div class="text-center">
        <div class="carga-logo">
            <span class="carga-anillo"></span>
            <span class="carga-circulo"><span class="carga-centro"></span></span>
        </div>
        <div class="fw-semibold small mt-3">Cargando...</div>
    </div>
</div>