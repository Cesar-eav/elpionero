<x-panel titulo="Inicio">
    <section class="mb-12">
        <x-encabezado titulo="Esperan respuesta" class="!mb-4" />
        @forelse ($pendientes as $pendiente)
            <a href="{{ $pendiente['enlace'] }}" class="flex min-h-[3.5rem] items-center justify-between gap-4 border-b border-filete py-3 hover:bg-pliego">
                <span class="text-lg font-bold">{{ $pendiente['texto'] }}</span>
                <span class="min-w-[2.75rem] bg-rojo px-3 py-1.5 text-center text-lg font-extrabold">{{ $pendiente['total'] }}</span>
            </a>
        @empty
            <p class="text-gris">Nada pendiente.</p>
        @endforelse
    </section>

    <section class="mb-12">
        <x-encabezado titulo="Contenido" class="!mb-4" />
        <ul class="grid grid-cols-2 gap-x-6 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($totales as $total)
                <li class="relative border-b border-filete py-3 hover:bg-pliego">
                    <span class="block font-lectura text-4xl font-semibold leading-none">{{ $total['total'] }}</span>
                    <a href="{{ $total['enlace'] }}" class="enlace-estirado mt-1.5 block font-semibold">{{ $total['texto'] }}</a>
                </li>
            @endforeach
        </ul>
    </section>

    <section>
        <x-encabezado titulo="PDF de los números" class="!mb-4" />
        <p class="mb-6 text-lg">
            <strong>{{ number_format($pdf['descargas'], 0, ',', '.') }}</strong> descargas y
            <strong>{{ number_format($pdf['vistas'], 0, ',', '.') }}</strong> vistas en línea.
        </p>

        @if ($pdf['recientes']->isNotEmpty())
            <div class="grid gap-x-12 gap-y-10 lg:grid-cols-2">
                @foreach ([['Por número', $pdf['por_pdf'], 'Archivo'], ['Últimos 12 meses', $pdf['por_mes'], 'Mes']] as [$titulo, $filas, $columna])
                    <div class="min-w-0">
                        <h3 class="mb-2 text-base font-bold">{{ $titulo }}</h3>
                        <div class="overflow-x-auto">
                            <table class="tabla">
                                <thead>
                                    <tr><th scope="col">{{ $columna }}</th><th scope="col" class="!text-right">Descargas</th><th scope="col" class="!text-right">Vistas</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($filas as $grupo => $cuenta)
                                        <tr>
                                            <td class="[overflow-wrap:anywhere]">{{ $columna === 'Mes' ? \Illuminate\Support\Str::ucfirst(\App\Support\Texto::fecha(\Illuminate\Support\Carbon::parse("{$grupo}-01"), 'MMMM YYYY')) : $grupo }}</td>
                                            <td class="text-right tabular-nums">{{ $cuenta['descargas'] }}</td>
                                            <td class="text-right tabular-nums">{{ $cuenta['vistas'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <h3 class="mb-2 mt-10 text-base font-bold">Actividad reciente</h3>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead>
                        <tr><th scope="col">Archivo</th><th scope="col">Acción</th><th scope="col">IP</th><th scope="col">Fecha</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pdf['recientes'] as $registro)
                            <tr>
                                <td>{{ $registro->pdf_name }}</td>
                                <td>{{ $registro->action === 'download' ? 'Descarga' : 'Vista' }}</td>
                                <td>{{ $registro->ip_address }}</td>
                                <td class="whitespace-nowrap">{{ \App\Support\Texto::fecha($registro->created_at->timezone('America/Santiago'), 'D MMM YYYY, HH:mm') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-panel>
