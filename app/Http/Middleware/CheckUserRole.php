<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // Verificar que esté autenticado
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // $roles ya es un array gracias al operador variadic (...)
        $userRole = (string) Auth::user()->usu_tipo;

        \Illuminate\Support\Facades\Log::info("CheckUserRole: User Role: {$userRole}, Allowed: " . implode(',', $roles));

        // Verificar si el usuario tiene un rol permitido
        if (!in_array($userRole, $roles)) {
            \Illuminate\Support\Facades\Log::warning("CheckUserRole: Access Denied. Redirecting to dashboard.");
            return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección.');
        }

        return $next($request);
    }
}