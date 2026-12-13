{{-- Fila de un autor. `i` es su número en el formulario (__i__ en la plantilla que copia cable.js); archivos.js revisa la foto --}}
@php
    $error = fn (string $campo) => $errors->first("autores.{$i}.{$campo}");
    $foto = $autor['foto'] ?? null;
@endphp

<div data-fila class="grid gap-4 border border-filete p-4 sm:grid-cols-2 [&>*]:min-w-0">
    @foreach (['nombre' => ['Nombre', null], 'oficio' => ['Oficio o vínculo con la ciudad', 'Arquitecta, vecino de Playa Ancha…']] as $campo => [$etiqueta, $guia])
        <div>
            <label for="autor-{{ $i }}-{{ $campo }}" class="mb-1.5 block text-sm font-bold">{{ $etiqueta }}</label>
            <input type="text" id="autor-{{ $i }}-{{ $campo }}" name="autores[{{ $i }}][{{ $campo }}]" value="{{ $autor[$campo] ?? '' }}" maxlength="255" placeholder="{{ $guia }}" class="campo"
                @if ($error($campo)) aria-invalid="true" aria-describedby="autor-{{ $i }}-{{ $campo }}-error" @endif>
            @if ($error($campo))
                <p id="autor-{{ $i }}-{{ $campo }}-error" class="mt-2 text-sm font-semibold text-rojo-texto">{{ $error($campo) }}</p>
            @endif
        </div>
    @endforeach

    <div data-archivo class="sm:col-span-2">
        <label for="autor-{{ $i }}-foto" class="mb-1.5 block text-sm font-bold">Foto <span class="font-normal text-gris">(opcional, hasta 2 MB)</span></label>
        <div class="flex flex-wrap items-center gap-4">
            <div data-vista class="[&:not(:has(*))]:hidden [&_img]:h-20 [&_img]:w-16 [&_img]:object-cover">
                @if ($foto)
                    <img src="{{ \App\Support\Imagen::url($foto, 160) }}" alt="Foto actual" class="border border-filete bg-pliego">
                @endif
            </div>
            <input type="hidden" name="autores[{{ $i }}][foto]" value="{{ $foto }}">
            <input type="file" id="autor-{{ $i }}-foto" name="autores[{{ $i }}][foto_file]" accept="image/jpeg,image/png,image/gif" data-maximo="2" aria-describedby="autor-{{ $i }}-foto-aviso"
                class="block min-w-0 flex-1 border-2 border-tinta bg-white text-sm file:mr-4 file:min-h-[2.75rem] file:cursor-pointer file:border-0 file:bg-tinta file:px-5 file:text-sm file:font-bold file:text-papel">
        </div>
        <p id="autor-{{ $i }}-foto-aviso" data-aviso role="alert" hidden class="mt-2 text-sm font-semibold text-rojo-texto"></p>
        @if ($error('foto_file'))
            <p class="mt-2 text-sm font-semibold text-rojo-texto">{{ $error('foto_file') }}</p>
        @endif
        @if ($foto)
            <label class="mt-1 inline-flex min-h-[2.75rem] cursor-pointer items-center gap-3 text-sm">
                <input type="checkbox" name="autores[{{ $i }}][quitar_foto]" value="1" class="h-5 w-5 border-2 border-tinta text-tinta focus:ring-sol" @checked($autor['quitar_foto'] ?? false)>
                Quitar esta foto
            </label>
        @endif
    </div>

    <div class="sm:col-span-2">
        <button type="button" data-quitar class="min-h-[2.75rem] text-sm font-bold text-rojo-texto underline underline-offset-4 hover:text-tinta">Quitar autor</button>
    </div>
</div>
