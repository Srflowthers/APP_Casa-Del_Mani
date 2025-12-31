<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';
    protected $primaryKey = 'cat_id';
    public $incrementing = true; // 🔹 Ahora sí es autoincremental
    protected $keyType = 'int';  // 🔹 El ID es un entero
    public $timestamps = false;  // 🔹 No usas created_at ni updated_at

    protected $fillable = [
        'cat_nombre',
        'cat_descripcion',
        'estado',
    ];

    // Valor por defecto
    protected $attributes = [
        'estado' => 1,
    ];

    public function subcategorias()
    {
        return $this->hasMany(Subcategoria::class, 'subcat_categoria', 'cat_id');
    }
}
