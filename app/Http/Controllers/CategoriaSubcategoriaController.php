<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Subcategoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CategoriaSubcategoriaController extends Controller
{
    // ==========================
    // DASHBOARD
    // ==========================
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Trae categorias con subcategorias
        $categorias = Categoria::with('subcategorias')->get();

        return view('admin.dashboard', compact('categorias'));
    }

    // ==========================
    // CATEGORÍAS
    // ==========================
    public function storeCategoria(Request $request)
    {
        $request->validate([
            'nombre' => 'required|max:50',
        ]);

        Categoria::create([
            'cat_id' => Str::uuid(), // Genera ID único
            'cat_nombre' => $request->nombre,
            'estado' => true,
        ]);

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Categoría creada ✅');
    }

    public function updateCategoria(Request $request, Categoria $categoria)
    {
        $request->validate([
            'nombre' => 'required|max:50',
        ]);

        $categoria->update([
            'cat_nombre' => $request->nombre,
        ]);

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Categoría actualizada ✅');
    }

    public function destroyCategoria(Categoria $categoria)
    {
        if ($categoria->subcategorias()->where('estado', true)->count() > 0) {
            return redirect()->back()->with('error', 'No se puede eliminar: tiene subcategorías activas.');
        }

        $categoria->estado = false;
        $categoria->save();

        return redirect()->back()->with('success', 'Categoría deshabilitada ✅');
    }

    // ==========================
    // SUBCATEGORÍAS
    // ==========================
    public function storeSubcategoria(Request $request)
    {
        $request->validate([
            'nombre' => 'required|max:50',
            'categoria_id' => 'required|exists:categorias,cat_id',
        ]);

        Subcategoria::create([
        'subcat_nombre' => $request->nombre,
        'subcat_categoria' => $request->categoria_id,
        'estado' => true,
        ]);

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Subcategoría creada ✅');
    }

    public function updateSubcategoria(Request $request, Subcategoria $subcategoria)
    {
        $request->validate([
            'nombre' => 'required|max:50',
            'categoria_id' => 'required|exists:categorias,cat_id',
        ]);

        $subcategoria->update([
            'subcat_nombre' => $request->nombre,
            'subcat_categoria' => $request->categoria_id,
        ]);

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Subcategoría actualizada ✅');
    }

    public function destroySubcategoria(Subcategoria $subcategoria)
    {
        $subcategoria->estado = false;
        $subcategoria->save();

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Subcategoría eliminada ✅');
    }

    // ==========================
    // TOGGLE ESTADOS
    // ==========================
    public function toggleCategoria(Categoria $categoria)
    {
        $categoria->estado = !$categoria->estado;
        $categoria->save();

        if (!$categoria->estado) {
            $categoria->subcategorias()->update(['estado' => false]);
        }

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Estado de la categoría actualizado ✅');
    }

    public function toggleSubcategoria(Subcategoria $subcategoria)
    {
        $subcategoria->estado = !$subcategoria->estado;
        $subcategoria->save();

        return redirect()->route('admin.categorias_subcategorias.index')
            ->with('success', 'Estado de la subcategoría actualizado ✅');
    }
}
