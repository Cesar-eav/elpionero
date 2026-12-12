@php
    use App\Support\{Imagen, Texto};
    $fotos = $denuncia->fotos();
    $enlace = route('denuncia.show', $denuncia);
@endphp

<x-sitio :titulo="$denuncia->titulo" :descripcion="Texto::extracto(e($denuncia->descripcion), 155)" :imagen="Imagen::url($fotos[0] ?? null, Imagen::SOCIAL)" tipo="article" :canonica="$enlace">
    <article class="marco pt-10 md:pt-14">
        <div class="grid gap-x-12 gap-y-9 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="rotulo">Denuncia ciudadana</p>
                <h1 class="titular mt-5 text-[2.125rem] sm:text-5xl">{{ $denuncia->titulo }}</h1>
                <p class="mt-5 font-rotulo text-lg font-bold">{{ $denuncia->ubicacion }}</p>
                <p class="menor mt-1 !text-sm">
                    {{ Texto::fecha($denuncia->created_at) }} · Enviada por {{ $denuncia->nombre ?: 'alguien que prefirió no dar su nombre' }}
                </p>
                <p class="mt-7 whitespace-pre-line text-xl leading-relaxed">{{ $denuncia->descripcion }}</p>
                <p class="menor mt-7 border-t border-filete pt-4 !text-sm">El equipo de El Pionero revisó esta denuncia antes de publicarla.</p>
                <x-compartir :titulo="$denuncia->titulo" :enlace="$enlace" class="mt-5" />
            </div>

            <div class="space-y-4 lg:col-span-7">
                @foreach ($fotos as $foto)
                    <a href="{{ asset('storage/' . $foto) }}" target="_blank" rel="noopener" class="block bg-pliego">
                        <img src="{{ Imagen::url($foto, 960) }}" srcset="{{ Imagen::srcset($foto) }}" sizes="(min-width: 1024px) 44rem, 100vw"
                            alt="Foto {{ $loop->iteration }} de la denuncia: {{ $denuncia->titulo }}" @if (!$loop->first) loading="lazy" @endif class="mx-auto max-h-[44rem] w-full object-contain">
                    </a>
                @endforeach
            </div>
        </div>
    </article>

    <aside class="marco mt-14">
        <div class="flex flex-col items-start gap-5 bg-pliego p-6 sm:p-10 md:flex-row md:items-center md:justify-between">
            <p class="titular text-2xl">¿Viste otro problema en la ciudad?</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('denuncia.formulario') }}" class="boton-rojo">Denunciar</a>
                <a href="{{ route('denuncia.index') }}" class="boton-linea">Ver todas las denuncias</a>
            </div>
        </div>
    </aside>
</x-sitio>
