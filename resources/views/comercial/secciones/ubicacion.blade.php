<section id="ubicacion" class="py-5">
    <div class="container">
        <h2>Ubicación, horarios y contacto</h2>

        <div id="mapa-sucursales" class="mapa mb-3" data-sucursales="{{ json_encode($datosMapa) }}"></div>

        <div class="row g-3 mb-4">
            @foreach ($sucursales as $sucursal)
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <strong class="small">{{ $sucursal->nombre }}</strong>
                            <div class="text-muted small">{{ $sucursal->direccion }}</div>
                            <div class="text-muted small">{{ $sucursal->telefono }}</div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <x-boton-copiar :datos="['valor' => $sucursal->direccion, 'mensaje' => 'Dirección copiada.', 'texto' => 'Copiar dirección']" />
                                @if ($digitos = \App\Support\Formato::digitosTelefono($sucursal->telefono))
                                    <x-boton-copiar :datos="['valor' => $digitos, 'mensaje' => 'Teléfono copiado.', 'texto' => 'Copiar teléfono']" />
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <table class="table table-borderless bg-white rounded-4 overflow-hidden tabla-resaltable">
                    <tbody>
                        @foreach (config('pizzeria.horarios') as $horario)
                            <tr>
                                <td>{{ $horario['dias'] }}</td>
                                <td class="text-end">{{ $horario['horario'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="small text-muted">Días festivos: horario reducido.</p>
                <a class="btn btn-primary btn-sm" href="tel:{{ config('pizzeria.telefono') }}">Llamar</a>
                <a class="btn btn-outline-primary btn-sm" href="https://wa.me/{{ config('pizzeria.whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a>
            </div>
            <div class="col-md-6 small">
                <p class="mb-2"><strong>Envío:</strong> ${{ $costoEnvio }} · <strong>Pedido mínimo a domicilio:</strong> ${{ $pedidoMinimo }}</p>
                <p class="mb-0"><strong>Pagos:</strong> 💵 Efectivo · 💳 Tarjeta · 🏦 Transferencia</p>
            </div>
        </div>
    </div>
</section>