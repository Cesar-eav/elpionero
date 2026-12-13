<x-acceso titulo="Confirma tu contraseña" :accion="route('password.confirm')" intro="Antes de seguir, escribe otra vez tu contraseña.">
    <x-campo nombre="password" etiqueta="Contraseña" tipo="password" required autofocus autocomplete="current-password" />

    <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Confirmar</button>
</x-acceso>
