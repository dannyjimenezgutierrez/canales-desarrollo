<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sysareas extends Model
{
    protected $table = "sys_areas";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nombre','descripcion','status','icon'
    ];

}
