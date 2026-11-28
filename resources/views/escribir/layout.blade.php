<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('titulo', 'Mis columnas') · El Pionero de Valparaíso</title>
    @vite(['resources/css/app.css', 'resources/js/escribir.js'])
</head>
<body class="bg-[#f5f1ea] text-gray-900 font-sans min-h-screen flex flex-col">
    <header class="bg-black text-white">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('escribir.index') }}" class="font-serif text-xl font-extrabold tracking-wide">
                <span class="text-[#fc5648]">El</span> <span class="text-[#eba81d]">Pionero</span>
                <span class="ml-2 text-sm font-sans font-normal text-gray-300">· Escritorio de columnistas</span>
            </a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('escribir.index') }}" class="hover:text-[#eba81d] {{ request()->routeIs('escribir.index') ? 'text-[#eba81d]' : '' }}">Mis columnas</a>
                <a href="{{ route('escribir.perfil') }}" class="hover:text-[#eba81d] {{ request()->routeIs('escribir.perfil') ? 'text-[#eba81d]' : '' }}">Mi perfil</a>
                <a href="{{ route('inicio') }}" class="text-gray-300 hover:text-white" target="_blank" rel="noopener">Ver el sitio</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-gray-300 hover:text-white">Salir</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('status') }}</div>
        @endif

        @yield('contenido')
    </main>

    <footer class="text-center text-xs text-gray-500 py-6">
        ¿Dudas? Escríbenos a <a href="https://www.instagram.com/elpionerodevalparaiso/" class="underline" target="_blank" rel="noopener">Instagram</a> o responde el correo de invitación.
    </footer>
</body>
</html>
