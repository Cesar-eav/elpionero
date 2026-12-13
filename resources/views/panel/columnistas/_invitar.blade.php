{{-- Invitar o reenviar el acceso. Sin correo, o si ya entra al sitio, no hay nada que mandar --}}
@php $cuenta = \App\Support\Columnistas::estadoCuenta($columnista); @endphp

@if ($columnista->email && $cuenta !== 'activo')
    <form method="POST" action="{{ route('panel.columnistas.invitar', $columnista) }}"
        data-confirmar="{{ $cuenta === 'invitado'
            ? '¿Reenviar el enlace de acceso a ' . $columnista->user->email . '?'
            : 'Se creará la cuenta de ' . $columnista->nombre . ' y le llegará el acceso a ' . $columnista->email . '. ¿Continuar?' }}">
        @csrf
        <button type="submit" class="min-h-[2.75rem] text-sm font-bold underline decoration-rojo decoration-2 underline-offset-4 hover:text-rojo-texto">
            {{ $cuenta === 'invitado' ? 'Reenviar invitación' : 'Invitar a escribir' }}
        </button>
    </form>
@endif
