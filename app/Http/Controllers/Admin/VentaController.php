<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ubicacion;
use App\Models\Producto;
use App\Models\Inventario;
use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VentaController extends Controller
{
    public function index()
    {
        $ubicaciones = Ubicacion::where('ubi_estado', true)->get();
        $categorias = \App\Models\Categoria::where('estado', true)->get();
        $subcategorias = \App\Models\Subcategoria::where('estado', true)->get();
        $canales = \App\Models\CanalVenta::all();

        // Calculate Best Seller (User with most revenue this month)
        $mejorVendedor = \App\Models\Venta::select('ven_usuario', DB::raw('SUM(ven_total) as total_ventas'), DB::raw('COUNT(ven_id) as cantidad_ventas'))
            ->whereMonth('ven_fecha', now()->month)
            ->whereYear('ven_fecha', now()->year)
            ->groupBy('ven_usuario')
            ->orderByDesc('total_ventas')
            ->with('usuario')
            ->first();

        return view('Ventas.dashboard', compact('ubicaciones', 'categorias', 'subcategorias', 'canales', 'mejorVendedor'));
    }

    public function search(Request $request)
    {
        try {
            $query = $request->input('q');
            $ubicacionId = $request->input('ubicacion_id');
            $categoriaId = $request->input('categoria_id');
            $subcategoriaId = $request->input('subcategoria_id');

            $productos = Producto::query()
                ->where('prod_estado', 1)
                ->with([
                    'inventarios' => function ($q) use ($ubicacionId) {
                        if ($ubicacionId) {
                            $q->where('inv_ubicacion_id', $ubicacionId);
                        }
                    }
                ])
                ->with([
                    'listasPrecio' => function ($q) {
                        $now = now();
                        $q->where('listap_fecha_inicio', '<=', $now)
                            ->where('listap_fecha_final', '>=', $now)
                            ->orderBy('listap_porcentaje', 'desc'); // Get highest discount first
                    }
                ]);

            // Filter by Store (only show products with stock in that store)
            if ($ubicacionId) {
                $productos->whereHas('inventarios', function ($q) use ($ubicacionId) {
                    $q->where('inv_ubicacion_id', $ubicacionId)
                        ->where('inv_cantidad', '>', 0);
                });
            }

            // Filter by Category
            if ($categoriaId) {
                $productos->whereHas('subcategoria', function ($q) use ($categoriaId) {
                    $q->where('subcat_categoria', $categoriaId);
                });
            }

            // Filter by Subcategory
            if ($subcategoriaId) {
                $productos->where('prod_subcategoria', $subcategoriaId);
            }

            // Search by Name or SKU
            if ($query) {
                $productos->where(function ($q) use ($query) {
                    $q->where('prod_nombre', 'like', "%{$query}%")
                        ->orWhere('prod_sku', 'like', "%{$query}%")
                        ->orWhereHas('inventarios', function ($qInv) use ($query) {
                            $qInv->where('inv_variante', 'like', "%{$query}%");
                        });
                });
            }

            $results = collect();

            // Ejecuta la query pero procesa en memoria para desglosar variantes
            $productos = $productos->take(50)->get();

            foreach ($productos as $prod) {
                // Obtener inventario relevante
                $inventarios = collect();

                if ($ubicacionId) {
                    $inventarios = \App\Models\Inventario::where('inv_producto_id', $prod->prod_id)
                        ->where('inv_ubicacion_id', $ubicacionId)
                        ->where('inv_cantidad', '>', 0)
                        ->get();
                } else {
                    // Si no hay ubicación (raro en POS pero posible), ver todo stock
                    $inventarios = \App\Models\Inventario::where('inv_producto_id', $prod->prod_id)
                        ->where('inv_cantidad', '>', 0)
                        ->get();
                }

                // Calcular Descuento (Logica original intacta)
                $offer = $prod->listasPrecio->first();
                $discountPercent = 0;
                $offerId = null;
                $basePrice = $prod->prod_precio;
                if ($offer && $offer->pivot && $offer->pivot->delis_precio_original_historico) {
                    $basePrice = $offer->pivot->delis_precio_original_historico;
                }
                $finalPrice = $basePrice;
                if ($offer) {
                    $discountPercent = $offer->listap_porcentaje;
                    $offerId = $offer->listap_id;
                    $discountAmount = ($basePrice * $discountPercent) / 100;
                    $finalPrice = $basePrice - $discountAmount;
                }

                // SI NO HAY INVENTARIO (Pero el producto existe), tal vez mostrar como "Sin Stock" si query explicita?
                // Por ahora solo mostramos si hay stock > 0 según lógica anterior.

                foreach ($inventarios as $inv) {
                    // Si el usuario buscó algo específico (ej "jap") y este item tiene variante, filtrar
                    if ($query && $inv->inv_variante) {
                        // Si query no machea ni producto ni variante, saltar
                        // (Pero la query SQL ya filtró por producto nombre/sku. 
                        //  Aquí refinamos: si el user puso "japon", queremos priorizar ese.
                        //  Si puso "mani", queremos todos.
                        //  Simplemente mostramos todos los que la SQL trajo)
                    }

                    $variantLabel = $inv->inv_variante ? " (" . $inv->inv_variante . ")" : "";

                    // Clave compuesta para el ID unico en el FE: prodID_variant
                    // Pero el carrito usa ID producto. Necesitamos diferenciar en el carrito.
                    // Enviaremos 'variant_name' al FE.

                    $results->push([
                        'id' => $prod->prod_id,
                        'text' => $prod->prod_nombre . $variantLabel . ' (SKU: ' . $prod->prod_sku . ')',
                        'product_name' => $prod->prod_nombre,
                        'variant_name' => $inv->inv_variante, // CRUCIAL
                        'sku' => $prod->prod_sku,
                        'precio' => round($basePrice),
                        'final_price' => round($finalPrice),
                        'discount_percent' => $discountPercent,
                        'offer_id' => $offerId,
                        'stock' => $inv->inv_cantidad
                    ]);
                }
            }

            return response()->json($results);

        } catch (\Exception $e) {
            Log::error('Error searching products: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'ubicacion_id' => 'required|exists:ubicaciones,ubi_id',
            // 'canal_id' => 'required|exists:canal_ventas,canalv_id', // YA NO SE PIDE
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,prod_id',
            'items.*.cantidad' => 'required|integer|min:1',
            'items.*.oferta_id' => 'nullable|exists:lista_precio,listap_id',
            'items.*.descuento_porcentaje' => 'nullable|integer|min:0|max:100',
        ]);

        $ubicacionId = $request->ubicacion_id;

        // Auto-assign "Tienda" channel
        $canalObj = \App\Models\CanalVenta::where('canalv_nombre', 'Tienda')->first();
        $canalId = $canalObj ? $canalObj->canalv_id : 1; // Fallback ID 1

        $items = $request->items;
        $userId = auth()->id();

        try {
            DB::transaction(function () use ($ubicacionId, $canalId, $items, $userId) {

                // 1. Create Venta Header
                $venta = \App\Models\Venta::create([
                    'ven_usuario' => $userId,
                    'ven_ubicacion' => $ubicacionId,
                    'ven_fecha' => now(),
                    'ven_total' => 0, // Will update after calculating details
                    'ven_canal' => $canalId,
                ]);

                $totalVenta = 0;

                foreach ($items as $item) {
                    $productoId = $item['producto_id'];
                    $cantidad = $item['cantidad'];
                    $ofertaId = $item['oferta_id'] ?? null;
                    $descuentoPorcentaje = $item['descuento_porcentaje'] ?? 0;
                    $variante = $item['variante'] ?? null;

                    // Check stock for each item
                    $inventario = Inventario::where('inv_producto_id', $productoId)
                        ->where('inv_ubicacion_id', $ubicacionId)
                        ->where('inv_variante', $variante)
                        ->lockForUpdate()
                        ->first();

                    if (!$inventario || $inventario->inv_cantidad < $cantidad) {
                        throw new \Exception("Stock insuficiente para el producto ID: {$productoId}");
                    }

                    $producto = Producto::find($productoId);

                    // Calculate price based on discount
                    // CRITICAL: Use historical price from pivot if offer exists to avoid double discounting
                    $precioBase = $producto->prod_precio;

                    if ($ofertaId) {
                        $oferta = \App\Models\ListaPrecio::with([
                            'productos' => function ($q) use ($productoId) {
                                $q->where('productos.prod_id', $productoId);
                            }
                        ])->find($ofertaId);

                        if ($oferta && $oferta->productos->isNotEmpty()) {
                            $pivot = $oferta->productos->first()->pivot;
                            if ($pivot && $pivot->delis_precio_original_historico) {
                                $precioBase = $pivot->delis_precio_original_historico;
                            }
                        }
                    }

                    $precioFinal = $precioBase;

                    if ($descuentoPorcentaje > 0) {
                        $descuentoMonto = ($precioBase * $descuentoPorcentaje) / 100;
                        $precioFinal = $precioBase - $descuentoMonto;
                    }

                    // Ensure we use the rounded price if that's the business rule, usually prices are integers in CLP
                    $precioFinal = round($precioFinal);

                    $subtotal = $precioFinal * $cantidad;
                    $totalVenta += $subtotal;

                    // Deduct stock
                    $inventario->decrement('inv_cantidad', $cantidad);

                    // Register movement (VENTA)
                    MovimientoInventario::create([
                        'mov_producto_id' => $productoId,
                        'mov_ubicacion_id' => $ubicacionId,
                        'mov_variante' => $variante,
                        'mov_tipo' => 'VENTA',
                        'mov_cantidad' => -$cantidad,
                        'mov_fecha' => now(),
                        'mov_referencia_id' => $venta->ven_id
                    ]);

                    // 2. Create Detalle Venta
                    \App\Models\DetalleVenta::create([
                        'dev_venta' => $venta->ven_id,
                        'dev_producto' => $productoId,
                        'dev_cantidad' => $cantidad,
                        'dev_precio_unitario' => $precioFinal, // Store the final discounted price
                        'dev_oferta_id' => $ofertaId,
                        'dev_descuento_porcentaje' => $descuentoPorcentaje,
                        'dev_variante' => $variante
                    ]);
                }

                // Generate Boleta Number
                $dateCode = now()->format('Ymd');
                $lastVenta = \App\Models\Venta::whereDate('ven_fecha', now())
                    ->whereNotNull('ven_boleta')
                    ->orderBy('ven_id', 'desc')
                    ->first();

                $sequence = 1;
                if ($lastVenta) {
                    // Extract the sequence number from the last boleta (assuming format BOL-YYYYMMDD-XXXX)
                    $parts = explode('-', $lastVenta->ven_boleta);
                    if (count($parts) === 3) {
                        $sequence = intval($parts[2]) + 1;
                    }
                }

                $boletaNumero = 'BOL-' . $dateCode . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

                $venta->update([
                    'ven_total' => $totalVenta,
                    'ven_boleta' => $boletaNumero
                ]);
            });

            // Fetch the boleta number to return it (since it was updated inside transaction scope)
            // We can't access $venta->ven_boleta directly here if we didn't refresh, but we constructed it.
            // Let's reconstruct or fetch. Since we are inside the try block but outside transaction closure, 
            // we need to pass the boleta number out or re-query.
            // Actually, let's just use the logic to get the latest one or pass it via reference if possible.
            // Simpler: Just re-query the last sale for this user/time or use the variable if we can extract it.
            // Better approach: Use a variable by reference in the closure.

            // Re-fetching for safety and simplicity in this context
            $venta = \App\Models\Venta::where('ven_usuario', $userId)->latest('ven_id')->first();

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada correctamente.',
                'boleta_numero' => $venta->ven_boleta
            ]);

        } catch (\Exception $e) {
            Log::error('Error en venta', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Error al procesar la venta: ' . $e->getMessage()], 500);
        }
    }
}
