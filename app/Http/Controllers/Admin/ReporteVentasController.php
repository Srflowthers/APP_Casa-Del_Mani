<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Venta;
use App\Models\DetalleVenta;
use App\Models\Ubicacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReporteVentasController extends Controller
{
    public function index(Request $request)
    {
        // Filters
        $fechaInicio = $request->input('fecha_desde', now()->startOfMonth()->format('Y-m-d'));
        $fechaFin = $request->input('fecha_hasta', now()->endOfDay()->format('Y-m-d'));
        $ubicacionId = $request->input('ubicacion_id');
        $userId = $request->input('user_id');

        $search = $request->input('search');
        $export = $request->input('export');

        // Base Query for Details
        $query = DetalleVenta::with(['venta.usuario', 'venta.ubicacion', 'producto', 'oferta'])
            ->join('ventas', 'detalle_ventas.dev_venta', '=', 'ventas.ven_id')
            ->join('productos', 'detalle_ventas.dev_producto', '=', 'productos.prod_id')
            ->select('detalle_ventas.*'); // Select only detail columns to avoid collisions

        // Apply Filters
        $query->whereDate('ventas.ven_fecha', '>=', $fechaInicio)
              ->whereDate('ventas.ven_fecha', '<=', $fechaFin);

        if ($ubicacionId) {
            $query->where('ventas.ven_ubicacion', $ubicacionId);
        }
        if ($userId) {
            $query->where('ventas.ven_usuario', $userId);
        }

        // Search Filter (Boleta or Product)
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('ventas.ven_boleta', 'like', "%{$search}%")
                  ->orWhere('productos.prod_nombre', 'like', "%{$search}%");
            });
        }

        // Handle Export
        if ($export === 'excel') {
            $filename = "reporte_ventas_{$fechaInicio}_{$fechaFin}.csv";
            $headers = [
                "Content-type" => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma" => "no-cache",
                "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
                "Expires" => "0"
            ];

            $columns = ['Fecha', 'Hora', 'Boleta', 'Tienda', 'RUT Vendedor', 'Producto', 'Costo Unit.', 'Precio Venta', 'Precio Neto', 'IVA', 'Cantidad', 'Total', 'Utilidad', 'Estado'];

            $callback = function() use ($query, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);

                $totalIvaAcumulado = 0;

                $query->chunk(100, function($rows) use ($file, &$totalIvaAcumulado) {
                    foreach ($rows as $row) {
                        $costo = $row->producto->prod_costo_estimado ?? 0;
                        $precio = $row->dev_precio_unitario;
                        
                        // Cálculos de IVA (Basado en el TOTAL de la fila, no unitario)
                        $totalRow = $precio * $row->dev_cantidad;
                        $netoRow = round($totalRow / 1.19);
                        $ivaRow = $totalRow - $netoRow;
                        
                        // Acumular IVA total
                        $totalIvaAcumulado += $ivaRow;

                        $utilidad = ($precio - $costo) * $row->dev_cantidad;
                        $estado = ($row->dev_descuento_porcentaje > 0) ? "Oferta {$row->dev_descuento_porcentaje}%" : 'Normal';

                        fputcsv($file, [
                            $row->venta->ven_fecha->format('d/m/Y'),
                            $row->venta->ven_fecha->format('H:i'),
                            $row->venta->ven_boleta ?? '---',
                            $row->venta->ubicacion->ubi_nombre,
                            $row->venta->usuario->rut_formateado ?? $row->venta->usuario->rut,
                            $row->producto->prod_nombre,
                            $costo,
                            $precio,
                            $netoRow,  // Neto del TOTAL
                            $ivaRow,   // IVA del TOTAL
                            $row->dev_cantidad,
                            $totalRow,
                            $utilidad,
                            $estado
                        ]);
                    }
                });

                // Fila de resumen final
                fputcsv($file, []); // Espacio
                fputcsv($file, ['', '', '', '', '', '', '', '', 'TOTAL IVA A PAGAR:', $totalIvaAcumulado, '', '', '', '']);

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        if ($export === 'pdf') {
            $detalles = $query->orderBy('ventas.ven_fecha', 'desc')->get(); // Get all for PDF
            return view('admin.reportes.ventas_print', compact('detalles', 'fechaInicio', 'fechaFin'));
        }

        // Pagination for Web View
        $detalles = $query->orderBy('ventas.ven_fecha', 'desc')->paginate(50);

        // Statistics (Re-calculated with search filter if needed, but usually stats apply to the broad filter)
        // For simplicity, we keep stats based on main filters (Date, Location, User) to show "Global Context"
        // OR we can apply search to stats too. Let's apply search to stats for consistency.
        
        // 1. Total Sales (Revenue)
        $statsQuery = Venta::query()
            ->join('detalle_ventas', 'ventas.ven_id', '=', 'detalle_ventas.dev_venta')
            ->join('productos', 'detalle_ventas.dev_producto', '=', 'productos.prod_id')
            ->whereDate('ven_fecha', '>=', $fechaInicio)
            ->whereDate('ven_fecha', '<=', $fechaFin);

        if ($ubicacionId) $statsQuery->where('ven_ubicacion', $ubicacionId);
        if ($userId) $statsQuery->where('ven_usuario', $userId);
        if ($search) {
            $statsQuery->where(function($q) use ($search) {
                $q->where('ventas.ven_boleta', 'like', "%{$search}%")
                  ->orWhere('productos.prod_nombre', 'like', "%{$search}%");
            });
        }

        // We need to be careful with sums because joining details might duplicate sale totals if we sum ven_total directly
        // So we sum detail amounts
        $totalVentas = $statsQuery->sum(DB::raw('detalle_ventas.dev_cantidad * detalle_ventas.dev_precio_unitario'));

        // 2. Total Cost & Profit
        // We can reuse the statsQuery logic but we need to clone it or rebuild it slightly
        // Let's use the same logic as before but with the search filter applied
        $profitQuery = DB::table('detalle_ventas')
            ->join('ventas', 'detalle_ventas.dev_venta', '=', 'ventas.ven_id')
            ->join('productos', 'detalle_ventas.dev_producto', '=', 'productos.prod_id')
            ->whereDate('ventas.ven_fecha', '>=', $fechaInicio)
            ->whereDate('ventas.ven_fecha', '<=', $fechaFin);

        if ($ubicacionId) $profitQuery->where('ventas.ven_ubicacion', $ubicacionId);
        if ($userId) $profitQuery->where('ventas.ven_usuario', $userId);
        if ($search) {
            $profitQuery->where(function($q) use ($search) {
                $q->where('ventas.ven_boleta', 'like', "%{$search}%")
                  ->orWhere('productos.prod_nombre', 'like', "%{$search}%");
            });
        }

        $stats = $profitQuery->selectRaw('
                SUM(detalle_ventas.dev_cantidad * detalle_ventas.dev_precio_unitario) as total_revenue,
                SUM(detalle_ventas.dev_cantidad * COALESCE(productos.prod_costo_estimado, 0)) as total_cost
            ')->first();

        $totalIngresos = $stats->total_revenue ?? 0;
        $totalCosto = $stats->total_cost ?? 0;
        $totalUtilidad = $totalIngresos - $totalCosto;

        // 3. Top Seller (This is tricky with product search, so maybe we skip search filter for top seller or apply it?
        // If I search for "Coke", Top Seller should be the one who sold most Coke. So yes, apply filters.)
        $topSellerQuery = Venta::select('ven_usuario', DB::raw('SUM(detalle_ventas.dev_cantidad * detalle_ventas.dev_precio_unitario) as total'))
            ->join('detalle_ventas', 'ventas.ven_id', '=', 'detalle_ventas.dev_venta')
            ->join('productos', 'detalle_ventas.dev_producto', '=', 'productos.prod_id')
            ->whereDate('ven_fecha', '>=', $fechaInicio)
            ->whereDate('ven_fecha', '<=', $fechaFin);

        if ($ubicacionId) $topSellerQuery->where('ven_ubicacion', $ubicacionId);
        if ($userId) $topSellerQuery->where('ven_usuario', $userId);
        if ($search) {
            $topSellerQuery->where(function($q) use ($search) {
                $q->where('ventas.ven_boleta', 'like', "%{$search}%")
                  ->orWhere('productos.prod_nombre', 'like', "%{$search}%");
            });
        }

        $topVendedor = $topSellerQuery->groupBy('ven_usuario')
            ->orderByDesc('total')
            ->with('usuario')
            ->first();

        // Load lists for filters
        $ubicaciones = Ubicacion::where('ubi_estado', true)->get();
        $vendedores = User::where('usu_tipo', '!=', 0)->with('tipo')->get();

        return view('admin.reportes.ventas', compact(
            'detalles', 
            'totalVentas', 
            'totalUtilidad', 
            'topVendedor',
            'ubicaciones',
            'vendedores',
            'fechaInicio',
            'fechaFin',
            'search'
        ));
    }
}
