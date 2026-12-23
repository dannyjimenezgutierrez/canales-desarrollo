<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReporteUsuarios extends Model
{
    protected $table = "cmu_usuarios_reporte";

    protected $fillable = [
        'id_reporte',
        'nombre',
        'documento',
        'ofac_total',
        'ofac_documento',
        'ofac_nombre_completo',
        'onu_total',
        'onu_documento',
        'onu_nombre_completo',
        'interpol_total',
        'interpol_documento',
        'interpol_nombre_completo',
    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
