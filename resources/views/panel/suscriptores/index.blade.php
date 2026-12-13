<x-panel titulo="Suscriptores" :intro="$suscriptores->total() ? ($suscriptores->total() === 1 ? '1 correo anotado en el boletín.' : number_format($suscriptores->total(), 0, ',', '.') . ' correos anotados en el boletín.') : null">
    @if ($suscriptores->isEmpty())
        <p class="text-gris">Todavía no hay suscriptores.</p>
    @else
        <div class="max-w-3xl overflow-x-auto">
            <table class="tabla">
                <thead>
                    <tr><th scope="col">Correo</th><th scope="col">Se anotó</th></tr>
                </thead>
                <tbody>
                    @foreach ($suscriptores as $suscriptor)
                        <tr>
                            <td class="[overflow-wrap:anywhere]">{{ $suscriptor->email }}</td>
                            <td class="whitespace-nowrap">{{ \App\Support\Texto::fecha($suscriptor->created_at?->copy()->timezone('America/Santiago'), 'D MMM YYYY') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $suscriptores->links('components.paginacion') }}
    @endif
</x-panel>
