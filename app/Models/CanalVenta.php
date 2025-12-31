<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CanalVenta extends Model
{
    protected $table = 'canal_ventas';
    protected $primaryKey = 'canalv_id';
    public $timestamps = false;

    protected $fillable = [
        'canalv_nombre',
    ];
}
