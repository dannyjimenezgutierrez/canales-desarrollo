<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateTransactions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid');
            $table->string('mti',4);
            $table->integer('key');
            $table->string('fecha',8)->comment('fecha de transaccion YYYYMMDD');
            $table->string('hora',6)->comment('hora de transaccion HHMMss');
            $table->string('referencia',6);
            $table->string('tipo_tarjeta',2);
            $table->string('numero_tarjeta',19);
            $table->string('titular_tarjeta',20);
            $table->string('cedula_tarjeta',10);
            $table->string('vence_tarjeta',4);
            $table->string('cvv_tarjeta',4);
            $table->string('codafi',9);
            $table->string('terminal',8);
            $table->string('lote',6);
            $table->double('monto');
            $table->integer('respuesta_key');
            $table->string('respuesta_codigo',2)->nullable()->comment('Codigo de respuesta');
            $table->string('respuesta_fecha',8)->nullable()->comment('fecha de transaccion YYYYMMDD');
            $table->string('respuesta_hora',6)->nullable()->comment('Hora de la transaccion HHMMss');
            $table->string('respuesta_numero',6)->nullable()->comment('Numero de aprobacion');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
}
