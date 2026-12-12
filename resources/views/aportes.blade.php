@php
    $montos = [
        ['$2.000', 'https://www.flow.cl/btn.php?token=w35fce8fc4e90c00f82519856f6101d038d07efa'],
        ['$5.000', 'https://www.flow.cl/btn.php?token=d678ef5a7acf6c925130f845b2dcd6bc6b9fad35'],
        ['$10.000', 'https://www.flow.cl/btn.php?token=pab362f53b2b92cd16d6da1fcc989f6e4f2827bc'],
    ];
@endphp

<x-sitio titulo="Apóyanos" descripcion="Tu aporte mantiene a El Pionero de Valparaíso independiente y gratuito.">
    <x-portadilla titulo="Apoya a El Pionero">
        Somos un medio independiente que depende del apoyo de quienes lo leen. Tu aporte permite seguir reuniendo miradas e ideas para Valparaíso.
    </x-portadilla>

    <section class="marco mt-10" aria-labelledby="montos">
        <div class="border-t-2 border-tinta pt-8">
            <h2 id="montos" class="titular text-3xl">Elige cuánto aportar</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-3">
                @foreach ($montos as [$monto, $enlace])
                    <li>
                        <a href="{{ $enlace }}" target="_blank" rel="noopener noreferrer" class="group flex h-full flex-col items-start justify-between gap-8 bg-verde p-6 text-white transition-colors hover:bg-tinta">
                            <span class="font-lectura text-5xl font-semibold leading-none lg:text-6xl">{{ $monto }}</span>
                            <span class="font-rotulo text-sm font-bold underline decoration-2 underline-offset-4">Aportar {{ $monto }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 flex flex-col items-start gap-5 bg-pliego p-6 md:flex-row md:items-center md:justify-between">
                <p class="text-xl leading-snug">¿Prefieres otro monto? Tú lo decides, también sirve.</p>
                <a href="https://www.flow.cl/btn.php?token=ff8eb580410e3b84c59fc5cbf3e4b0e6cfad11ce" target="_blank" rel="noopener noreferrer" class="boton-tinta shrink-0">Elegir otro monto</a>
            </div>
            <p class="menor mt-4 !text-sm">El pago se hace en Flow, en una ventana aparte. No guardamos los datos de tu tarjeta.</p>
        </div>
    </section>

    <section class="marco mt-16">
        <x-encabezado titulo="En qué ayuda" />
        <ul class="grid gap-x-10 gap-y-4 text-xl leading-snug md:grid-cols-2">
            @foreach ([
                'Mantener nuestra línea editorial independiente.',
                'Publicar columnas y números de la revista sobre Valparaíso y su gente.',
                'Que el sitio y los PDF sigan siendo gratuitos para todo el mundo.',
                'Sostener un espacio de reflexión y debate ciudadano.',
            ] as $motivo)
                <li class="border-l-4 border-rojo pl-4">{{ $motivo }}</li>
            @endforeach
        </ul>
        <p class="mt-10 text-lg text-gris">¿No puedes aportar dinero? También ayuda compartir una columna o escribir la tuya.</p>
        <div class="mt-4"><x-quiero-escribir clase="boton-linea" /></div>
    </section>
</x-sitio>
