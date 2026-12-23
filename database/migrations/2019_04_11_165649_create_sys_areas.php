<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSysAreas extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sys_areas', function (Blueprint $table) {

            $table->bigIncrements('id');

            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->boolean('status')->default(true);
            $table->string('icon')->default('fa-desktop');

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
        Schema::dropIfExists('sys_areas');
    }
}
