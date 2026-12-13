{{-- Etiqueta de estado: <x-panel.estado valor="enviada" />. Con contenido, cambia el texto y conserva el color --}}
@props(['valor'])

@php
    $estados = [
        // Columnas
        'borrador' => ['Borrador', 'suave'],
        'enviada' => ['En revisión', 'atencion'],
        'devuelta' => ['Con comentarios', 'curso'],
        'aprobada' => ['Aprobada', 'listo'],
        // Revistas y Cable a Tierra
        'publicada' => ['Publicada', 'listo'],
        'sin_publicar' => ['Sin publicar', 'suave'],
        // Solicitudes y denuncias
        'pendiente' => ['Pendiente', 'atencion'],
        'contactada' => ['Contactada', 'curso'],
        'aceptada' => ['Aceptada', 'listo'],
        'descartada' => ['Descartada', 'suave'],
        // Cuentas de columnistas
        'sin_cuenta' => ['Sin cuenta', 'suave'],
        'invitado' => ['Invitación enviada', 'curso'],
        'activo' => ['Con cuenta', 'listo'],
    ];
    [$texto, $tono] = $estados[$valor] ?? [ucfirst(str_replace('_', ' ', $valor)), 'suave'];
    $clase = [
        'atencion' => 'border-rojo bg-rojo text-tinta',
        'curso' => 'border-tinta bg-white text-tinta',
        'listo' => 'border-tinta bg-tinta text-papel',
        'suave' => 'border-filete bg-pliego text-gris',
    ][$tono];
@endphp

<span {{ $attributes->merge(['class' => "inline-block whitespace-nowrap border px-2 py-0.5 font-rotulo text-xs font-bold {$clase}"]) }}>{{ $slot->isEmpty() ? $texto : $slot }}</span>
