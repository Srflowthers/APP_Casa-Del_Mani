<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Devolucion extends Model
{
    use HasFactory;

    protected $table = 'devolucion';
    protected $primaryKey = 'devo_id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = ['devo_nombre'];

    public function productos()
    {
        return $this->hasMany(Producto::class, 'prod_devolucion', 'devo_id');
    }
}
