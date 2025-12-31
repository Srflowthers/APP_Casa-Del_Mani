<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EstadoProducto extends Model
{
    use HasFactory;

    protected $table = 'estado_producto';
    protected $primaryKey = 'epro_id';
    public $incrementing = true; // porque es ID autoincremental
    protected $keyType = 'int';

    protected $fillable = ['epro_nombre'];

    // Relación inversa
    public function productos()
    {
        return $this->hasMany(Producto::class, 'prod_estado', 'epro_id');
    }
}
