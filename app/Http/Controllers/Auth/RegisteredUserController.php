<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Mostrar formulario de registro
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Registrar usuario nuevo
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'rut' => ['required', 'string', 'max:255', 'unique:users,rut'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'rut' => $request->rut,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'usu_tipo' => 1,   // Por defecto Administrador (luego puedes cambiarlo)
            'usu_estado' => 1, // Activo
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
