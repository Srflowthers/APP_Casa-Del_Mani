<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleListaPrecio extends Model
{
    use HasFactory;

    protected $table = 'detalle_lista_precio';
    public $incrementing = false; // PK compuesta
    public $timestamps = false;

    protected $primaryKey = ['delis_lista_precio', 'delis_producto']; // PK compuesta

    protected $fillable = [
        'delis_lista_precio',
        'delis_producto',
        'delis_precio_original_historico',
    ];

    public function listaPrecio()
    {
        return $this->belongsTo(ListaPrecio::class, 'delis_lista_precio', 'listap_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'delis_producto', 'prod_id');
    }
}
