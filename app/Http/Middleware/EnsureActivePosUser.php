<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePosUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->flash('login_error', 'Tu usuario está desactivado. Consulta con administración.');
            }

            return redirect()->route('login');
        }

        // El rol exclusivo 'cocina' solo puede operar en /cocina (y cerrar sesión en /logout)
        if (Auth::user()->isKitchen() && ! $request->routeIs('kitchen.*') && ! $request->routeIs('logout')) {
            abort(403, 'El perfil de Cocina solo tiene acceso a la Pantalla de Cocina (KDS).');
        }

        return $next($request);
    }
}
