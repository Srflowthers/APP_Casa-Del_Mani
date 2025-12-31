<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        return redirect()->route('login');
    }

    public function dashboard()
    {
        $user = Auth::user();

        if ($user->usu_estado != 1) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'status' => 'Tu cuenta está inactiva.'
            ]);
        }

        if ($user->usu_tipo == 1) {
            return redirect()->route('admin.reportes.ventas');
        } elseif ($user->usu_tipo == 3) {
            return redirect()->route('admin.ventas.index');
        } elseif ($user->usu_tipo == 2) {
            return redirect()->route('user.productos.index');
        } else {
            return redirect()->route('user.dashboard');
        }
    }

    public function userDashboard()
    {
        return view('user.dashboard');
    }

    public function bloqueado(Request $request)
    {
        $ip = $request->query('ip', 'desconocida');
        $tiempo = $request->query('tiempo', 2);
        return view('bloqueado', compact('ip', 'tiempo'));
    }
}
