{{-- Vista previa de lo guardado: sirve sobre todo para los borradores, que en el sitio no se ven --}}
<x-panel :titulo="$cable->titulo" :volver="['Volver a Cable a Tierra', route('panel.cable-a-tierra.index')]">
    <x-slot:acciones>
        <a href="{{ route('panel.cable-a-tierra.edit', $cable) }}" class="boton-linea">Editar</a>
        @if ($cable->publicado)
            <a href="{{ $cable->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a>
        @endif
    </x-slot:acciones>

    <div class="max-w-columna">
        <p class="font-lectura text-xl leading-snug text-gris">{{ $cable->resumen }}</p>

        <ul class="mt-5 space-y-3">
            @foreach ($cable->firmas() as $firma)
                <li class="flex items-center gap-4">
                    <x-retrato :firma="$firma" class="h-16 w-14 text-xl" />
                    <div class="min-w-0">
                        <p class="font-bold">{{ $firma['nombre'] }}</p>
                        <p class="menor !text-sm">{{ $firma['oficio'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>

        <p class="menor mt-5 flex flex-wrap items-center gap-2 border-y border-filete py-3 !text-sm">
            <x-panel.estado :valor="$cable->publicado ? 'publicada' : 'sin_publicar'" />
            {{ \App\Support\Texto::fecha($cable->fecha_publicacion) }}{{ $cable->tema ? " · {$cable->tema->nombre}" : '' }} · {{ $cable->minutosLectura() }} min de lectura{{ $cable->video_youtube ? ' · Con video' : '' }}
        </p>

        @if ($cable->foto())
            <img src="{{ \App\Support\Imagen::url($cable->foto(), 960) }}" alt="Portada" class="mt-6 max-h-[28rem] w-full bg-pliego object-contain">
        @endif

        <div class="lectura py-6">{!! \App\Support\Texto::parrafos($cable->contenido) !!}</div>
    </div>
</x-panel>
