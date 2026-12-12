{{-- Suscripción por correo. Usa una bolsa de errores propia para no confundirse con otros formularios. --}}
<section id="suscripcion" {{ $attributes->merge(['class' => 'bg-rojo text-tinta']) }} aria-labelledby="suscripcion-titulo">
    <div class="marco grid items-center gap-6 py-10 lg:grid-cols-2 lg:gap-16 lg:py-12">
        <div>
            <h2 id="suscripcion-titulo" class="titular text-3xl md:text-4xl">Recibe la revista en tu correo</h2>
            <p class="mt-2 text-lg leading-snug">Los próximos números y las columnas nuevas, directo y gratis.</p>
        </div>
        <div>
            @if (session('success'))
                <p role="status" class="border-l-4 border-tinta pl-4 font-rotulo font-bold">{{ session('success') }}</p>
            @else
                <form method="POST" action="{{ route('newsletter.subscribe') }}#suscripcion" class="flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <label for="suscripcion-correo" class="sr-only">Tu correo</label>
                    <input id="suscripcion-correo" type="email" name="email" required autocomplete="email" placeholder="tucorreo@ejemplo.cl" value="{{ old('email') }}"
                        class="campo" @error('email', 'suscripcion') aria-invalid="true" aria-describedby="suscripcion-error" @enderror>
                    <button type="submit" class="boton shrink-0 bg-tinta text-papel hover:bg-papel hover:text-tinta">Suscribirme</button>
                </form>
                @error('email', 'suscripcion')
                    <p id="suscripcion-error" role="alert" class="mt-2 font-rotulo text-sm font-bold">{{ $message }}</p>
                @enderror
            @endif
        </div>
    </div>
</section>
