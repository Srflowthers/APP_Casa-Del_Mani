<?php

namespace App\View\Composers;

use Illuminate\View\View;
use App\Models\EstadoProducto;
use App\Models\Devolucion;
use App\Models\Categoria;
use App\Models\ListaPrecio;
use App\Models\Ubicacion;

class AdminViewComposer
{
    public function compose(View $view)
    {
        $view->with('estados', EstadoProducto::all());
        $view->with('devoluciones', Devolucion::all());
        $view->with('categorias', Categoria::with(['subcategorias' => function($q){
            $q->where('estado', true);
        }])->where('estado', true)->get());
        $view->with('listas', ListaPrecio::all());
        $view->with('ubicaciones', Ubicacion::where('ubi_estado', true)->get());
    }
}
