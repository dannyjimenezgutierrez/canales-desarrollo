<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
class EstatusAlertaCumplimiento extends Model
{
    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'estatus_alerta_cumplimiento';

    protected $fillable = [
        'nombre', 'created_at', 'updated_at'
    ];

    public $timestamps = true;

}