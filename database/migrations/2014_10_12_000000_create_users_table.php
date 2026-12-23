<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('tipo_usuario_id')->default(1);
            $table->string('nombre');
            $table->string('apellido')->nullable();
            $table->string('direccion_1')->nullable();
            $table->string('direccion_2')->nullable();
            $table->string('telefono_1')->nullable();
            $table->string('telefono_2')->nullable();
            $table->string('pais')->nullable();
            $table->string('estado')->nullable();
            $table->string('postal')->nullable();
            $table->string('cedula')->nullable();
            $table->date('cedula_vencimiento')->nullable();
            $table->string('rif')->nullable();
            $table->date('rif_vencimiento')->nullable();
            $table->string('pasaporte')->nullable();
            $table->date('pasaporte_vencimiento')->nullable();
            $table->string('foto')->nullable();
            $table->string('nacionalidad')->nullable();
            $table->integer('genero')->default(0);
            $table->boolean('ofertas')->default(false);
            $table->boolean('terminos')->default(false);
            $table->date('activado_el')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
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
        Schema::dropIfExists('users');
    }
}
