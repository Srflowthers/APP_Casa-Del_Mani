<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleTraslado extends Model
{
    use HasFactory;

    protected $primaryKey = 'det_id';

    protected $table = 'detalle_traslados';

    protected $fillable = [
        'det_traslado_id',
        'det_producto_id',
        'det_cantidad',
    ];

    /**
     * Define la relación "pertenece a" con Traslado.
     * Este detalle pertenece a un encabezado de traslado.
     */
    public function traslado()
    {
        return $this->belongsTo(Traslado::class, 'det_traslado_id', 'tras_id');
    }

    /**
     * Define la relación "pertenece a" con Producto.
     * Este detalle es de un producto específico.
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class, 'det_producto_id', 'prod_id');
    }
}