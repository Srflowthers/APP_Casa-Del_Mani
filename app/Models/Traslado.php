<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Traslado extends Model
{
    use HasFactory;

    protected $primaryKey = 'tras_id';

    protected $table = 'traslados';

    protected $fillable = [
        'tras_ubicacion_origen_id',
        'tras_ubicacion_destino_id',
        'tras_fecha',
        'tras_estado',
    ];

    /**
     * Define la relación "pertenece a" con la Ubicacion de Origen.
     */
    public function origen()
    {
        return $this->belongsTo(Ubicacion::class, 'tras_ubicacion_origen_id', 'ubi_id');
    }

    /**
     * Define la relación "pertenece a" con la Ubicacion de Destino.
     */
    public function destino()
    {
        return $this->belongsTo(Ubicacion::class, 'tras_ubicacion_destino_id', 'ubi_id');
    }

    /**
     * Define la relación "uno a muchos" con DetalleTraslado.
     * Un traslado tiene muchos productos (detalles).
     */
    public function detalles()
    {
        return $this->hasMany(DetalleTraslado::class, 'det_traslado_id', 'tras_id');
    }
}