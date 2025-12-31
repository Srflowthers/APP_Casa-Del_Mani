<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Subcategoria;
use App\Models\Categoria;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ListaPrecioController extends Controller
{
    /**
     * (R) READ - Muestra el dashboard de ofertas
     */
    public function vistaOfertas(Request $request)
    {
        $hoy = Carbon::now('America/Santiago');

        // Consultas de ofertas
        $activas = ListaPrecio::with('productos')
            ->where('listap_fecha_inicio', '<=', $hoy)
            ->where('listap_fecha_final', '>=', $hoy)
            ->get();
        
        $programadas = ListaPrecio::with('productos')
            ->where('listap_fecha_inicio', '>', $hoy)
            ->get();

        $vencidas = ListaPrecio::with('productos')
            ->where('listap_fecha_final', '<', $hoy)
            ->get();
        
        // Cargar subcategorías CON su categoría padre (relación)
        $subcategorias = Subcategoria::with('categoria')
            ->where('estado', 1)
            ->orderBy('subcat_nombre')
            ->get();

        // Cargar productos con subcategoría
        $productos = Producto::with('subcategoria')
            ->orderBy('prod_nombre')
            ->get();

        return view('admin.listaoferta.dashboard', compact(
            'activas', 
            'programadas', 
            'vencidas', 
            'productos',
            'subcategorias'
        ));
    }


    // ... (El resto de tus métodos: store, update, destroy, etc.) ...

    /**
     * (C) CREATE - Guarda la nueva lista de precios (oferta)
     * Ahora una "oferta" es una lista que CONTIENE productos.
     */
    public function store(Request $request)
    {
        $request->validate([
            'listap_nombre' => 'required|string|max:100',
            'listap_porcentaje' => 'required|numeric|min:0|max:100',
            'listap_fecha_inicio' => 'required|date',
            'listap_fecha_final' => 'required|date|after_or_equal:listap_fecha_inicio',
            'productos_seleccionados' => 'required|array|min:1', // Esperamos un array
            'productos_seleccionados.*' => 'exists:productos,prod_id', // Validar cada ID
        ]);

        DB::beginTransaction();
        try {
            // 1. Creamos la "Lista de Precio" (la oferta)
            $listaPrecio = ListaPrecio::create([
                'listap_nombre' => $request->listap_nombre,
                'listap_porcentaje' => $request->listap_porcentaje,
                'listap_fecha_inicio' => $request->listap_fecha_inicio,
                'listap_fecha_final' => $request->listap_fecha_final,
            ]);

            // 2. Preparamos los datos para la tabla pivote
            $producto_ids = $request->productos_seleccionados;
            $productos = Producto::find($producto_ids);
            
            $pivotData = [];
            foreach ($productos as $producto) {
                // Guardamos el precio actual del producto como el histórico
                $pivotData[$producto->prod_id] = [
                    'delis_precio_original_historico' => $producto->prod_precio
                ];
            }

            // 3. Adjuntamos los productos a la lista con sus precios históricos
            $listaPrecio->productos()->sync($pivotData);

            DB::commit();

            // 4. (Opcional) Re-calcular precios de inmediato
            // Es mejor dejar que el scheduler lo haga,
            // pero si quieres aplicarlo ya, puedes llamar al método.
            // $this->aplicarOfertas(); 

            return redirect()->route('admin.listaoferta.index')
                             ->with('success', 'Oferta registrada y productos asociados.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al crear la oferta: ' . $e->getMessage());
        }
    }

    /**
     * (U) UPDATE (Paso 1) - Muestra formulario de edición
     */
    public function edit(ListaPrecio $oferta) // Laravel hace el FindOrFail
    {
        // Cargamos los productos que YA están en esta lista
        $oferta->load('productos');
        
        // Obtenemos la lista completa de productos para el selector
        $productos = Producto::orderBy('prod_nombre')->get();

        return view('admin.listaoferta.edit', compact('oferta', 'productos'));
    }

    /**
     * (U) UPDATE (Paso 2) - Procesa la edición
     */
    public function update(Request $request, ListaPrecio $oferta)
    {
        $request->validate([
            'listap_nombre' => 'required|string|max:100',
            'listap_porcentaje' => 'required|numeric|min:0|max:100',
            'listap_fecha_inicio' => 'required|date',
            'listap_fecha_final' => 'required|date|after_or_equal:listap_fecha_inicio',
            'productos_seleccionados' => 'required|array|min:1',
            'productos_seleccionados.*' => 'exists:productos,prod_id',
        ]);

        DB::beginTransaction();
        try {
            // 1. Actualizamos los datos de la Lista de Precio
            $oferta->update([
                'listap_nombre' => $request->listap_nombre,
                'listap_porcentaje' => $request->listap_porcentaje,
                'listap_fecha_inicio' => $request->listap_fecha_inicio,
                'listap_fecha_final' => $request->listap_fecha_final,
            ]);

            // 2. Preparamos los nuevos datos pivote
            $producto_ids = $request->productos_seleccionados;
            $productosNuevos = Producto::find($producto_ids);
            
            // Obtenemos los productos que YA estaban para no sobrescribir su precio histórico
            $productosActuales = $oferta->productos->keyBy('prod_id');
            
            $pivotData = [];
            foreach ($productosNuevos as $producto) {
                if ($productosActuales->has($producto->prod_id)) {
                    // Si el producto ya estaba, MANTENEMOS su precio histórico original
                    $pivotData[$producto->prod_id] = [
                       'delis_precio_original_historico' => $productosActuales[$producto->prod_id]->pivot->delis_precio_original_historico
                    ];
                } else {
                    // Si es un producto nuevo, guardamos su precio actual como histórico
                    $pivotData[$producto->prod_id] = [
                       'delis_precio_original_historico' => $producto->prod_precio
                    ];
                }
            }

            // 3. Sincronizamos:
            // - Borra los productos desmarcados.
            // - Actualiza los que quedan (con su precio histórico).
            // - Agrega los nuevos (con su nuevo precio histórico).
            $oferta->productos()->sync($pivotData);

            DB::commit();
            
            // $this->aplicarOfertas(); // Opcional: re-calcular de inmediato

            return redirect()->route('admin.listaoferta.index')
                             ->with('success', 'Oferta actualizada correctamente.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al actualizar la oferta: ' . $e->getMessage());
        }
    }

    /**
     * (D) DELETE - Elimina la lista de precios y sus detalles
     */
    public function destroy(ListaPrecio $oferta)
    {
        // 1. Obtenemos los productos afectados ANTES de borrar la lista
        // Usamos ->get() para tener una colección independiente
        $productosAfectados = $oferta->productos()->get();

        // 2. Eliminamos la lista de precios.
        // La migración con onDelete('cascade') borrará los registros
        // en 'detalle_lista_precio' automáticamente.
        $oferta->delete();

        // 3. Lógica de restauración
        // Por cada producto que estaba en la lista, verificamos si
        // debe volver a su precio original o si tiene OTRA oferta activa.
        $hoy = Carbon::now('America/Santiago');
        
        foreach ($productosAfectados as $producto) {
            // Buscamos la oferta activa MÁS BARATA que le quede
            $mejorOfertaRestante = $this->obtenerMejorOfertaActiva($producto, $hoy);

            if ($mejorOfertaRestante) {
                // Tiene otra oferta: calculamos y aplicamos ese precio
                $precioCalculado = $this->calcularPrecioOferta(
                    $mejorOfertaRestante->pivot->delis_precio_original_historico,
                    $mejorOfertaRestante->listap_porcentaje
                );
                $producto->update(['prod_precio' => $precioCalculado]);

            } else {
                // No le quedan ofertas activas. Restauramos su precio original.
                // ¿Cuál original? El de la primera oferta que se le creó.
                $precioOriginal = $this->obtenerPrecioOriginalHistorico($producto);
                if ($precioOriginal !== null) {
                    $producto->update(['prod_precio' => $precioOriginal]);
                }
            }
        }

        return redirect()->route('admin.listaoferta.index')
                         ->with('success', 'Oferta eliminada. Precios de productos recalculados.');
    }


    // --- MÉTODOS DEL SCHEDULER (Lógica Automática) ---
    // Esta es la lógica más compleja, ahora debe manejar M2M

    /**
     * Tarea programada: Aplica el precio de la oferta MÁS BAJA
     * a todos los productos que tengan una oferta activa.
     */
    public function aplicarOfertas()
    {
        $hoy = Carbon::now('America/Santiago');
        $contador = 0;
        
        // Obtenemos todos los productos que están en AL MENOS UNA oferta activa
        $productosConOfertas = Producto::whereHas('listasPrecio', function ($query) use ($hoy) {
            $query->where('listap_fecha_inicio', '<=', $hoy)
                  ->where('listap_fecha_final', '>=', $hoy);
        })->get();

        foreach ($productosConOfertas as $producto) {
            // Buscamos la mejor oferta (precio final más bajo)
            $mejorOferta = $this->obtenerMejorOfertaActiva($producto, $hoy);
            
            if ($mejorOferta) {
                $precioFinalCalculado = $this->calcularPrecioOferta(
                    $mejorOferta->pivot->delis_precio_original_historico,
                    $mejorOferta->listap_porcentaje
                );
                
                // Aplicamos solo si el precio es diferente, para ahorrar queries
                if ($producto->prod_precio != $precioFinalCalculado) {
                    $producto->update(['prod_precio' => $precioFinalCalculado]);
                    $contador++;
                }
            }
        }
        
        Log::info('Scheduler: aplicarOfertas ejecutado. ' . $contador . ' productos actualizados a precio de oferta.');
    }

    /**
     * Tarea programada: Restaura el precio original de productos
     * cuyas ofertas han vencido (y no tienen otras ofertas activas).
     */
   /**
     * Tarea programada: Restaura el precio original de productos
     * cuyas ofertas han vencido (y no tienen otras ofertas activas).
     *
     * ESTA VERSIÓN UTILIZA EL FLAG 'listap_procesado'
     */
    public function restaurarPrecios()
    {
        $hoy = Carbon::now('America/Santiago');
        $contadorProductos = 0;

        // 1. Encontrar todas las listas de precios (ofertas) que han VENCIDO
        //    y que NO HEMOS PROCESADO TODAVÍA.
        $ofertasVencidasSinProcesar = ListaPrecio::where('listap_fecha_final', '<', $hoy)
            ->where('listap_procesado', false)
            ->with('productos') // Cargar los productos asociados
            ->get();

        if ($ofertasVencidasSinProcesar->isEmpty()) {
            // No hay nada que hacer, salimos temprano.
            Log::info('Scheduler: restaurarPrecios ejecutado. No hay ofertas vencidas nuevas para procesar.');
            return;
        }

        // 2. Obtener un array ÚNICO de todos los productos afectados por ESTAS ofertas.
        //    Usamos flatMap y unique para evitar procesar el mismo producto 
        //    varias veces si estaba en dos ofertas que vencieron al mismo tiempo.
        $productosAfectados = $ofertasVencidasSinProcesar
            ->flatMap(function ($lista) {
                return $lista->productos;
            })
            ->unique('prod_id');

        // 3. Procesar cada producto afectado
        foreach ($productosAfectados as $producto) {
            
            // 4. VERIFICAR: ¿Este producto tiene OTRA oferta que AÚN esté ACTIVA?
            $mejorOfertaRestante = $this->obtenerMejorOfertaActiva($producto, $hoy);

            if ($mejorOfertaRestante) {
                // SÍ TIENE OTRA OFERTA ACTIVA.
                // No restauramos el precio original. 
                // Simplemente dejamos que la función aplicarOfertas() maneje esto.
                // (Opcional: podrías re-aplicar el precio de la oferta restante aquí
                // por seguridad, pero aplicarOfertas() ya debería hacerlo).
                
                Log::info("Scheduler: Producto {$producto->prod_id} no se restaura, tiene otra oferta activa: {$mejorOfertaRestante->listap_nombre}");

            } else {
                // NO TIENE OTRAS OFERTAS ACTIVAS.
                // Ahora sí, restauramos su precio original histórico.
                $precioOriginal = $this->obtenerPrecioOriginalHistorico($producto);
                
                if ($precioOriginal !== null && $producto->prod_precio != $precioOriginal) {
                    $producto->update(['prod_precio' => $precioOriginal]);
                    $contadorProductos++;
                }
            }
        }
        
        // 5. MARCAR todas las ofertas que acabamos de procesar como "procesadas".
        // ¡Esto es lo MÁS IMPORTANTE!
        $idsOfertasProcesadas = $ofertasVencidasSinProcesar->pluck('listap_id');
        ListaPrecio::whereIn('listap_id', $idsOfertasProcesadas)->update(['listap_procesado' => true]);

        Log::info('Scheduler: restaurarPrecios ejecutado. ' . $contadorProductos . ' precios de productos restaurados. ' . $idsOfertasProcesadas->count() . ' ofertas vencidas marcadas como procesadas.');
    }


    // --- HELPERS PRIVADOS (Lógica Interna) ---

    /**
     * Busca la mejor oferta activa (precio final más bajo) para un producto.
     */
    private function obtenerMejorOfertaActiva(Producto $producto, Carbon $fecha)
    {
        $ofertasActivas = $producto->listasPrecio()
            ->where('listap_fecha_inicio', '<=', $fecha)
            ->where('listap_fecha_final', '>=', $fecha)
            ->get();

        if ($ofertasActivas->isEmpty()) {
            return null;
        }

        // Calculamos el precio de cada oferta y encontramos la más baja
        $mejorOferta = null;
        $precioMasBajo = PHP_FLOAT_MAX;

        foreach ($ofertasActivas as $oferta) {
            $precioCalculado = $this->calcularPrecioOferta(
                $oferta->pivot->delis_precio_original_historico,
                $oferta->listap_porcentaje
            );
            
            if ($precioCalculado < $precioMasBajo) {
                $precioMasBajo = $precioCalculado;
                $mejorOferta = $oferta;
            }
        }
        
        return $mejorOferta;
    }

    /**
     * Obtiene el precio original "verdadero" (el guardado en la primera
     * oferta a la que se asoció el producto).
     */
    private function obtenerPrecioOriginalHistorico(Producto $producto)
    {
        // Asumimos que la lista con el ID más bajo es la primera
        $detalleMasAntiguo = DB::table('detalle_lista_precio')
            ->where('delis_producto', $producto->prod_id)
            ->orderBy('delis_lista_precio', 'asc') 
            ->first();

        return $detalleMasAntiguo ? $detalleMasAntiguo->delis_precio_original_historico : null;
    }

    /**
     * Calcula el precio final basado en un original y un porcentaje.
     */
    private function calcularPrecioOferta($precioOriginal, $porcentaje)
    {
        $descuento = $precioOriginal * ($porcentaje / 100);
        return round($precioOriginal - $descuento, 2); // Redondeo a 2 decimales
    }
}