<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class sys_areas extends Model
{
    protected $fillable = ['nombre', 'descripcion', 'status', 'icon'];
}
