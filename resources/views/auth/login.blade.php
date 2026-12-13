<x-acceso titulo="Entrar" :accion="route('login')" intro="Para quienes escriben y editan la revista.">
    <x-campo nombre="email" etiqueta="Correo" tipo="email" :value="old('email')" required autocomplete="username" :autofocus="! old('email')" />
    <x-campo nombre="password" etiqueta="Contraseña" tipo="password" required autocomplete="current-password" :autofocus="(bool) old('email')" />

    <label for="remember_me" class="flex min-h-[2.75rem] cursor-pointer items-center gap-3 font-rotulo">
        <input type="checkbox" id="remember_me" name="remember" @checked(old('remember'))
            class="h-5 w-5 border-2 border-tinta bg-white text-tinta focus:ring-2 focus:ring-sol">
        Mantener la sesión abierta
    </label>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-7">
        <button type="submit" class="boton-rojo w-full sm:w-auto sm:px-10">Entrar</button>
        <a href="{{ route('password.request') }}" class="py-2 text-center font-rotulo text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">Olvidé mi contraseña</a>
    </div>
</x-acceso>
