<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sysapps extends Model
{
    protected $table = "sys_apps";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'areaid','nombre','descripcion','status','icon','version','route','grupo','color'
    ];

}
