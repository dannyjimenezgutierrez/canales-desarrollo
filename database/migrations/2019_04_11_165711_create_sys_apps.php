<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateSysApps extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sys_apps', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('areaid')->default(1);
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->boolean('status')->default(true);
            $table->string('icon')->default('fa-desktop');
            $table->integer('version')->default(0);
            $table->string('route')->nullable();
            $table->string('grupo')->nullable();
            $table->string('color')->default('#2196F3')->nullable();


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
        Schema::dropIfExists('sys_apps');
    }
}
