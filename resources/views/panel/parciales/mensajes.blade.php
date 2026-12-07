@if ($pedidosPausados)
    <div class="alert alert-warning">
        <strong>Los pedidos están pausados.</strong>
        <a href="{{ route('panel.configuracion') }}">Ir a Configuración</a> para reanudarlos.
    </div>
@endif