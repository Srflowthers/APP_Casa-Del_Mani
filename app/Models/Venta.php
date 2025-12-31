<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    protected $table = 'ventas';
    protected $primaryKey = 'ven_id';
    
    // Laravel manages timestamps by default (created_at, updated_at). 
    // If you want to map 'ven_fecha' to created_at or manage it manually:
    public $timestamps = true; 

    protected $fillable = [
        'ven_usuario',
        'ven_ubicacion',
        'ven_fecha',
        'ven_total',
        'ven_canal',
        'ven_boleta',
    ];

    protected $casts = [
        'ven_fecha' => 'datetime',
    ];

    public function detalles()
    {
        return $this->hasMany(DetalleVenta::class, 'dev_venta', 'ven_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'ven_usuario', 'id');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ven_ubicacion', 'ubi_id');
    }

    public function canal()
    {
        return $this->belongsTo(CanalVenta::class, 'ven_canal', 'canalv_id');
    }
}
