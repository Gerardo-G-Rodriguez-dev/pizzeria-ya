@if ($pedidosPausados)
    <div class="container pt-3">
        <div class="alert alert-warning mb-0">
            <strong>Cerrado temporalmente.</strong> {{ $mensajePausa }}
        </div>
    </div>
@endif