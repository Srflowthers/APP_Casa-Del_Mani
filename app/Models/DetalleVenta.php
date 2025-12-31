<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleVenta extends Model
{
    protected $table = 'detalle_ventas';
    protected $primaryKey = 'dev_id';
    public $timestamps = false;

    protected $fillable = [
        'dev_venta',
        'dev_producto',
        'dev_cantidad',
        'dev_precio_unitario',
        'dev_oferta_id',
        'dev_descuento_porcentaje',
        'dev_variante',
    ];

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'dev_venta', 'ven_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'dev_producto', 'prod_id');
    }

    public function oferta()
    {
        return $this->belongsTo(ListaPrecio::class, 'dev_oferta_id', 'listap_id');
    }
}
