<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_adm_carteras
 *
 * Vec_AdmTiposCart(0) = "adm_tipos_cartera"
 * Vec_AdmTiposCart(1) = "tpc_scodigo"
 * Vec_AdmTiposCart(2) = "tpc_iadminist"
 * Vec_AdmTiposCart(3) = "tpc_sdescripcion"
 * Vec_AdmTiposCart(4) = "tpc_sforma_apertura"
 * Vec_AdmTiposCart(5) = "tpc_sforma_balance"
 * Vec_AdmTiposCart(6) = "tpc_sforma_movimientos"
 * Vec_AdmTiposCart(7) = "tpc_scontable"
 * Vec_AdmTiposCart(8) = "tpc_cmargen"
 * Vec_AdmTiposCart(9) = "tpc_creclamos"
 * Vec_AdmTiposCart(10)= "tpc_icart_reclamos"
 * Vec_AdmTiposCart(11)= "tpc_iport_mutuo"
 * Vec_AdmTiposCart(12)= "tpc_calc_mutuo"
 * Vec_AdmTiposCart(13)= "tpc_fcierre"
 * Vec_AdmTiposCart(14)= "tpc_cmodelo"
 *
 * @package App\Models\
 */
class tbl_adm_tipos_cartera extends Model
{

    protected $table = "adm_tipos_cartera";

    protected $connection = 'Quadrahosting_sqlserver';
}
