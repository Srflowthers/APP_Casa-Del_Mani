<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\EstadoProducto;
use App\Models\Devolucion;
use App\Models\Categoria;
use App\Models\Subcategoria;
use App\Models\ListaPrecio;
use App\Models\Ubicacion;
use App\Models\Inventario;
// Eliminamos: Traslado, DetalleTraslado, MovimientoInventario
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
// Eliminamos: DB

class ProductoGestionController extends Controller
{
    // ==========================
    // DASHBOARD / LISTADO PRODUCTOS
    // ==========================
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // QUERY BASE
        $query = Producto::with([
            'estado',
            'devolucion',
            'subcategoria.categoria',
            'inventarios.ubicacion'
        ]);

        // Filtro Estado (Default: 1 = Activo)
        $estado = $request->input('prod_estado', '1');
        if ($estado !== 'all') {
            $query->where('prod_estado', $estado);
        }

        // Filtros
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('prod_nombre', 'like', "%{$search}%")
                    ->orWhere('prod_sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('categoria_id')) {
            $query->whereHas('subcategoria', function ($q) use ($request) {
                $q->where('subcat_categoria', $request->categoria_id);
            });
        }

        if ($request->filled('subcategoria_id')) {
            $query->where('prod_subcategoria', $request->subcategoria_id);
        }

        $productos = $query->get();

        if ($request->ajax()) {
            return view('admin.productos.partials.table', compact('productos'))->render();
        }

        $categorias = Categoria::where('estado', true)->get();
        $subcategorias = Subcategoria::where('estado', true)->get();
        $estados = EstadoProducto::all(); // Needed for create modal
        $devoluciones = Devolucion::all(); // Needed for create modal
        $ubicaciones = Ubicacion::where('ubi_estado', true)->get(); // Needed for modals

        return view('admin.productos.dashboard', compact('productos', 'categorias', 'subcategorias', 'estados', 'devoluciones', 'ubicaciones'));
    }

    // ==========================
    // CREAR PRODUCTO
    // ==========================
    public function createProducto()
    {
        return view('admin.productos.create');
    }

    public function storeProducto(Request $request)
    {
        $request->validate([
            'prod_sku' => 'nullable|string|max:50|unique:productos,prod_sku',
            'prod_nombre' => 'required|max:100',
            'prod_precio' => 'required|numeric',
            'prod_costo_estimado' => 'required|numeric',
            'prod_subcategoria' => 'required|integer|exists:subcategorias,subcat_id',
            'prod_estado' => 'required|exists:estado_producto,epro_id',
            'prod_devolucion' => 'nullable|exists:devolucion,devo_id',
        ]);

        $producto = Producto::create($request->all());

        // Crear inventario inicial en todas las ubicaciones activas con stock 0 y el mínimo definido
        $ubicaciones = Ubicacion::where('ubi_estado', true)->get();
        $minStock = $request->input('inv_stock_minimo', 0);

        foreach ($ubicaciones as $ubicacion) {
            Inventario::create([
                'inv_producto_id' => $producto->prod_id,
                'inv_ubicacion_id' => $ubicacion->ubi_id,
                'inv_cantidad' => 0, // Stock inicial 0
                'inv_stock_minimo' => $minStock
            ]);
        }

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto creado exitosamente con alertas configuradas.');
    }

    // ==========================
    // EDITAR / ACTUALIZAR PRODUCTO
    // ==========================
    public function updateProducto(Request $request, Producto $producto)
    {
        $request->validate([
            'prod_nombre' => 'required|max:100',
            'prod_precio' => 'required|numeric',
            'prod_costo_estimado' => 'required|numeric',
            'prod_subcategoria' => 'required|integer|exists:subcategorias,subcat_id',
            'prod_estado' => 'required|exists:estado_producto,epro_id',
            'prod_devolucion' => 'nullable|exists:devolucion,devo_id',
            'prod_sku' => 'nullable|string|max:50|unique:productos,prod_sku,' . $producto->prod_id . ',prod_id',
        ]);

        $producto->update($request->all());

        // Actualizar el stock mínimo en todos los inventarios de este producto
        if ($request->has('inv_stock_minimo')) {
            $producto->inventarios()->update([
                'inv_stock_minimo' => $request->input('inv_stock_minimo')
            ]);
        }

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto actualizado correctamente ');
    }

    // ==========================
    // ELIMINAR PRODUCTO (SOFT DELETE)
    // ==========================
    public function destroyProducto(Producto $producto)
    {
        // En lugar de borrar, cambiamos a estado INACTIVO (2)
        // El usuario solicitó mantenerlo en BD pero ocultarlo.

        $producto->prod_estado = 2; // 2 = Inactivo
        $producto->save();

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto desactivado correctamente.');
    }

    // ==========================
    // ACTIVAR PRODUCTO (REVERTIR)
    // ==========================
    public function activarProducto(Producto $producto)
    {
        $producto->prod_estado = 1; // 1 = Activo
        $producto->save();

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto activado correctamente.');
    }

    // ==========================
    // ESTADOS DE PRODUCTO (Se queda)
    // ==========================
    public function storeEstado(Request $request)
    {
        $request->validate(['nombre' => 'required|max:15']);
        EstadoProducto::create(['epro_nombre' => $request->nombre]);
        return redirect()->route('admin.productos.index')->with('success', 'Estado creado ');
    }

    public function updateEstado(Request $request, EstadoProducto $estado)
    {
        $request->validate(['nombre' => 'required|max:15']);
        $estado->update(['epro_nombre' => $request->nombre]);
        return redirect()->route('admin.productos.index')->with('success', 'Estado actualizado ');
    }

    public function destroyEstado(EstadoProducto $estado)
    {
        if ($estado->productos()->count() > 0) {
            return redirect()->back()->with('error', 'No se puede eliminar: está en uso');
        }
        $estado->delete();
        return redirect()->route('admin.productos.index')->with('success', 'Estado eliminado ');
    }

    // ==========================
    // DEVOLUCIONES (Se queda)
    // ==========================
    public function storeDevolucion(Request $request)
    {
        $request->validate(['nombre' => 'required|max:15']);
        Devolucion::create(['devo_nombre' => $request->nombre]);
        return redirect()->route('admin.productos.index')->with('success', 'Devolución creada ');
    }

    public function updateDevolucion(Request $request, Devolucion $devolucion)
    {
        $request->validate(['nombre' => 'required|max:15']);
        $devolucion->update(['devo_nombre' => $request->nombre]);
        return redirect()->route('admin.productos.index')->with('success', 'Devolución actualizada ');
    }

    public function destroyDevolucion(Devolucion $devolucion)
    {
        if ($devolucion->productos()->count() > 0) {
            return redirect()->back()->with('error', 'No se puede eliminar: está en uso');
        }
        $devolucion->delete();
        return redirect()->route('admin.productos.index')->with('success', 'Devolución eliminada ');
    }

    // ==========================
    // AJAX: SUBCATEGORÍAS (Se queda)
    // ==========================
    public function getSubcategorias($cat_id)
    {
        $subcategorias = Subcategoria::where('subcat_categoria', $cat_id)
            ->where('estado', true)
            ->get();
        return response()->json($subcategorias);
    }

    // ==========================
    // AJAX: PRECIOS MASIVOS (Se queda)
    // ==========================
    public function getPreciosAjax(Request $request)
    {
        try {
            $ids = $request->input('ids', []);

            if (empty($ids) || !is_array($ids)) {
                return response()->json(['error' => 'IDs inválidos'], 400);
            }

            Log::info('Cargando precios', ['total' => count($ids)]);

            $productos = Producto::whereIn('prod_id', $ids)
                ->select('prod_id', 'prod_precio')
                ->get();

            // Aplicar ofertas si existen
            try {
                $ofertas = ListaPrecio::whereIn('lis_producto', $ids)
                    ->where('fecha_inicio', '<=', now())
                    ->where('fecha_fin', '>=', now())
                    ->get()
                    ->keyBy('lis_producto');

                $productos->transform(function ($producto) use ($ofertas) {
                    if (isset($ofertas[$producto->prod_id])) {
                        $producto->prod_precio = $ofertas[$producto->prod_id]->precio_oferta;
                    }
                    return $producto;
                });
            } catch (\Exception $e) {
                Log::warning('No se pudieron cargar ofertas', ['error' => $e->getMessage()]);
            }

            return response()->json($productos);

        } catch (\Exception $e) {
            Log::error('Error en getPreciosAjax', [
                'mensaje' => $e->getMessage(),
                'linea' => $e->getLine()
            ]);

            return response()->json([
                'error' => 'Error al procesar precios',
                'mensaje' => config('app.debug') ? $e->getMessage() : 'Error interno'
            ], 500);
        }
    }

}
