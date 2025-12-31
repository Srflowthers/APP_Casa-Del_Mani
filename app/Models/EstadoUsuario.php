<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoUsuario extends Model
{
    protected $table = 'estado_usuario';
    protected $primaryKey = 'estu_id';
    public $incrementing = true; // o false si tu PK no es autoincrement
    protected $keyType = 'int'; // o 'string' si es varchar
    public $timestamps = false;

    protected $fillable = ['estu_nombre'];
}
