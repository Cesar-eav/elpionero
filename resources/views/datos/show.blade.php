@php
    use App\Support\Datos;

    $titulo = $indicador['titulo'];
    $enlace = Datos::enlace($indicador);
    $descripcion = $indicador['titulo'] . ' en Valparaíso. Fuente: ' . $indicador['origen'] . '.';
    $anos = collect($indicador['original'])->flatMap(fn ($s) => array_column($s['puntos'], 0))->filter(fn ($x) => is_numeric($x));
    $dataset = [
        '@type' => 'Dataset',
        'name' => $titulo . ' (Valparaíso)',
        'description' => $descripcion . (isset($indicador['nota']) ? ' ' . $indicador['nota'] : ''),
        'url' => $enlace,
        'creator' => ['@type' => 'Organization', 'name' => 'El Pionero de Valparaíso'],
        'isBasedOn' => array_column($indicador['fuentes'], 'url'),
        'spatialCoverage' => ['@type' => 'Place', 'name' => 'Valparaíso, Chile'],
        'dateModified' => $indicador['consultado'],
        'distribution' => [['@type' => 'DataDownload', 'encodingFormat' => 'text/csv', 'contentUrl' => route('datos.csv', $indicador['clave'])]],
    ] + ($anos->isNotEmpty() ? ['temporalCoverage' => $anos->min() . '/' . $anos->max()] : []);
@endphp

<x-sitio :titulo="$titulo . ' · Data Valparaíso'" :descripcion="$descripcion" :datos="$dataset">
    <div class="marco pt-8">
        <a href="{{ $seccion ? Datos::enlaceSeccion($seccion['clave']) : route('datos.index') }}" class="font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">← Data Valparaíso{{ $seccion ? ': ' . $seccion['titulo'] : '' }}</a>
    </div>

    <div class="marco mt-6 grid gap-x-12 gap-y-10 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <p class="rotulo">{{ $seccion['titulo'] ?? 'Data Valparaíso' }}</p>
            <h1 class="titular mt-4 text-4xl sm:text-5xl">{{ $titulo }}</h1>
            <x-datos.grafico :indicador="$indicador" :enlazar="false" nivel="h2" class="mt-8 [&>h2]:sr-only" />
            <div class="mt-8 border-t border-filete pt-4">
                <p class="menor mb-3">Compartir este gráfico</p>
                <x-compartir :titulo="$titulo . ' (Data Valparaíso)'" :enlace="$enlace" />
            </div>
        </div>

        <aside class="space-y-10 lg:col-span-4">
            @if ($otros->isNotEmpty())
                <div class="border-t-2 border-tinta pt-3">
                    <p class="antetitulo">Más en {{ $seccion['titulo'] }}</p>
                    <ul class="mt-3 divide-y divide-filete">
                        @foreach ($otros as $otro)
                            <li><a href="{{ Datos::enlace($otro) }}" class="block py-3 font-lectura text-lg leading-snug hover:text-rojo-texto">{{ $otro['titulo'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($columnas->isNotEmpty())
                <div class="border-t-2 border-tinta pt-3">
                    <p class="antetitulo">Columnas sobre esto</p>
                    <div class="mt-4 space-y-6">
                        @foreach ($columnas as $columna)
                            <x-tarjeta-columna :columna="$columna" />
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>
    </div>

    <div class="mt-14"><x-suscripcion /></div>
</x-sitio>
