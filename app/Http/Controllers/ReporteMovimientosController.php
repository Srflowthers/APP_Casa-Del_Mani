<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Ubicacion;
use Illuminate\Support\Facades\DB;

class ReporteMovimientosController extends Controller
{
    // Mostrar vista del reporte
    public function index(Request $request)
    {
        // Query base con relaciones
        $query = MovimientoInventario::with(['producto', 'ubicacion'])
            ->orderBy('mov_fecha', 'desc');

        //  Filtro por fecha desde
        if ($request->filled('fecha_desde')) {
            $query->whereDate('mov_fecha', '>=', $request->fecha_desde);
        }

        //  Filtro por fecha hasta
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('mov_fecha', '<=', $request->fecha_hasta);
        }

        //  Filtro por ubicación
        if ($request->filled('ubicacion_id')) {
            $query->where('mov_ubicacion_id', $request->ubicacion_id);
        }

        //  Filtro por tipo de movimiento
        if ($request->filled('tipo_movimiento')) {
            $query->where('mov_tipo', $request->tipo_movimiento);
        }

        //  Filtro por producto (opcional)
        if ($request->filled('producto_id')) {
            $query->where('mov_producto_id', $request->producto_id);
        }

        //  Buscador por Nombre o SKU
        if ($request->filled('search_producto')) {
            $search = $request->search_producto;
            $query->whereHas('producto', function($q) use ($search) {
                $q->where('prod_nombre', 'like', "%{$search}%")
                  ->orWhere('prod_sku', 'like', "%{$search}%");
            });
        }

        // Obtener movimientos paginados (50 por página)
        $movimientos = $query->paginate(50)->appends($request->all());

        // ====================================
        //  CALCULAR TOTALES PARA LOS CARDS
        // ====================================
        
        // Query base para totales (con los mismos filtros)
        $totalesQuery = MovimientoInventario::query();

        if ($request->filled('fecha_desde')) {
            $totalesQuery->whereDate('mov_fecha', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $totalesQuery->whereDate('mov_fecha', '<=', $request->fecha_hasta);
        }

        if ($request->filled('ubicacion_id')) {
            $totalesQuery->where('mov_ubicacion_id', $request->ubicacion_id);
        }

        if ($request->filled('producto_id')) {
            $totalesQuery->where('mov_producto_id', $request->producto_id);
        }

        if ($request->filled('search_producto')) {
            $search = $request->search_producto;
            $totalesQuery->whereHas('producto', function($q) use ($search) {
                $q->where('prod_nombre', 'like', "%{$search}%")
                  ->orWhere('prod_sku', 'like', "%{$search}%");
            });
        }

        // Contar por tipo
        $totalEntradas = (clone $totalesQuery)
            ->whereIn('mov_tipo', ['ENTRADA', 'AJUSTE_ENTRADA'])
            ->count();

        $totalSalidas = (clone $totalesQuery)
            ->whereIn('mov_tipo', ['SALIDA', 'AJUSTE_SALIDA'])
            ->count();

        $totalTraslados = (clone $totalesQuery)
            ->whereIn('mov_tipo', ['TRASLADO_ENTRADA', 'TRASLADO_SALIDA'])
            ->count();

        // ====================================
        //  CARGAR DATOS PARA FILTROS
        // ====================================
        
        // Ubicaciones activas
        $ubicaciones = Ubicacion::where('ubi_estado', true)
            ->orderBy('ubi_nombre')
            ->get();

        // Productos activos (opcional, si quieres filtrar por producto)
        $productos = Producto::where('prod_estado', 1)
            ->orderBy('prod_nombre')
            ->get();

        if ($request->ajax()) {
            return view('admin.reportes.partials.table', compact('movimientos'))->render();
        }

        return view('admin.reportes.movimientos', compact(
            'movimientos',
            'ubicaciones',
            'productos',
            'totalEntradas',
            'totalSalidas',
            'totalTraslados'
        ));
    }

    // ====================================
    // 📊 MÉTODO ADICIONAL: EXPORTAR A EXCEL
    // ====================================
    public function exportar(Request $request)
    {
        // Query con los mismos filtros
        $query = MovimientoInventario::with(['producto', 'ubicacion'])
            ->orderBy('mov_fecha', 'desc');

        if ($request->filled('fecha_desde')) {
            $query->whereDate('mov_fecha', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('mov_fecha', '<=', $request->fecha_hasta);
        }

        if ($request->filled('ubicacion_id')) {
            $query->where('mov_ubicacion_id', $request->ubicacion_id);
        }

        if ($request->filled('tipo_movimiento')) {
            $query->where('mov_tipo', $request->tipo_movimiento);
        }

        if ($request->filled('producto_id')) {
            $query->where('mov_producto_id', $request->producto_id);
        }

        if ($request->input('export') === 'pdf') {
            $movimientos = $query->get();
            $fechaInicio = $request->input('fecha_desde', now()->startOfMonth());
            $fechaFin = $request->input('fecha_hasta', now());
            return view('admin.reportes.movimientos_print', compact('movimientos', 'fechaInicio', 'fechaFin'));
        }

        $movimientos = $query->get();

        // Headers para descarga
        $filename = 'reporte_movimientos_' . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($movimientos) {
            $file = fopen('php://output', 'w');
            
            // BOM para UTF-8 (para que Excel abra bien los acentos)
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados
            fputcsv($file, [
                'ID',
                'Fecha',
                'Hora',
                'Producto',
                'SKU',
                'Ubicación',
                'Tipo Movimiento',
                'Cantidad'
            ], ';');

            // Datos
            foreach ($movimientos as $mov) {
                fputcsv($file, [
                    $mov->mov_id,
                    \Carbon\Carbon::parse($mov->mov_fecha)->format('d/m/Y'),
                    \Carbon\Carbon::parse($mov->mov_fecha)->format('H:i'),
                    $mov->producto->prod_nombre,
                    $mov->producto->prod_sku ?? 'N/A',
                    $mov->ubicacion->ubi_nombre,
                    $mov->mov_tipo,
                    $mov->mov_cantidad
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ====================================
    // 📊 MÉTODO ADICIONAL: RESUMEN ESTADÍSTICO
    // ====================================
    public function resumen(Request $request)
    {
        $fechaInicio = $request->input('fecha_desde', now()->startOfMonth());
        $fechaFin = $request->input('fecha_hasta', now());

        // Movimientos por tipo
        $movimientosPorTipo = MovimientoInventario::selectRaw('mov_tipo, COUNT(*) as total')
            ->whereDate('mov_fecha', '>=', $fechaInicio)
            ->whereDate('mov_fecha', '<=', $fechaFin)
            ->groupBy('mov_tipo')
            ->get();

        // Productos más movidos
        $productosMasMovidos = MovimientoInventario::with('producto')
            ->selectRaw('mov_producto_id, COUNT(*) as total_movimientos, SUM(ABS(mov_cantidad)) as total_cantidad')
            ->whereDate('mov_fecha', '>=', $fechaInicio)
            ->whereDate('mov_fecha', '<=', $fechaFin)
            ->groupBy('mov_producto_id')
            ->orderBy('total_movimientos', 'desc')
            ->limit(10)
            ->get();

        // Ubicaciones más activas
        $ubicacionesMasActivas = MovimientoInventario::with('ubicacion')
            ->selectRaw('mov_ubicacion_id, COUNT(*) as total_movimientos')
            ->whereDate('mov_fecha', '>=', $fechaInicio)
            ->whereDate('mov_fecha', '<=', $fechaFin)
            ->groupBy('mov_ubicacion_id')
            ->orderBy('total_movimientos', 'desc')
            ->limit(10)
            ->get();

        return view('admin.reportes.resumen', compact(
            'movimientosPorTipo',
            'productosMasMovidos',
            'ubicacionesMasActivas',
            'fechaInicio',
            'fechaFin'
        ));
    }
}