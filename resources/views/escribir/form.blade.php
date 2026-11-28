@extends('escribir.layout')

@section('titulo', $articulo->exists ? 'Editar columna' : 'Nueva columna')

@section('contenido')
    <a href="{{ route('escribir.index') }}" class="text-sm text-gray-600 hover:underline">← Mis columnas</a>

    <div class="mt-3 mb-6 flex flex-wrap items-center gap-3">
        <h1 class="font-serif text-3xl font-bold">{{ $articulo->exists ? 'Editar columna' : 'Nueva columna' }}</h1>
        @if ($articulo->exists)
            @include('escribir._estado')
        @endif
    </div>

    @if ($articulo->estado === 'devuelta' && $articulo->nota_editor)
        <div class="mb-6 rounded-lg border-l-4 border-[#eba81d] bg-[#fdf3e1] px-4 py-3 whitespace-pre-line"><strong>Comentarios del editor:</strong>
{{ $articulo->nota_editor }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $articulo->exists ? route('escribir.update', $articulo) : route('escribir.store') }}" data-columna class="space-y-6">
        @csrf
        @if ($articulo->exists)
            @method('PUT')
        @endif

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <label for="revista_id" class="block text-sm font-semibold mb-2">¿Para dónde escribes?</label>
            <select id="revista_id" name="revista_id" class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
                <option value="">Tema libre</option>
                @foreach ($revistas as $revista)
                    <option value="{{ $revista->id }}" @selected((string) old('revista_id', $articulo->revista_id) === (string) $revista->id)>
                        {{ $revista->titulo }}{{ $revista->cierre_columnas ? ' — cierra el ' . $revista->cierre_columnas->locale('es')->isoFormat('D [de] MMMM') : '' }}
                    </option>
                @endforeach
            </select>
            <p class="mt-2 text-xs text-gray-500">
                @if ($revistas->isEmpty())
                    Por ahora no tienes convocatorias abiertas: tu columna será de tema libre y se publicará cuando la aprobemos.
                @else
                    Las de tema libre se publican al aprobarlas. Las de un número salen cuando se publica esa revista.
                @endif
            </p>
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <label for="titulo" class="block text-sm font-semibold mb-2">Título</label>
            <input id="titulo" name="titulo" type="text" maxlength="255" required value="{{ old('titulo', $articulo->titulo) }}"
                class="w-full rounded-lg border-gray-300 font-serif text-2xl font-bold focus:border-[#fc5648] focus:ring-[#fc5648]"
                placeholder="Un título claro y con gancho">
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="block text-sm font-semibold">Tu columna</span>
                <span class="text-xs text-gray-500" data-contador>0 palabras</span>
            </div>
            <input type="hidden" name="contenido" value="{{ old('contenido', $articulo->contenido) }}" data-contenido>
            <div data-editor class="font-serif text-lg"></div>
            <p class="mt-2 text-xs text-gray-500">Usa subtítulos para ordenar las ideas. Las imágenes y fotos las agrega el equipo al publicar.</p>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <button type="submit" name="accion" value="guardar" class="px-5 py-2.5 rounded-lg border border-gray-300 bg-white text-gray-800 font-semibold hover:bg-gray-50">
                Guardar borrador
            </button>
            <button type="submit" name="accion" value="enviar" data-enviar class="px-5 py-2.5 rounded-lg bg-[#fc5648] hover:bg-[#d94439] text-white font-semibold shadow">
                Enviar a revisión
            </button>
        </div>
        <p class="text-right text-xs text-gray-500">Una vez enviada no podrás editarla, salvo que te la devolvamos con comentarios.</p>
    </form>
@endsection
