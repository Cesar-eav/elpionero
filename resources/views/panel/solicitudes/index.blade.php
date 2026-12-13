@php
    $enlace = 'inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto';
    $textos = ['pendiente' => 'Pendiente', 'contactada' => 'Contactada', 'aceptada' => 'Con cuenta', 'descartada' => 'Descartada'];
    $filtros = ['pendiente' => 'Pendientes', 'contactada' => 'Contactadas', 'aceptada' => 'Con cuenta', 'descartada' => 'Descartadas'];
@endphp

<x-panel titulo="Quieren escribir" intro="Personas que llenaron «Quiero escribir». Contáctalas y, si corresponde, crea su cuenta: les llega un correo con el enlace para definir su contraseña.">
    <x-panel.filtros :buscar="false">
        <x-panel.selector nombre="estado" etiqueta="Estado" :opciones="$filtros" :valor="$estado" vacio="Todas" />
    </x-panel.filtros>

    @if ($solicitudes->isEmpty())
        <p class="text-gris">{{ $estado ? 'No hay solicitudes con este filtro.' : 'Todavía no hay solicitudes.' }}</p>
    @else
        <ul class="max-w-3xl border-t-2 border-tinta">
            @foreach ($solicitudes as $s)
                @php
                    $numero = preg_replace('/\D/', '', (string) $s->whatsapp);
                    $numero = strlen($numero) === 9 && str_starts_with($numero, '9') ? "56{$numero}" : $numero; // celular chileno sin código
                    $saludo = 'Hola ' . explode(' ', trim($s->nombre))[0] . ', te escribimos de El Pionero de Valparaíso por tu interés en escribir con nosotros.';
                    $conCuenta = $s->estado === 'aceptada' && $s->columnista;
                    // Todas las filas comparten los nombres de campo: lo escrito solo vuelve a la suya
                    $suya = (string) old('fila') === (string) $s->id;
                @endphp
                <li id="solicitud-{{ $s->id }}" class="space-y-3 border-b border-filete py-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-lg font-bold [overflow-wrap:anywhere]">{{ $s->nombre }}</h2>
                        <x-panel.estado :valor="$s->estado">{{ $textos[$s->estado] ?? $s->estado }}</x-panel.estado>
                        <span class="menor">{{ \App\Support\Texto::fecha($s->created_at?->timezone('America/Santiago'), 'D [de] MMMM [de] YYYY') }}</span>
                    </div>

                    @if ($s->tema_propuesto)
                        <p class="[overflow-wrap:anywhere]"><strong>Quiere escribir sobre:</strong> {{ $s->tema_propuesto }}</p>
                    @endif
                    @if ($s->sobre_mi)
                        <p class="whitespace-pre-line [overflow-wrap:anywhere]">{{ $s->sobre_mi }}</p>
                    @endif

                    <div class="flex flex-wrap items-center gap-x-5">
                        @if ($s->whatsapp)
                            <a href="https://wa.me/{{ $numero }}?text={{ rawurlencode($saludo) }}" target="_blank" rel="noopener" class="{{ $enlace }}">WhatsApp: {{ $s->whatsapp }}</a>
                        @endif
                        @if ($s->correo)
                            <a href="mailto:{{ $s->correo }}" class="{{ $enlace }} [overflow-wrap:anywhere]">{{ $s->correo }}</a>
                        @endif
                        @if ($s->columnista)
                            <a href="{{ route('panel.columnistas.show', $s->columnista) }}" class="{{ $enlace }}">Ver su ficha</a>
                        @endif
                    </div>

                    @unless ($conCuenta)
                        <form method="POST" action="{{ route('panel.solicitudes.update', $s) }}" class="flex flex-wrap items-center gap-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="fila" value="{{ $s->id }}">
                            <label for="correo-{{ $s->id }}" class="sr-only">Correo de {{ $s->nombre }}</label>
                            <input type="email" id="correo-{{ $s->id }}" name="correo" maxlength="150" placeholder="Sin correo"
                                value="{{ $suya ? old('correo', $s->correo) : $s->correo }}" class="campo !w-auto min-w-0 flex-1"
                                @if ($suya && $errors->has('correo')) aria-invalid="true" @endif>
                            <button type="submit" class="boton-linea">Guardar correo</button>
                        </form>
                    @endunless

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            @if ($conCuenta || ! in_array($s->estado, ['aceptada', 'descartada'], true))
                                <form method="POST" action="{{ route('panel.solicitudes.invitar', $s) }}"
                                    data-confirmar="{{ $conCuenta
                                        ? '¿Reenviar el acceso a ' . $s->nombre . '?'
                                        : 'Se creará la cuenta de ' . $s->nombre . ' y le llegará el acceso a ' . $s->correo . '. ¿Continuar?' }}">
                                    @csrf
                                    <input type="hidden" name="fila" value="{{ $s->id }}">
                                    @if ($conCuenta)
                                        <button type="submit" class="boton-linea">Reenviar acceso</button>
                                    @else
                                        <button type="submit" class="boton-rojo disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $s->correo)>Crear cuenta e invitar</button>
                                    @endif
                                </form>
                                @unless ($s->correo)
                                    <span class="menor">Agrega un correo para poder invitar.</span>
                                @endunless
                            @endif
                        </div>

                        <form method="POST" action="{{ route('panel.solicitudes.update', $s) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label for="estado-{{ $s->id }}" class="sr-only">Estado de {{ $s->nombre }}</label>
                            <select id="estado-{{ $s->id }}" name="estado" class="campo !w-auto !pr-10">
                                @foreach ($textos as $valor => $texto)
                                    <option value="{{ $valor }}" @selected($s->estado === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="{{ $enlace }}">Cambiar</button>
                        </form>
                    </div>

                    <div class="text-right">
                        <x-panel.borrar :accion="route('panel.solicitudes.destroy', $s)" :pregunta="'¿Borrar la solicitud de ' . $s->nombre . '? No se puede deshacer.'">Borrar solicitud</x-panel.borrar>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $solicitudes->links('components.paginacion') }}
    @endif
</x-panel>
