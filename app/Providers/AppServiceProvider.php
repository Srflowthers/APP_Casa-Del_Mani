<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Inventario;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Compartir datos con las vistas de productos (admin)
        View::composer(
            ['admin.productos.dashboard', 'admin.productos.create'], 
            \App\View\Composers\AdminViewComposer::class
        );

        // Compartir Alertas de Stock con la navegación
        View::composer('layouts.navigation', function ($view) {
            $stockAlerts = [];
            if (Auth::check()) {
                // Solo mostrar alertas a Admin (1) y Trabajador (2)
                if (in_array(Auth::user()->usu_tipo, [1, 2])) {
                    $stockAlerts = Inventario::with(['producto', 'ubicacion'])
                        ->whereColumn('inv_cantidad', '<=', 'inv_stock_minimo')
                        ->where('inv_stock_minimo', '>', 0) // Solo si hay un umbral definido
                        ->get();
                }
            }
            $view->with('stockAlerts', $stockAlerts);
        });
    }
}
