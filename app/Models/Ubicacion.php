<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ubicacion extends Model
{
    use HasFactory;

    /**
     * La tabla asociada con el modelo.
     */
    protected $table = 'ubicaciones';

    /**
     * La llave primaria asociada con la tabla.
     */
    protected $primaryKey = 'ubi_id';

    /**
     * Indica si el modelo debe tener timestamps.
     *
     * @var bool
     */
    public $timestamps = false; // <-- ¡AÑADE ESTA LÍNEA!

    /**
     * Los atributos que se pueden asignar masivamente.
     */
    protected $fillable = [
        'ubi_nombre',
        'ubi_direccion',
        'ubi_tipo',
        'ubi_estado',
    ];

    // ... (tus relaciones) ...

    // ... (Aquí van tus relaciones) ...
    /**
     * Define la relación "uno a muchos" con Inventario.
     * Una ubicación tiene muchas líneas de inventario.
     */
    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'inv_ubicacion_id', 'ubi_id');
    }

    /**
     * Define la relación "uno a muchos" con MovimientoInventario.
     * En una ubicación ocurren muchos movimientos.
     */
    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class, 'mov_ubicacion_id', 'ubi_id');
    }

    /**
     * Define la relación "uno a muchos" para traslados originados aquí.
     */
    public function trasladosOrigen()
    {
        return $this->hasMany(Traslado::class, 'tras_ubicacion_origen_id', 'ubi_id');
    }

    /**
     * Define la relación "uno a muchos" para traslados que llegan aquí.
     */
    public function trasladosDestino()
    {
        return $this->hasMany(Traslado::class, 'tras_ubicacion_destino_id', 'ubi_id');
    }
}