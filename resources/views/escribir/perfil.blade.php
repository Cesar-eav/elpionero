@extends('escribir.layout')

@section('titulo', 'Mi perfil')

@section('contenido')
    <h1 class="font-serif text-3xl font-bold mb-2">Mi perfil</h1>
    <p class="text-gray-600 mb-6">Así apareces junto a tus columnas.</p>

    <form method="POST" action="{{ route('escribir.perfil.update') }}" enctype="multipart/form-data" class="rounded-xl bg-white p-6 shadow-sm space-y-5 max-w-2xl">
        @csrf
        @method('PUT')

        <div class="flex items-center gap-5">
            @if ($columnista->foto)
                <img src="{{ asset('storage/' . $columnista->foto) }}" alt="" class="w-24 h-24 rounded-full object-cover shadow">
            @else
                <div class="w-24 h-24 rounded-full bg-gray-200 flex items-center justify-center text-3xl font-serif text-gray-500">{{ mb_substr($columnista->nombre, 0, 1) }}</div>
            @endif
            <div>
                <label for="foto" class="block text-sm font-semibold mb-1">Foto</label>
                <input id="foto" name="foto" type="file" accept="image/*" class="text-sm">
                <p class="text-xs text-gray-500 mt-1">Cuadrada, de frente, máx. 2 MB.</p>
                @error('foto')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="nombre" class="block text-sm font-semibold mb-1">Nombre</label>
            <input id="nombre" name="nombre" type="text" maxlength="255" required value="{{ old('nombre', $columnista->nombre) }}"
                class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
            @error('nombre')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="bio" class="block text-sm font-semibold mb-1">Bio</label>
            <textarea id="bio" name="bio" rows="5" maxlength="2000" class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]"
                placeholder="Dos o tres líneas: a qué te dedicas y desde dónde miras Valparaíso.">{{ old('bio', $columnista->bio) }}</textarea>
        </div>

        <p class="text-sm text-gray-500">Correo de acceso: {{ auth()->user()->email }}</p>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#fc5648] hover:bg-[#d94439] text-white font-semibold">Guardar</button>
        </div>
    </form>
@endsection
