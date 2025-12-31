<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoUsuario extends Model
{
    protected $table = 'tipo_usuario';
    protected $primaryKey = 'tipo_id';
    public $incrementing = true; // o false si tu PK no es autoincrement
    protected $keyType = 'int'; // o 'string' si es varchar
    public $timestamps = false;

    protected $fillable = ['tipo_nombre', 'tipo_descripcion'];
}
