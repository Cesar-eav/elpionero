<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Admin al panel, columnista a /escribir. Se respeta la URL pedida solo si es de su propia área
        // (la del admin incluye /dashboard-vue, que traen los avisos antiguos de Telegram)
        $inicio = $request->user()->inicio();
        $pedida = $request->session()->pull('url.intended');
        $areas = $request->user()->esAdmin() ? [$inicio, '/dashboard-vue'] : [$inicio];

        return redirect(is_string($pedida) && Str::startsWith(parse_url($pedida, PHP_URL_PATH) ?? '', $areas) ? $pedida : $inicio);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
