<x-sitio titulo="Denuncia recibida" no-indexar>
    <x-portadilla titulo="Recibimos tu denuncia">
        Gracias por enviarla. El equipo la revisará en un plazo máximo de 24 horas y, si cumple con los criterios editoriales, la publicará.
    </x-portadilla>
    <div class="marco mt-8 flex flex-wrap gap-3">
        <a href="{{ route('denuncia.index') }}" class="boton-tinta">Ver denuncias publicadas</a>
        <a href="{{ url('/') }}" class="boton-linea">Ir al inicio</a>
    </div>
</x-sitio>
