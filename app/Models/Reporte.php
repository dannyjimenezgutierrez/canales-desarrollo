<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reporte extends Model
{
    protected $table = "cmu_reporte";

    protected $fillable = [
        'id_reporte',
        'existe',
        'updated_at',
    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
