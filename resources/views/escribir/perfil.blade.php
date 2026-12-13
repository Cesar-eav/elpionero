<x-panel titulo="Mi perfil" intro="Así apareces junto a tus columnas.">
    <form method="POST" action="{{ route('escribir.perfil.update') }}" enctype="multipart/form-data" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        <x-panel.archivo nombre="foto" etiqueta="Foto" :actual="$columnista->foto" acepta="image/jpeg,image/png,image/gif,image/webp" :maximo="2"
            :ayuda="'Cuadrada, de frente, de hasta 2 MB.' . ($columnista->foto ? ' Si no eliges otra, queda la actual.' : '')" />
        <x-campo nombre="nombre" etiqueta="Nombre" :value="old('nombre', $columnista->nombre)" maxlength="255" required />
        <x-panel.area nombre="bio" etiqueta="Bio" :valor="$columnista->bio" maxlength="2000" :filas="5"
            placeholder="Dos o tres líneas: a qué te dedicas y desde dónde miras Valparaíso." />

        <button type="submit" class="boton-tinta">Guardar</button>
    </form>

    <div class="mt-10 max-w-2xl border-t border-filete pt-4">
        <p class="[overflow-wrap:anywhere]">Correo de acceso: <strong>{{ auth()->user()->email }}</strong></p>
        <a href="{{ route('profile.edit') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Cambiar correo o contraseña</a>
    </div>
</x-panel>
