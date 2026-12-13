<x-acceso titulo="Verifica tu correo" :accion="route('verification.send')"
    intro="Abre el enlace que te mandamos por correo. Si no te llegó, pide otro.">
    <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Enviar otro enlace</button>

    <x-slot:despues>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="min-h-[2.75rem] font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Salir</button>
        </form>
    </x-slot:despues>
</x-acceso>
