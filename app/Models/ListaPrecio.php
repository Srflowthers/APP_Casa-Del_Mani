<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ListaPrecio extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lista_precio';
    protected $primaryKey = 'listap_id';
    public $timestamps = true;

    protected $fillable = [
        'listap_nombre',
        'listap_porcentaje',
        'listap_fecha_inicio',
        'listap_fecha_final',
        'listap_procesado'
    ];

    /**
     * Relación muchos a muchos con productos usando la tabla pivote.
     */
    public function productos()
    {
        return $this->belongsToMany(
            Producto::class,
            'detalle_lista_precio',   // tabla pivote
            'delis_lista_precio',     // FK hacia lista_precio
            'delis_producto'          // FK hacia productos
        )->withPivot('delis_precio_original_historico'); // acceso al precio histórico
    }
}