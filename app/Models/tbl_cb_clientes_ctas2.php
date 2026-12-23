<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_cb_clientes
 *
 * CB_VecCl2(0) = "cmu_clientes_cuentas2"
 * CB_VecCl2(1) = "cta2_cuentas_cod"
 * CB_VecCl2(2) = "cta2_cpersona_cliente"
 * CB_VecCl2(3) = "cta2_cuentas_login"
 * CB_VecCl2(4) = "cta2_cuentas_cta"
 * CB_VecCl2(5) = "cta2_reg_user"
 * CB_VecCl2(6) = "cta2_reg_fch"
 * @package App\Models
 */
class tbl_cb_clientes_ctas2 extends Model
{
    protected $table = "cmu_clientes_cuentas2";

    protected $primaryKey = "cta2_cuentas_cod";

    protected $connection = 'FMBus_Generico_CB';

}
