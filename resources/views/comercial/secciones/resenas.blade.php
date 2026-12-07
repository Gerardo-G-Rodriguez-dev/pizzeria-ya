<section id="resenas" class="py-5 fondo-alterno">
    <div class="container">
        <h2>Reseñas</h2>

        <div class="row g-3">
            @foreach (config('pizzeria.resenas') as $resena)
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="estrellas">{{ str_repeat('★', $resena['calificacion']) }}{{ str_repeat('☆', 5 - $resena['calificacion']) }}</div>
                            <p class="small my-2">{{ $resena['comentario'] }}</p>
                            <strong class="small">{{ $resena['nombre'] }}</strong>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>