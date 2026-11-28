@extends('escribir.layout')

@section('titulo', $articulo->titulo)

@section('contenido')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <a href="{{ route('escribir.index') }}" class="text-sm text-gray-600 hover:underline">← Mis columnas</a>
        <div class="flex items-center gap-3">
            @include('escribir._estado')
            @if ($articulo->esEditablePorAutor())
                <a href="{{ route('escribir.edit', $articulo) }}" class="text-sm font-semibold text-[#d94439] hover:underline">Editar</a>
            @endif
        </div>
    </div>

    <p class="mb-3 text-xs uppercase tracking-wider text-gray-500">Vista previa · {{ $articulo->revista->titulo ?? 'Tema libre' }}</p>

    <article class="rounded-xl bg-white p-6 md:p-10 shadow-sm">
        <div class="flex items-start gap-4 mb-6">
            @if ($articulo->columnista?->foto)
                <img src="{{ asset('storage/' . $articulo->columnista->foto) }}" alt="{{ $articulo->columnista->nombre }}" class="w-20 h-20 rounded-full shadow object-cover">
            @endif
            <div>
                <h1 class="font-serif text-3xl font-bold text-black">{{ $articulo->titulo }}</h1>
                <p class="text-sm italic text-gray-600 mt-1">Por: {{ $articulo->columnista?->nombre }}</p>
            </div>
        </div>
        <div class="font-serif text-gray-800 text-base leading-relaxed prose prose-p:mb-4 prose-headings:mb-3 prose-headings:mt-6 max-w-none">
            {!! $articulo->contenido !!}
        </div>
    </article>
@endsection
