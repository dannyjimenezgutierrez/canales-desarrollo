<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_cb_clientes
 *
 * CB_VecCli(0) = "cmu_clientes_cuentas"
 * CB_VecCli(1) = "cta_cod"
 * CB_VecCli(2) = "cta_cpersona_cliente"
 * CB_VecCli(3) = "cta_nombrecuenta"
 * CB_VecCli(4) = "cta_ccuenta"
 * CB_VecCli(5) = "cta_fch_reg"
 * CB_VecCli(6) = "cta_moneda"
 *
 * @package App\Models
 */
class tbl_cb_clientes extends Model
{
    protected $table = "cmu_clientes_cuentas";

    protected $primaryKey = "cta_cod";

    protected $fillable = ['cta_cpersona_cliente', 'cta_nombrecuenta', 'cta_ccuenta', 'cta_fch_reg', 'cta_status', 'cta_moneda'];

    protected $connection = 'Quadrahosting_sqlserver';

}
