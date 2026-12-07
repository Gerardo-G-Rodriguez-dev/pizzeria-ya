<section id="promociones" class="py-5 fondo-alterno">
    <div class="container">
        <h2>Promociones</h2>

        <div class="row g-3">
            @foreach (config('pizzeria.promociones') as $promocion)
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 border-start border-5 border-{{ $promocion['color'] }}">
                        <div class="card-body">
                            <h3 class="h5">{{ $promocion['titulo'] }}</h3>
                            <p class="text-muted">
                                {{ $promocion['descripcion'] }}<br>
                                <small>Vigencia: {{ $promocion['vigencia'] }}</small>
                            </p>
                            <a class="btn btn-primary btn-sm" href="{{ route('armador') }}">Aprovechar</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mt-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="h5 mb-0">Pedidos para eventos y pizzas por mayor</h3>
                <a class="btn btn-outline-primary"
                   href="https://wa.me/{{ config('pizzeria.whatsapp') }}?text={{ rawurlencode('Quiero cotizar un pedido') }}"
                   target="_blank" rel="noopener">Cotizar por WhatsApp</a>
            </div>
        </div>
    </div>
</section>