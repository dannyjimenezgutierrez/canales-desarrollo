<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_movimientos
 *
 * Vec_Mov(0) = "compass_movimientos"
 * Vec_Mov(1) = "mov_cod"
 * Vec_Mov(2) = "mov_cod_user"
 * Vec_Mov(3) = "mov_fch_reg"
 * Vec_Mov(4) = "mov_fch_act"
 * Vec_Mov(5) = "mov_actividad"
 * Vec_Mov(6) = "mov_check"
 * Vec_Mov(7) = "mov_descripcion"
 * Vec_Mov(8) = "mov_precio"
 * Vec_Mov(9) = "mov_monto"
 * Vec_Mov(10)= "mov_tipo"
 * Vec_Mov(11)= "mov_status"
 * Vec_Mov(12)= "mov_cod_tipo_act"
 * Vec_Mov(13)= "mov_cod_cli"
 * Vec_Mov(14)= "mov_moneda"
 * Vec_Mov(15)= "mov_elim_user"
 * Vec_Mov(16)= "mov_elim_fch"
 * Vec_Mov(17)= "mov_elim_mot"
 * Vec_Mov(18)= "mov_elim"
 * Vec_Mov(19)= "mov_isin"
 *
 * @package App\Models
 */
class tbl_movimientos extends Model
{
    protected $table = "compass_movimientos";

    protected $connection = 'FMBus_Generico';

}
