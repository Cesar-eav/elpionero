{{--
    Pantallas de acceso: entrar, recuperar contraseña y bienvenida de columnistas.
    Sin Clarity: los enlaces que llegan por correo traen el token en la dirección.
--}}
@props(['titulo', 'accion', 'rotulo' => null, 'intro' => null])

<x-sitio :titulo="$titulo" descripcion="Acceso para columnistas y equipo de El Pionero de Valparaíso." :no-indexar="true" :medir="false">
    <x-portadilla :titulo="$titulo" :rotulo="$rotulo">{{ $intro }}</x-portadilla>

    <div class="marco mt-9">
        <form method="POST" action="{{ $accion }}" class="max-w-md space-y-7 border-t-2 border-tinta pt-8">
            @if (session('status'))
                <p role="status" class="border-l-4 border-verde bg-pliego p-4 font-rotulo font-semibold">{{ session('status') }}</p>
            @endif

            {{ $slot }}
            @csrf {{-- al final: arriba suma un espacio de más --}}
        </form>
        {{ $despues ?? '' }} {{-- para un segundo formulario, que no puede ir dentro del primero --}}
    </div>
</x-sitio>
