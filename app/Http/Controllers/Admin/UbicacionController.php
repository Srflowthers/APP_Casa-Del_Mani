<?php
// app/Http/Controllers/Admin/UbicacionController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ubicacion;

class UbicacionController extends Controller
{
    public function index()
    {
        $ubicaciones = Ubicacion::orderBy('ubi_id', 'desc')->get();
        return view('admin.ubicaciones.index', compact('ubicaciones'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'ubi_nombre' => 'required|string|max:255',
            'ubi_direccion' => 'required|string|max:255',
            'ubi_tipo' => 'required|in:TIENDA,BODEGA',
        ]);

        Ubicacion::create($request->all());

        return redirect()->back()->with('success', '✅ Ubicación creada correctamente.');
    }

    public function update(Request $request, $id)
    {
        $ubicacion = Ubicacion::findOrFail($id);

        $request->validate([
            'ubi_nombre' => 'required|string|max:255',
            'ubi_direccion' => 'required|string|max:255',
            'ubi_tipo' => 'required|in:TIENDA,BODEGA',
        ]);

        $ubicacion->update($request->all());

        return redirect()->back()->with('success', '✏️ Ubicación actualizada correctamente.');
    }

    // Inactivar / activar ubicación
    public function toggleEstado($id)
    {
        $ubicacion = Ubicacion::findOrFail($id);
        $ubicacion->ubi_estado = !$ubicacion->ubi_estado;
        $ubicacion->save();

        return redirect()->back()->with('success', '🔄 Estado actualizado correctamente.');
    }
}
