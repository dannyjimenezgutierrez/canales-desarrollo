<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_coord_msg
 *
 * VecDivisas(0) = "div_divisas"
 * VecDivisas(1) = "div_scodigo"
 * VecDivisas(2) = "div_snombre"
 * VecDivisas(3) = "div_idecprecio"
 * VecDivisas(4) = "div_ideccantidad"
 * VecDivisas(5) = "div_saux_cont"
 * VecDivisas(6) = "div_spais_fer"
 * VecDivisas(7) = "div_ctrl_cambio"
 *
 * @package App\Models
 */
class tbl_divisas extends Model
{
    protected $table = "div_divisas";
    
    protected $primaryKey = 'div_scodigo';
    protected $keyType = 'string';

    protected $connection = 'Quadrahosting_sqlserver';

}
