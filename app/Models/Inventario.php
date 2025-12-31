<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    use HasFactory;

    protected $primaryKey = 'inv_id';

    /**
     * La tabla asociada con el modelo.
     *
     * @var string
     */
    protected $table = 'inventarios'; // Especifica el nombre de la tabla

    protected $fillable = [
        'inv_producto_id',
        'inv_ubicacion_id',
        'inv_variante', // Variante/Sabor/Tipo
        'inv_cantidad',
        'inv_stock_minimo', // Agregué esto basado en tu migración corregida
    ];

    /**
     * Define la relación "pertenece a" con Ubicacion.
     * Esta línea de inventario pertenece a una ubicación.
     */
    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'inv_ubicacion_id', 'ubi_id');
    }

    /**
     * Define la relación "pertenece a" con Producto.
     * Esta línea de inventario pertenece a un producto.
     */
    public function producto()
    {
        // Asume que tu modelo se llama Producto y la PK es prod_id
        return $this->belongsTo(Producto::class, 'inv_producto_id', 'prod_id');
    }

    public function inventarios()
    {
        // Esta es la relación que te faltaba:
        // Un Producto "tiene muchos" Inventarios.
        return $this->hasMany(Inventario::class, 'inv_producto_id', 'prod_id');
    }
}