<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subcategoria extends Model
{
    protected $table = 'subcategorias';
    protected $primaryKey = 'subcat_id';
    public $incrementing = True;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'subcat_id', 
        'subcat_nombre', 
        'subcat_descripcion', 
        'subcat_categoria', 
        'estado'
    ];

    protected $attributes = [
        'estado' => 1,
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'subcat_categoria', 'cat_id');
    }
}
