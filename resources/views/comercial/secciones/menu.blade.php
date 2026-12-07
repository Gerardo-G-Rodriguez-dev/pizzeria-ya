<section id="menu" class="py-5">
    <div class="container">
        <h2>Menú</h2>

        <ul class="nav nav-pills mb-4" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" type="button" data-bs-toggle="pill" data-bs-target="#pestana-pizzas">Pizzas</button>
            </li>
            @foreach ($categorias as $categoria)
                <li class="nav-item" role="presentation">
                    <button class="nav-link" type="button" data-bs-toggle="pill" data-bs-target="#pestana-{{ $categoria->id }}">{{ $categoria->nombre }}</button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="pestana-pizzas">
                <div class="row g-3">
                    @foreach ($pizzas as $elemento)
                        @php($pizza = $elemento['pizza'])
                        <div class="col-12 col-md-6 col-lg-3">
                            <div class="card h-100">
                                <img class="card-img-top" src="{{ $pizza->urlImagen() }}" alt="{{ $pizza->nombre }}">
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h6">{{ $pizza->nombre }}</h3>
                                    <div class="mb-1">
                                        @foreach ($pizza->etiquetas ?? [] as $etiqueta)
                                            <span class="badge etiqueta">{{ $etiqueta }}</span>
                                        @endforeach
                                    </div>
                                    <p class="text-muted small">{{ $pizza->descripcionVisible() }}</p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <span class="precio">desde ${{ $elemento['precio'] }}</span>
                                        <form method="POST" action="{{ route('carrito.rapido') }}">
                                            @csrf
                                            <input type="hidden" name="tipo" value="pizza">
                                            <input type="hidden" name="id" value="{{ $pizza->id }}">
                                            <button type="submit" class="btn btn-primary btn-sm">Agregar</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="col-12 col-md-6 col-lg-3">
                        <div class="card h-100 bloque-armar">
                            <div class="card-body d-flex flex-column justify-content-center">
                                <h3 class="h5">Arma tu pizza</h3>
                                <p class="small">Elige tamaño, masa, queso e ingredientes.</p>
                                <a class="btn btn-light align-self-start" href="{{ route('armador') }}">Arma la tuya</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @foreach ($categorias as $categoria)
                <div class="tab-pane fade" id="pestana-{{ $categoria->id }}">
                    <div class="row g-3">
                        @foreach ($categoria->articulos as $articulo)
                            <div class="col-12 col-md-6 col-lg-3">
                                <div class="card h-100">
                                    <img class="card-img-top" src="{{ $articulo->urlImagen() }}" alt="{{ $articulo->nombre }}">
                                    <div class="card-body d-flex flex-column">
                                        <h3 class="h6">{{ $articulo->nombre }}</h3>
                                        <p class="text-muted small">{{ $articulo->descripcion }}</p>
                                        <div class="d-flex justify-content-between align-items-center mt-auto">
                                            <span class="precio">${{ $articulo->precio }}</span>
                                            <form method="POST" action="{{ route('carrito.rapido') }}">
                                                @csrf
                                                <input type="hidden" name="tipo" value="articulo">
                                                <input type="hidden" name="id" value="{{ $articulo->id }}">
                                                <button type="submit" class="btn btn-primary btn-sm">Agregar</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>