<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Inventario; // 🚀 ¡ASEGÚRATE DE IMPORTAR ESTE!

class Producto extends Model
{
    use HasFactory;

    /**
     * La tabla asociada con el modelo.
     */
    protected $table = 'productos'; // (Asegúrate que este sea el nombre de tu tabla)

    /**
     * La llave primaria asociada con la tabla.
     */
    protected $primaryKey = 'prod_id';

    /**
     * Indica si el modelo debe tener timestamps.
     * (Tu seeder no los incluía, pon 'false' si tu migración no tiene timestamps)
     */
    public $timestamps = true; // O 'false' si no tienes created_at/updated_at

    /**
     * Los atributos que se pueden asignar masivamente.
     */
    protected $fillable = [
        'prod_sku',
        'prod_nombre',
        'prod_precio',
        'prod_costo_estimado',
        'prod_subcategoria',
        'prod_estado',
        'prod_devolucion',
    ];

    // ======================================================
    // 🚀 LA FUNCIÓN QUE TE FALTA VA AQUÍ
    // ======================================================

    /**
     * Define la relación "uno a muchos" con Inventario.
     * Un producto tiene muchas líneas de inventario (una por ubicación).
     */
    public function inventarios()
    {
        // Un Producto "tiene muchos" Inventarios.
        // FK: inv_producto_id (en Inventario)
        // PK: prod_id (en Producto)
        return $this->hasMany(Inventario::class, 'inv_producto_id', 'prod_id');
    }

    // ======================================================
    // TUS OTRAS RELACIONES (Basadas en tu controlador)
    // ======================================================

    /**
     * Relación con EstadoProducto.
     */
    public function estado()
    {
        // Asume que tu FK en 'productos' es 'prod_estado'
        // y la PK en 'estado_producto' es 'epro_id'
        return $this->belongsTo(EstadoProducto::class, 'prod_estado', 'epro_id');
    }

    /**
     * Relación con Devolucion.
     */
    public function devolucion()
    {
        // Asume que tu FK en 'productos' es 'prod_devolucion'
        // y la PK en 'devolucion' es 'devo_id'
        return $this->belongsTo(Devolucion::class, 'prod_devolucion', 'devo_id');
    }

    /**
     * Relación con Subcategoria.
     */
    public function subcategoria()
    {
        // Asume que tu FK en 'productos' es 'prod_subcategoria'
        // y la PK en 'subcategorias' es 'subcat_id'
        return $this->belongsTo(Subcategoria::class, 'prod_subcategoria', 'subcat_id');
    }

    /**
 * Relación Many-to-Many con ListaPrecio (ofertas).
 */
    public function listasPrecio()
    {
    return $this->belongsToMany(
        \App\Models\ListaPrecio::class,    // Modelo relacionado
        'detalle_lista_precio',             // Tabla pivote
        'delis_producto',                   // FK de Producto en la tabla pivote
        'delis_lista_precio'                // FK de ListaPrecio en la tabla pivote
    )->withPivot('delis_precio_original_historico'); // Campo extra del pivote
    }

}