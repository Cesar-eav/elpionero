{{--
    Búsqueda y filtros de un listado, por GET. En el contenido van los <x-panel.selector>, con
    :valor="request('estado')". `buscar` es la etiqueta del buscador (false: sin buscador; con null, Blade usaría el valor por defecto); llega en `q`.
--}}
@props(['buscar' => 'Buscar'])

@php $filtrando = collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty(); @endphp

<form method="GET" action="{{ url()->current() }}" role="search" {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end gap-4 border-y border-filete py-4 [&>div]:min-w-[11rem] [&>div]:flex-1']) }}>
    @if ($buscar)
        <x-campo nombre="q" tipo="search" :etiqueta="$buscar" :value="request('q')" />
    @endif
    {{ $slot }}
    <button type="submit" class="boton-tinta">Filtrar</button>
    @if ($filtrando)
        <a href="{{ url()->current() }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Quitar filtros</a>
    @endif
</form>
