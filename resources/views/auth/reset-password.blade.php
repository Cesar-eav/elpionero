<x-acceso titulo="Nueva contraseña" :accion="route('password.store')" intro="Elige la contraseña que vas a usar desde ahora.">
    <x-campo nombre="email" etiqueta="Correo" tipo="email" :value="old('email', $request->email)" required autocomplete="username" />
    <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" ayuda="Al menos 8 caracteres." required autofocus autocomplete="new-password" />
    <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" required autocomplete="new-password" />

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-7">
        <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Guardar contraseña</button>
        <a href="{{ route('password.request') }}" class="py-2 text-center font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Pedir otro enlace</a>
    </div>
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
</x-acceso>
