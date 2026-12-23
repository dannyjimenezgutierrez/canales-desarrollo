<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class sys_apps extends Model
{
    protected $fillable = ['areaid', 'nombre', 'descripcion', 'status', 'icon', 'version', 'route', 'grupo', 'color'];
}
