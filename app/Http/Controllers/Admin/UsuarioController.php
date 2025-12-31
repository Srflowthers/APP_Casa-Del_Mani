<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Helpers\RutHelper;

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::all();
        return view('admin.usuarios.index', compact('usuarios'));
    }

    public function show($id)
    {
        $usuario = User::findOrFail($id);
        return view('admin.usuarios.detail', compact('usuario'));
    }

    public function store(Request $request)
    {
        // Validar que el RUT tenga formato completo con DV
        $request->validate([
            'rut' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|confirmed|min:6',
            'usu_tipo' => 'required|in:1,2,3',
        ]);

        // Validar formato y DV del RUT
        if (!RutHelper::isValid($request->rut)) {
            return back()->withInput()->with('error', 'El RUT ingresado no es válido.');
        }

        // Verificar que el RUT limpio no exista en BD
        $rutLimpio = RutHelper::clean($request->rut);
        if (User::where('rut', $rutLimpio)->exists()) {
            return back()->withInput()->with('error', 'El RUT ya está registrado.');
        }

        User::create([
            'rut' => $request->rut, // El mutator lo limpiará automáticamente
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'usu_tipo' => $request->usu_tipo,
            'usu_estado' => 1,
        ]);

        return redirect()->route('admin.usuarios.index')
                         ->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, $id)
    {
        $usuario = User::findOrFail($id);

        $request->validate([
            'rut' => 'required|string',
            'email' => 'required|email|unique:users,email,' . $id,
            'usu_tipo' => 'required|in:1,2,3',
            'usu_estado' => 'required|in:1,2',
            'password' => 'nullable|confirmed|min:6',
        ]);

        // Validar formato y DV del RUT
        if (!RutHelper::isValid($request->rut)) {
            return back()->withInput()->with('error', 'El RUT ingresado no es válido.');
        }

        // Verificar que el RUT limpio no exista (excepto el actual)
        $rutLimpio = RutHelper::clean($request->rut);
        if (User::where('rut', $rutLimpio)->where('id', '!=', $id)->exists()) {
            return back()->withInput()->with('error', 'El RUT ya está registrado.');
        }

        $usuario->rut = $request->rut; // El mutator lo limpiará
        $usuario->email = $request->email;
        $usuario->usu_tipo = $request->usu_tipo;
        $usuario->usu_estado = $request->usu_estado;

        if ($request->filled('password')) {
            $usuario->password = Hash::make($request->password);
        }

        $usuario->save();

        return redirect()->route('admin.usuarios.index')
                         ->with('success', 'Usuario actualizado correctamente.');
    }

    public function resetPassword(Request $request, $id)
    {
        $usuario = User::findOrFail($id);

        $request->validate([
            'password' => 'required|confirmed|min:8',
        ]);

        $usuario->password = Hash::make($request->password);
        $usuario->save();

        return redirect()->route('admin.usuarios.index')
                         ->with('success', "Contraseña de {$usuario->email} actualizada correctamente.");
    }

    public function destroy($id)
    {
        $usuario = User::findOrFail($id);

        if (auth()->id() == $usuario->id) {
            return redirect()->route('admin.usuarios.index')
                             ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $usuario->delete();

        return redirect()->route('admin.usuarios.index')
                         ->with('success', 'Usuario eliminado correctamente.');
    }
}