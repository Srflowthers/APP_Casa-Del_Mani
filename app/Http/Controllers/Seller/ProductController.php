<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Subcategoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $query = Producto::with([
            'subcategoria.categoria', 
            'inventarios.ubicacion'
        ]);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('prod_nombre', 'like', "%{$search}%")
                  ->orWhere('prod_sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('categoria_id')) {
            $query->whereHas('subcategoria', function($q) use ($request) {
                $q->where('subcat_categoria', $request->categoria_id);
            });
        }

        $productos = $query->get();

        if ($request->ajax()) {
            return view('seller.products.partials.table', compact('productos'))->render();
        }

        $categorias = Categoria::where('estado', true)->get();
        $subcategorias = Subcategoria::where('estado', true)->get();

        return view('seller.products.index', compact('productos', 'categorias', 'subcategorias'));
    }
}
