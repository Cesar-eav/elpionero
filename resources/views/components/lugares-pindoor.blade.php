@props(['lugares' => []])

{{-- Lugares de Pindoor mencionados en el artículo (App\Support\Pindoor::enlazar). Sin lugares, no se muestra. --}}
@if (!empty($lugares))
    <aside class="mt-10 border-t-2 border-tinta pt-4" aria-label="Lugares mencionados en Pindoor">
        <p class="font-rotulo text-sm font-bold">
            Lugares mencionados. Conócelos en
            <a href="{{ \App\Support\Pindoor::url() }}" target="_blank" rel="noopener" class="underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Pindoor, guía turística de Valparaíso</a>
        </p>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($lugares as $lugar)
                <li>
                    <a href="{{ $lugar['url'] }}" target="_blank" rel="noopener"
                        class="inline-flex min-h-[2.5rem] items-center border border-tinta px-3 py-1.5 font-rotulo text-sm font-medium transition-colors hover:bg-tinta hover:text-papel">{{ $lugar['nombre'] }}</a>
                </li>
            @endforeach
        </ul>
    </aside>
@endif
