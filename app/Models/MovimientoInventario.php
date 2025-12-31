<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    use HasFactory;

    protected $primaryKey = 'mov_id';

    protected $table = 'movimiento_inventarios';

    // Le decimos a Eloquent que maneje 'mov_fecha' como una fecha
    protected $dates = ['mov_fecha'];

    protected $fillable = [
        'mov_producto_id',
        'mov_ubicacion_id',
        'mov_variante',
        'mov_fecha',
        'mov_tipo',
        'mov_cantidad',
        'mov_referencia_id',
    ];

    /**
     * Define la relación "pertenece a" con Producto.
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'mov_producto_id', 'prod_id');
    }

    /**
     * Define la relación "pertenece a" con Ubicacion.
     */
    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'mov_ubicacion_id', 'ubi_id');
    }
}