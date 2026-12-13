<x-acceso titulo="Recuperar contraseña" :accion="route('password.email')" intro="Escribe el correo de tu cuenta y te enviamos un enlace para cambiarla.">
    <x-campo nombre="email" etiqueta="Correo" tipo="email" :value="old('email')" required autofocus autocomplete="username" />

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-7">
        <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Enviar enlace</button>
        <a href="{{ route('login') }}" class="py-2 text-center font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Volver a entrar</a>
    </div>
</x-acceso>
