<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Clientesacceso extends Model
{

    use SoftDeletes;

    protected $table = "cmu_clientes_acceso";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'acceso_login', 'acceso_pdw', 'acceso_email', 'acceso_cod_cli', 'acceso_stat', 'acceso_fch_reg',
        'acceso_nombres', 'acceso_reg_user', 'acceso_inv_stat', 'acceso_inv_fch', 'acceso_newpwd',
        'acceso_email2', 'acceso_tlf', 'acceso_cta', 'acceso_trx_ext', 'acceso_tipo_usuario',
        'acceso_comision_ext', 'mostrar_locked_balance'
    ];

    protected $primaryKey = 'acceso_cod';

    public $timestamps = false;

    protected $connection = "Quadrahosting_sqlserver";
}
