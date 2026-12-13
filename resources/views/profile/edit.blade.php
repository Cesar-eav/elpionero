{{-- Cuenta de acceso (Breeze), para el equipo y los columnistas --}}
<x-panel titulo="Mi cuenta" intro="El correo y la contraseña con que entras." falla="Revisa lo siguiente:">
    <div class="max-w-xl space-y-12">
        <section>
            <x-encabezado titulo="Tus datos" class="!mb-4" />
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
                @csrf
                @method('PATCH')
                <x-campo nombre="name" etiqueta="Nombre" :value="old('name', $user->name)" maxlength="255" required autocomplete="name" />
                <x-campo nombre="email" etiqueta="Correo" tipo="email" :value="old('email', $user->email)" maxlength="255" required autocomplete="username" />
                <button type="submit" class="boton-tinta">Guardar datos</button>
            </form>
        </section>

        <section>
            <x-encabezado titulo="Contraseña" class="!mb-4" />
            <form method="POST" action="{{ route('password.update') }}" class="space-y-6">
                @csrf
                @method('PUT')
                <x-campo nombre="current_password" etiqueta="Contraseña actual" tipo="password" bolsa="updatePassword" required autocomplete="current-password" />
                <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" bolsa="updatePassword" ayuda="Al menos 8 caracteres." required autocomplete="new-password" />
                <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña nueva" tipo="password" bolsa="updatePassword" required autocomplete="new-password" />
                <button type="submit" class="boton-tinta">Cambiar contraseña</button>
            </form>
        </section>

        <section class="border-t border-filete pt-4">
            <details @if ($errors->userDeletion->isNotEmpty()) open @endif>
                <summary class="min-h-[2.75rem] cursor-pointer py-2 text-sm font-bold text-rojo-texto">Borrar mi cuenta</summary>
                <form method="POST" action="{{ route('profile.destroy') }}" data-confirmar="¿Borrar tu cuenta? No se puede deshacer." class="mt-3 space-y-5">
                    @csrf
                    @method('DELETE')
                    <p>Perderás el acceso y no se puede deshacer. Para confirmar, escribe tu contraseña.</p>
                    <x-campo nombre="password" id="password-borrar" etiqueta="Tu contraseña" tipo="password" bolsa="userDeletion" required autocomplete="current-password" />
                    <button type="submit" class="boton-linea text-rojo-texto">Borrar mi cuenta</button>
                </form>
            </details>
        </section>
    </div>
</x-panel>
