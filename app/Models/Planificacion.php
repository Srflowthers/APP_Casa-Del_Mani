<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Planificacion extends Model
{
    use HasFactory;

    protected $table = 'planificaciones';
    protected $primaryKey = 'plan_id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;


    protected $fillable = [
        'plan_nombre',
        'plan_fecha_inicial',
        'plan_fecha_final',
        'plan_descripcion',
    ];
}
