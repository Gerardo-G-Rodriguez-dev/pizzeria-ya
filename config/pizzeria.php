<?php

return [
    'whatsapp' => '524441234567',
    'telefono' => '+524441234567',

    'precio_base' => 119,
    'costo_envio' => 30,
    'pedido_minimo' => 100,

    'opciones_base' => [
        'tamano' => 'Mediana',
        'masa' => 'Tradicional',
        'queso' => 'Mozzarella',
    ],

    'niveles' => [
        0 => ['etiqueta' => 'Poco', 'multiplicador' => 0.5],
        1 => ['etiqueta' => 'Normal', 'multiplicador' => 1],
        2 => ['etiqueta' => 'Extra', 'multiplicador' => 2],
    ],

    'cuenta_transferencia' => [
        'banco' => 'Banco de ejemplo',
        'titular' => 'Pizzería Ya',
        'clabe' => '012345678901234567',
    ],

    'promociones' => [
        [
            'titulo' => '2x1 los martes',
            'descripcion' => 'En pizzas medianas de la carta.',
            'vigencia' => 'Todos los martes',
            'color' => 'warning',
        ],
        [
            'titulo' => 'Combo familiar',
            'descripcion' => '2 pizzas grandes y una bebida de 2 L.',
            'vigencia' => 'Hasta fin de mes',
            'color' => 'danger',
        ],
        [
            'titulo' => 'Paquete para fiestas',
            'descripcion' => '6 pizzas, bebidas y postre.',
            'vigencia' => 'Con 48 h de anticipación',
            'color' => 'info',
        ],
    ],

    'resenas' => [
        [
            'nombre' => 'Mariana López',
            'calificacion' => 5,
            'comentario' => 'La Mexicana llegó caliente en 25 minutos. Ya es mi pizzería de los viernes.',
        ],
        [
            'nombre' => 'Carlos Ramírez',
            'calificacion' => 5,
            'comentario' => 'Armé la mía con orilla de queso y tocino. Pedir desde el celular es muy fácil.',
        ],
        [
            'nombre' => 'Fernanda Soto',
            'calificacion' => 4,
            'comentario' => 'El combo familiar rinde mucho y el servicio es muy amable.',
        ],
    ],

    'horarios' => [
        ['dias' => 'Lunes a jueves', 'horario' => '1:00 – 10:00 pm'],
        ['dias' => 'Viernes y sábado', 'horario' => '1:00 pm – 12:00 am'],
        ['dias' => 'Domingo', 'horario' => '1:00 – 9:00 pm'],
    ],
];
