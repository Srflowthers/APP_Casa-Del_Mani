<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Helpers\RutHelper;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'rut',
        'email',
        'password',
        'usu_tipo',
        'usu_estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Mutator: limpia el RUT antes de guardar (solo números)
    public function setRutAttribute($value)
    {
        $this->attributes['rut'] = RutHelper::clean($value);
    }

    // Accesor: formatea el RUT para mostrar en vistas
    public function getRutFormateadoAttribute()
    {
        return $this->rut ? RutHelper::format($this->rut) : null;
    }

    public function tipo()
    {
        return $this->belongsTo(TipoUsuario::class, 'usu_tipo', 'tipo_id');
    }

    public function estado()
    {
        return $this->belongsTo(EstadoUsuario::class, 'usu_estado', 'estu_id');
    }
}