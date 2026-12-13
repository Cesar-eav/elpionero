<x-acceso titulo="Define tu contraseña" rotulo="Te damos la bienvenida" :accion="route('bienvenida.store')" intro="Con ella entrarás a escribir tus columnas en El Pionero.">
    <x-campo nombre="email" etiqueta="Correo" tipo="email" :value="old('email', $email)" required autocomplete="username" />
    <x-campo nombre="password" etiqueta="Contraseña" tipo="password" ayuda="Al menos 8 caracteres." required autofocus autocomplete="new-password" />
    <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" required autocomplete="new-password" />

    <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Entrar a escribir</button>
    <input type="hidden" name="token" value="{{ $token }}">
</x-acceso>
