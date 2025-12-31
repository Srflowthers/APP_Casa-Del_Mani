<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Ubicacion;
use App\Models\Inventario;
use App\Models\Traslado;
use App\Models\DetalleTraslado;
use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class InventarioController extends Controller
{
    /**
     * Muestra una vista para buscar productos y ajustar su stock.
     */
    public function buscarProducto(Request $request)
    {
        $query = $request->input('q');
        $productos = [];

        if ($query) {
            $productos = Producto::where('prod_nombre', 'like', "%$query%")
                ->orWhere('prod_sku', 'like', "%$query%")
                ->orWhere('prod_id', 'like', "%$query%")
                ->take(10)
                ->get();
        }

        $ubicaciones = Ubicacion::where('ubi_estado', true)->get();

        // Si no tienes esta vista, redirige al dashboard de productos
        return view('admin.productos.dashboard', compact('productos', 'query', 'ubicaciones'));
    }

    /**
     * Mueve stock de un producto entre dos ubicaciones.
     */
    public function transferirStock(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|integer|exists:productos,prod_id',
            'ubicacion_origen_id' => 'required|integer|exists:ubicaciones,ubi_id',
            'ubicacion_destino_id' => 'required|integer|exists:ubicaciones,ubi_id|different:ubicacion_origen_id',
            'cantidad' => 'required|integer|min:1',
        ]);

        $productoId = $request->producto_id;
        $origenId = $request->ubicacion_origen_id;
        $destinoId = $request->ubicacion_destino_id;
        $cantidad = $request->cantidad;

        // Verificar stock disponible
        // Se ignora variante (se asume null o se toma el primero encontrado)

        $stockOrigen = Inventario::where('inv_producto_id', $productoId)
            ->where('inv_ubicacion_id', $origenId)
            ->first();

        if (!$stockOrigen || $stockOrigen->inv_cantidad < $cantidad) {
            return redirect()->back()
                ->with('error', 'Stock insuficiente en ubicación de origen');
        }

        try {
            DB::transaction(function () use ($productoId, $origenId, $destinoId, $cantidad, $stockOrigen) {

                // 1. Crear encabezado de traslado
                $traslado = Traslado::create([
                    'tras_ubicacion_origen_id' => $origenId,
                    'tras_ubicacion_destino_id' => $destinoId,
                    'tras_fecha' => now(),
                    'tras_estado' => 'COMPLETADO',
                ]);

                // 2. Crear detalle
                DetalleTraslado::create([
                    'det_traslado_id' => $traslado->tras_id,
                    'det_producto_id' => $productoId,
                    'det_cantidad' => $cantidad,
                ]);

                // 3. Actualizar inventario origen
                $stockOrigen->decrement('inv_cantidad', $cantidad);

                // 4. Actualizar/crear inventario destino
                // Se busca sin variante o variante null
                $stockDestino = Inventario::where('inv_producto_id', $productoId)
                    ->where('inv_ubicacion_id', $destinoId)
                    ->first();

                if ($stockDestino) {
                    $stockDestino->increment('inv_cantidad', $cantidad);
                } else {
                    Inventario::create([
                        'inv_producto_id' => $productoId,
                        'inv_ubicacion_id' => $destinoId,
                        'inv_variante' => null, // Fuerza null
                        'inv_cantidad' => $cantidad,
                        'inv_stock_minimo' => $stockOrigen->inv_stock_minimo,
                    ]);
                }

                // 5. Registrar movimientos (Kardex)
                MovimientoInventario::create([
                    'mov_producto_id' => $productoId,
                    'mov_ubicacion_id' => $origenId,
                    'mov_variante' => null,
                    'mov_tipo' => 'TRASLADO_SALIDA',
                    'mov_cantidad' => -$cantidad,
                    'mov_referencia_id' => $traslado->tras_id,
                    'mov_fecha' => now(),
                ]);

                MovimientoInventario::create([
                    'mov_producto_id' => $productoId,
                    'mov_ubicacion_id' => $destinoId,
                    'mov_variante' => null,
                    'mov_tipo' => 'TRASLADO_ENTRADA',
                    'mov_cantidad' => $cantidad,
                    'mov_referencia_id' => $traslado->tras_id,
                    'mov_fecha' => now(),
                ]);
            });

            return redirect()->route('admin.productos.index')
                ->with('success', ' Traslado completado exitosamente');

        } catch (\Exception $e) {
            Log::error('Error en traslado de stock', [
                'error' => $e->getMessage(),
                'producto_id' => $productoId,
                'origen' => $origenId,
                'destino' => $destinoId
            ]);

            return redirect()->back()
                ->with('error', ' Error al procesar el traslado: ' . $e->getMessage());
        }
    }

    /**
     * Obtiene el inventario por ubicación de un producto específico.
     */
    public function getInventario($productoId)
    {
        try {
            $inventarios = Inventario::with('ubicacion')
                ->where('inv_producto_id', $productoId)
                // ->where('inv_cantidad', '>', 0) // Comentado para permitir ver stock 0 en ajustes
                ->get()
                ->map(function ($inv) {
                    return [
                        'ubicacion_id' => $inv->inv_ubicacion_id,
                        'ubicacion_nombre' => $inv->ubicacion->ubi_nombre,
                        'variante' => $inv->inv_variante,
                        'cantidad' => $inv->inv_cantidad,
                        'stock_minimo' => $inv->inv_stock_minimo,
                    ];
                });

            return response()->json($inventarios);

        } catch (\Exception $e) {
            Log::error('Error obteniendo inventario', [
                'producto_id' => $productoId,
                'error' => $e->getMessage()
            ]);

            return response()->json(['error' => 'Error al obtener inventario'], 500);
        }
    }

    /**
     * Ajusta el stock manualmente (para ingresos, mermas, correcciones, etc.)
     */
    public function ajustarStock(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|integer|exists:productos,prod_id',
            'ubicacion_id' => 'required|integer|exists:ubicaciones,ubi_id',
            'cantidad' => 'required|integer|min:1',
            'tipo_ajuste' => 'required|string|in:ENTRADA,SALIDA',
            'motivo' => 'nullable|string|max:255',
        ]);

        $productoId = $request->producto_id;
        $ubicacionId = $request->ubicacion_id;
        $cantidad = $request->cantidad;
        $tipo = $request->tipo_ajuste;
        $motivo = $request->motivo;
        // $variante eliminado

        try {
            DB::transaction(function () use ($productoId, $ubicacionId, $cantidad, $tipo, $motivo) {

                // 1. Buscar o crear el inventario (Unico por ubicacion)
                $stock = Inventario::firstOrNew(
                    [
                        'inv_producto_id' => $productoId,
                        'inv_ubicacion_id' => $ubicacionId,
                        // 'inv_variante' => null // ya no filtramos por variante, o asumimos null
                    ],
                    [
                        'inv_stock_minimo' => 0,
                        'inv_cantidad' => 0,
                        'inv_variante' => null // forzar null al crear
                    ]
                );

                // Si encontramos uno que tenia variante (legacy), lo usamos igual. 
                // Idealmente la BD ya fue limpiada y todos son null.

                $cantidadMovimiento = 0;
                $tipoMovimiento = '';

                if ($tipo == 'ENTRADA') {
                    $stock->inv_cantidad += $cantidad;
                    $cantidadMovimiento = $cantidad;
                    $tipoMovimiento = 'AJUSTE_ENTRADA';
                } else { // SALIDA
                    if ($stock->inv_cantidad < $cantidad) {
                        throw new \Exception('Stock insuficiente para el ajuste de salida.');
                    }
                    $stock->inv_cantidad -= $cantidad;
                    $cantidadMovimiento = -$cantidad;
                    $tipoMovimiento = 'AJUSTE_SALIDA';
                }

                $stock->save();

                // 2. Registrar movimiento (Kardex)
                MovimientoInventario::create([
                    'mov_producto_id' => $productoId,
                    'mov_ubicacion_id' => $ubicacionId,
                    'mov_variante' => null,
                    'mov_tipo' => $tipoMovimiento,
                    'mov_cantidad' => $cantidadMovimiento,
                    'mov_referencia_id' => null,
                    'mov_fecha' => now(),
                ]);
            });

            //  Redirige al dashboard de productos
            return redirect()->route('admin.productos.index')
                ->with('success', ' Ajuste de stock completado correctamente');

        } catch (\Exception $e) {
            Log::error('Error en ajuste de stock', [
                'error' => $e->getMessage(),
                'data' => $request->all()
            ]);

            return redirect()->back()
                ->with('error', ' Error al procesar el ajuste: ' . $e->getMessage());
        }
    }
}