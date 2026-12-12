@php
    use App\Support\{Imagen, Texto};

    $firma = ['nombre' => $columnista->nombre, 'foto' => $columnista->foto, 'oficio' => $columnista->bio];
    $cantidad = $columnas->count() . ' ' . ($columnas->count() === 1 ? 'columna' : 'columnas');
    $descripcion = $columnista->bio ? Texto::extracto($columnista->bio, 155) : "Las columnas de {$columnista->nombre} en El Pionero de Valparaíso, la revista del Puerto.";
    $datos = [
        '@type' => 'ProfilePage',
        'mainEntity' => array_filter([
            '@type' => 'Person',
            'name' => $columnista->nombre,
            'description' => $columnista->bio,
            'image' => Imagen::url($columnista->foto, 480),
            'url' => $columnista->enlace(),
        ]),
    ];
@endphp

<x-sitio :titulo="$columnista->nombre" :descripcion="$descripcion" :imagen="Imagen::url($columnista->foto, Imagen::SOCIAL)" tipo="profile"
    :canonica="$columnista->enlace()" :datos="$datos" :no-indexar="$columnas->isEmpty()">
    <header class="marco pt-10 md:pt-14">
        <div class="flex flex-col gap-x-10 gap-y-6 sm:flex-row sm:items-end">
            <x-retrato :firma="$firma" :ancho="480" class="aspect-[4/5] w-44 text-7xl sm:w-56" />
            <div class="min-w-0 max-w-2xl">
                <p class="rotulo">Escribe en El Pionero</p>
                <h1 class="titular mt-4 text-[2.5rem] sm:text-6xl">{{ $columnista->nombre }}</h1>
                @if ($columnista->bio)
                    <p class="mt-4 whitespace-pre-line text-xl leading-snug text-gris">{{ $columnista->bio }}</p>
                @endif
            </div>
        </div>
    </header>

    <section class="marco mt-14">
        <x-encabezado :titulo="$cantidad" :enlace="url('firmas')" texto="Quiénes escriben" />
        @if ($columnas->isNotEmpty())
            <div class="grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($columnas as $columna)
                    <x-entrada :titulo="$columna->titulo" :enlace="$columna->enlace()" nivel="h3" :foto="$columna->foto()" :antetitulo="$columna->temaEfectivo()?->nombre"
                        :extracto="$columna->extracto(170)" :menor="Texto::fecha($columna->fecha(), 'D MMM YYYY') . ' · ' . $columna->minutosLectura() . ' min'" />
                @endforeach
            </div>
        @else
            <p class="text-xl text-gris">Todavía no hay columnas publicadas.</p>
        @endif
    </section>

    <div class="mt-16"><x-suscripcion /></div>
</x-sitio>
