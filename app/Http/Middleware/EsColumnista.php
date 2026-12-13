<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Área /escribir: cuentas de columnista con su ficha de columnista vinculada */
class EsColumnista
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->esAdmin()) {
            return redirect()->route('panel.inicio');
        }

        abort_unless($user?->esColumnista() && $user->columnista, 403);

        return $next($request);
    }
}
