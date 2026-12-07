<section id="nosotros" class="py-5">
    <div class="container">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-6">
                <h2>Quiénes somos</h2>
                <p>Desde hace más de diez años horneamos en el Centro Histórico. Amasamos a diario y usamos ingredientes frescos.</p>
                <div class="row g-2 text-center">
                    <div class="col-4"><div class="card card-body py-3">🍅<br><strong class="small">Frescos</strong></div></div>
                    <div class="col-4"><div class="card card-body py-3">🔥<br><strong class="small">Al momento</strong></div></div>
                    <div class="col-4"><div class="card card-body py-3">🛵<br><strong class="small">Rápida</strong></div></div>
                </div>
            </div>
            <div class="col-lg-6">
                <img class="imagen-redondeada imagen-nosotros" src="{{ asset('img/nosotros/local.jpg') }}" alt="Nuestro local">
            </div>
        </div>

        <div class="row g-3">
            @foreach (['fachada' => 'Fachada del local', 'cocina' => 'Nuestra cocina', 'equipo' => 'Nuestro equipo', 'pepperoni' => 'Pizza de pepperoni', 'mexicana' => 'Pizza mexicana', 'mesa' => 'Mesas del local'] as $archivo => $descripcion)
                <div class="col-6 col-md-4">
                    <img class="imagen-redondeada imagen-galeria" src="{{ asset('img/galeria/' . $archivo . '.jpg') }}" alt="{{ $descripcion }}">
                </div>
            @endforeach
        </div>
    </div>
</section>