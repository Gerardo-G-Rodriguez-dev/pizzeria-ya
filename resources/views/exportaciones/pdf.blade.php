@php
    $tiposNumericos = ['dinero', 'entero', 'cantidad', 'decimal'];

    $formatear = function ($valor, string $tipo) {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match ($tipo) {
            'dinero', 'entero' => number_format((float) $valor),
            'cantidad' => \App\Support\Formato::cantidad($valor),
            'decimal' => number_format((float) $valor, 1),
            default => $valor,
        };
    };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $datos['titulo'] }}</title>
    <style>
        @page { margin: 28px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1F2933; }
        h1 { font-size: 15px; margin: 0 0 2px; color: #E64040; }
        h2 { font-size: 11px; margin: 14px 0 4px; }
        .subtitulo { color: #64748B; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #FCE9E9; text-align: left; font-size: 7.5px; padding: 4px; border: 1px solid #D9DEE5; }
        td { padding: 3px 4px; border: 1px solid #D9DEE5; vertical-align: top; }
        .numero { text-align: right; }
        .nota { color: #64748B; margin-top: 4px; }
        .pie { margin-top: 12px; color: #64748B; font-size: 7px; }
    </style>
</head>
<body>
    <h1>Pizzería Ya · {{ $datos['titulo'] }}</h1>
    <div class="subtitulo">{{ $datos['subtitulo'] ?? '' }}</div>

    @foreach ($datos['secciones'] as $seccion)
        @if (count($datos['secciones']) > 1)
            <h2>{{ $seccion['titulo'] }}</h2>
        @endif

        <table>
            <thead>
                <tr>
                    @foreach ($seccion['columnas'] as $etiqueta => $tipo)
                        <th class="{{ in_array($tipo, $tiposNumericos, true) ? 'numero' : '' }}">{{ $etiqueta }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($seccion['filas'] as $fila)
                    <tr>
                        @foreach (array_values($seccion['columnas']) as $indice => $tipo)
                            <td class="{{ in_array($tipo, $tiposNumericos, true) ? 'numero' : '' }}">{{ $formatear($fila[$indice] ?? null, $tipo) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($seccion['columnas']) }}">Sin datos en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if (! empty($seccion['nota']))
            <div class="nota">{{ $seccion['nota'] }}</div>
        @endif
    @endforeach

    <div class="pie"></div>
</body>
</html>