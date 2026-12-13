@php
    // Después de un error mandan las casillas enviadas, aunque no quede ninguna
    $marcados = array_map('intval', (array) (old('convocados_enviado') ? old('convocados', []) : $convocados));
    $casilla = 'h-5 w-5 shrink-0 border-2 border-tinta text-tinta focus:ring-sol';
    $enlazado = 'font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto';
@endphp

<x-panel :titulo="$revista->exists ? 'Editar revista' : 'Nueva revista'" :volver="['Volver a las revistas', route('panel.revistas.index')]">
    @if ($revista->exists && $revista->publicada)
        <x-slot:acciones><a href="{{ $revista->enlace() }}" target="_blank" rel="noopener" class="boton-linea">Ver en el sitio</a></x-slot:acciones>
    @endif

    <form method="POST" action="{{ $revista->exists ? route('panel.revistas.update', $revista) : route('panel.revistas.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @if ($revista->exists)
            @method('PUT')
        @endif

        <x-campo nombre="titulo" etiqueta="Título" :value="old('titulo', $revista->titulo)" maxlength="255" required
            :ayuda="$revista->exists ? 'Si cambias el título, cambia también la dirección de la revista.' : null" />
        <x-campo nombre="fecha_publicacion" tipo="date" etiqueta="Fecha de publicación" :value="old('fecha_publicacion', $revista->fecha_publicacion?->format('Y-m-d'))" required />

        <div class="grid gap-6 sm:grid-cols-2">
            <x-campo nombre="numero" tipo="number" etiqueta="Número" :value="old('numero', $revista->numero)" min="1" max="9999" :ayuda="($ultima ? 'El último es el ' . $ultima->etiqueta() . ($ultima->publicada ? '' : ' (sin publicar)') . '. ' : '') . 'Vacío si es un especial.'" />
            <x-campo nombre="edicion" etiqueta="Edición" :value="old('edicion', $revista->edicion)" maxlength="40" placeholder="Abril 2026" ayuda="El mes que dice la portada." />
        </div>

        <x-panel.selector nombre="tema_id" etiqueta="Tema" :opciones="$temas" :valor="$revista->tema_id" vacio="Sin tema" ayuda="Lo heredan todas las columnas del número." />

        <div>
            <input type="hidden" name="publicada" value="0">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="publicada" value="1" class="{{ $casilla }} mt-0.5" @checked(old('publicada', $revista->publicada))>
                <span>
                    <span class="block font-bold">Publicada (visible en el sitio)</span>
                    <span class="menor block !text-sm">Desmárcala mientras el número está en preparación: la revista y sus columnas aprobadas no se ven hasta que la marques.</span>
                </span>
            </label>
        </div>

        <x-panel.area nombre="descripcion" etiqueta="Descripción o tema del número" :valor="$revista->descripcion" :filas="3" />

        <fieldset class="border-t border-filete pt-4">
            <legend class="rotulo">Convocatoria a columnistas</legend>
            <p class="menor mb-4 mt-2 !text-sm">Los marcados pueden escribir para este número desde su escritorio mientras la revista no esté publicada y antes del cierre. Al agregarlos les llega un correo con el tema.</p>

            <div class="max-w-xs">
                <x-campo nombre="cierre_columnas" tipo="date" etiqueta="Recibir columnas hasta" :value="old('cierre_columnas', $revista->cierre_columnas?->format('Y-m-d'))" />
            </div>

            <input type="hidden" name="convocados_enviado" value="1">
            @if ($columnistas)
                <div class="mt-4 grid max-h-64 gap-x-4 overflow-y-auto border border-filete p-3 sm:grid-cols-2">
                    @foreach ($columnistas as $id => $nombre)
                        <label class="flex min-h-[2.75rem] cursor-pointer items-center gap-3">
                            <input type="checkbox" name="convocados[]" value="{{ $id }}" class="{{ $casilla }}" @checked(in_array($id, $marcados, true))>
                            <span>{{ $nombre }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <p class="menor mt-4 !text-sm">Aún no hay columnistas con cuenta. Invítalos desde <a href="{{ \App\Support\Panel::enlace('columnistas') }}" class="{{ $enlazado }}">Columnistas</a> o <a href="{{ \App\Support\Panel::enlace('solicitudes') }}" class="{{ $enlazado }}">Quieren escribir</a>.</p>
            @endif
        </fieldset>

        <fieldset class="space-y-4 border-t border-filete pt-4">
            <legend class="rotulo">PDF de la revista</legend>
            <x-panel.selector nombre="pdf" etiqueta="Elegir uno que ya está en el servidor" :opciones="$pdfs" :valor="$revista->pdf" vacio="Sin PDF" />
            @if ($revista->pdf)
                <p><a href="{{ asset('storage/Ediciones/' . rawurlencode($revista->pdf)) }}" target="_blank" rel="noopener" class="{{ $enlazado }} break-all">Abrir el PDF actual</a></p>
            @endif
            <x-panel.archivo nombre="pdf_archivo" etiqueta="O subir uno nuevo" acepta="application/pdf" :maximo="$pdfMaximo"
                ayuda="PDF de hasta {{ $pdfMaximo }} MB; reemplaza al elegido arriba. Si pesa más, súbelo por cPanel a la carpeta Ediciones y elígelo en la lista." />
        </fieldset>

        <x-panel.archivo nombre="portada" etiqueta="Portada" :actual="$revista->portada" acepta="image/jpeg,image/png,image/webp,image/gif" :maximo="4"
            ayuda="JPG, PNG, WEBP o GIF de hasta 4 MB, idealmente vertical (3:4).{{ $revista->portada ? ' Si no eliges otra, queda la actual.' : '' }}" />

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="boton-tinta">Guardar</button>
            <a href="{{ route('panel.revistas.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline underline-offset-4">Cancelar</a>
        </div>
    </form>

    @if ($revista->exists)
        <div class="mt-10 max-w-3xl border-t border-filete pt-4">
            @if ($cuantas)
                <p class="menor !text-sm">Esta revista no se puede borrar porque tiene {{ $cuantas === 1 ? 'una columna' : "{$cuantas} columnas" }}, contando los borradores. <a href="{{ route('panel.columnas.index', ['revista_id' => $revista->id]) }}" class="{{ $enlazado }}">Ver sus columnas</a></p>
            @else
                <x-panel.borrar :accion="route('panel.revistas.destroy', $revista)"
                    :pregunta="'¿Borrar «' . $revista->titulo . '»? También se borra su editorial, si tiene. No se puede deshacer.'">Borrar esta revista</x-panel.borrar>
            @endif
        </div>
    @endif
</x-panel>
