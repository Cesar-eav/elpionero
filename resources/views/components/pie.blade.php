@php
    $ediciones = \App\Models\Revista::publicadas()->orderByDesc('fecha_publicacion')->limit(5)->get();
    $redes = [
        'instagram' => ['Instagram', 'https://www.instagram.com/elpionerodevalparaiso/'],
        'facebook' => ['Facebook', 'https://www.facebook.com/elpionerodv/'],
        'x' => ['X', 'https://x.com/elpionerovalpo'],
    ];
    $columnas = [
        'Leer' => [['Columnas', url('columnas')], ['Temas', url('temas')], ['Entrevistas', url('entrevistas')], ['Editoriales', url('editoriales')], ['Cable a Tierra', url('cable-a-tierra')], ['Quiénes escriben', url('firmas')]],
        'La ciudad' => [['Data Valparaíso', url('data-valparaiso')], ['Denuncias', url('denuncias')], ['Denunciar un problema', url('denuncia')], ['Notas', url('noticias')]],
    ];
@endphp

<footer class="mt-20 border-t-[6px] border-rojo bg-tinta text-papel">
    <div class="marco py-12 lg:py-16">
        <div class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-4">
                <a href="{{ url('/') }}" class="flex items-center gap-4">
                    <img src="{{ asset('img/barco.webp') }}" alt="" width="320" height="316" loading="lazy" class="h-20 w-20">
                    <span class="font-gotica text-3xl leading-none">El Pionero<br>de Valparaíso</span>
                </a>
                <p class="mt-5 max-w-sm text-lg leading-snug">La revista del Puerto. Columnas e ideas para que Valparaíso se vuelva a levantar.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-quiero-escribir clase="boton bg-papel text-tinta hover:bg-rojo" />
                    <a href="{{ route('aportes') }}" class="boton bg-verde text-white hover:bg-papel hover:text-tinta"><x-icono nombre="corazon" class="h-4 w-4" /> Apóyanos</a>
                </div>
            </div>

            @foreach ($columnas as $titulo => $enlaces)
                <nav aria-label="{{ $titulo }}" class="lg:col-span-2">
                    <h2 class="font-rotulo text-sm font-extrabold uppercase tracking-wider text-sol">{{ $titulo }}</h2>
                    <ul class="mt-3 font-rotulo text-[0.9375rem]">
                        @foreach ($enlaces as [$texto, $enlace])
                            <li><a href="{{ $enlace }}" class="inline-block py-1.5 hover:text-rojo hover:underline">{{ $texto }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach

            <nav aria-label="La revista" class="sm:col-span-2 lg:col-span-4">
                <h2 class="font-rotulo text-sm font-extrabold uppercase tracking-wider text-sol">La revista</h2>
                <ul class="mt-3 divide-y divide-white/20">
                    @foreach ($ediciones as $edicion)
                        <li>
                            <a href="{{ $edicion->enlace() }}" class="block py-2.5 hover:text-rojo">
                                <span class="block font-rotulo text-xs font-semibold text-papel/80">{{ $edicion->etiqueta() }}</span>
                                <span class="block leading-snug">{{ $edicion->titulo }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ url('revistas-lista') }}" class="mt-3 inline-block py-1.5 font-rotulo text-[0.9375rem] font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo">Todas las ediciones</a>
            </nav>
        </div>

        <div class="mt-12 flex flex-col gap-5 border-t border-white/25 pt-6 font-rotulo text-sm sm:flex-row sm:items-center sm:justify-between">
            <p>
                &copy; {{ date('Y') }} El Pionero de Valparaíso ·
                <a href="mailto:coordinacionelpionero@gmail.com" class="inline-block py-1 underline underline-offset-4 hover:text-rojo">coordinacionelpionero@gmail.com</a>
                <span class="block">Proyecto hermano: <a href="{{ \App\Support\Pindoor::url() }}" target="_blank" rel="noopener" class="inline-block py-1 underline underline-offset-4 hover:text-rojo">Pindoor, guía turística de Valparaíso</a></span>
                <span class="block">¿Ya escribes en la revista? <a href="{{ route('login') }}" class="inline-block py-1 underline underline-offset-4 hover:text-rojo">Entrar</a></span>
            </p>
            <ul class="-ml-3 flex sm:ml-0">
                @foreach ($redes as $icono => [$texto, $enlace])
                    <li><a href="{{ $enlace }}" target="_blank" rel="noopener" class="flex h-11 w-11 items-center justify-center hover:text-rojo"><x-icono :nombre="$icono" /><span class="sr-only">{{ $texto }}</span></a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
