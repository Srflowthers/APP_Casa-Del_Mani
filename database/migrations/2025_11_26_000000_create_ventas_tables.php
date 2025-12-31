<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla CANAL_VENTA
        Schema::create('canal_ventas', function (Blueprint $table) {
            $table->id('canalv_id'); // PK
            $table->string('canalv_nombre', 30);
            // No timestamps requested, but good practice. User didn't specify, I'll omit to match request strictly or add if needed.
            // User schema: CANALV_ID NUMBER(5), CANALV_NOMBRE VARCHAR2(30)
        });

        // 2. Tabla VENTA
        Schema::create('ventas', function (Blueprint $table) {
            $table->id('ven_id'); // PK
            
            // FK VEN_USUARIO -> users.id (Assuming users table uses id)
            $table->unsignedBigInteger('ven_usuario');
            $table->foreign('ven_usuario')->references('id')->on('users');

            // FK VEN_UBICACION -> ubicaciones.ubi_id
            $table->unsignedBigInteger('ven_ubicacion');
            $table->foreign('ven_ubicacion')->references('ubi_id')->on('ubicaciones');

            $table->dateTime('ven_fecha');
            $table->decimal('ven_total', 10, 2);
            $table->string('ven_boleta', 50)->nullable()->unique(); // Added from consolidated migration

            // FK VEN_CANAL -> canal_ventas.canalv_id
            $table->unsignedBigInteger('ven_canal');
            $table->foreign('ven_canal')->references('canalv_id')->on('canal_ventas');

            $table->timestamps(); // Created_at, Updated_at (Optional but standard in Laravel)
        });

        // 3. Tabla DETALLE_VENTA
        Schema::create('detalle_ventas', function (Blueprint $table) {
            $table->id('dev_id'); // PK

            // FK DEV_VENTA -> ventas.ven_id
            $table->unsignedBigInteger('dev_venta');
            $table->foreign('dev_venta')->references('ven_id')->on('ventas')->onDelete('cascade');

            // FK DEV_PRODUCTO -> productos.prod_id
            $table->unsignedBigInteger('dev_producto');
            $table->foreign('dev_producto')->references('prod_id')->on('productos');

            $table->integer('dev_cantidad');
            $table->decimal('dev_precio_unitario', 10, 2);

            // Offers (Added from consolidated migration)
            $table->unsignedBigInteger('dev_oferta_id')->nullable();
            $table->integer('dev_descuento_porcentaje')->nullable();
            $table->foreign('dev_oferta_id')->references('listap_id')->on('lista_precio')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('canal_ventas');
    }
};
