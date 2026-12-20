{{-- Pie de cada gráfico: de dónde sale el dato, nota y fecha de consulta --}}
@props(['indicador'])

<div class="menor mt-4 space-y-1">
    @isset($indicador['nota'])
        <p>{{ $indicador['nota'] }}</p>
    @endisset
    <p>
        <span class="font-bold text-tinta">Fuente:</span> {{ $indicador['origen'] }}. Visto en
        @foreach ($indicador['fuentes'] as $fuente)
            <a href="{{ $fuente['url'] }}" target="_blank" rel="noopener" class="underline decoration-filete underline-offset-2 hover:decoration-rojo">{{ $fuente['nombre'] }}</a>{{ $loop->last ? '' : ';' }}
        @endforeach
        (consultado el {{ App\Support\Texto::fecha(\Illuminate\Support\Carbon::parse($indicador['consultado']), 'D [de] MMMM [de] YYYY') }}).
    </p>
</div>
