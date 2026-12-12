<x-sitio titulo="Gracias por tu aporte" no-indexar>
    <section class="bg-tinta text-papel">
        <div class="marco py-16 lg:py-24">
            <h1 class="titular max-w-4xl text-[2.75rem] sm:text-7xl">¡Muchas gracias!</h1>
            <div class="mt-7 h-2 w-40 bg-sol"></div>
            <p class="mt-8 max-w-2xl text-xl leading-relaxed sm:text-2xl sm:leading-relaxed">Recibimos tu aporte. Gracias a personas como tú, El Pionero puede seguir diciendo las cosas como son y trabajando para levantar Valparaíso.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('inicio.columnas') }}" class="boton bg-rojo text-tinta hover:bg-papel">Leer las columnas</a>
                <a href="{{ url('/') }}" class="boton-sobre-tinta">Ir al inicio</a>
            </div>
        </div>
    </section>
    <section class="marco mt-12">
        <h2 class="titular text-3xl">¿Quieres ayudar un poco más?</h2>
        <p class="mt-2 text-xl text-gris">Cuéntale a alguien que El Pionero existe.</p>
        <x-compartir titulo="Acabo de apoyar a El Pionero de Valparaíso, la revista del Puerto. Súmate:" :enlace="route('aportes')" class="mt-5" />
        <p class="mt-10 text-lg text-gris">Si tienes dudas sobre tu aporte, escríbenos a <a href="mailto:coordinacionelpionero@gmail.com" class="text-tinta underline decoration-rojo decoration-2 underline-offset-4">coordinacionelpionero@gmail.com</a>.</p>
    </section>
</x-sitio>
