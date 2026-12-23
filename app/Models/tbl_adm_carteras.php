<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_adm_carteras
 *
 * Vec_AdmCart(0) = "adm_carteras"
 * Vec_AdmCart(1) = "car_inumero"
 * Vec_AdmCart(2) = "car_fapertura"
 * Vec_AdmCart(3) = "car_stp_cartera"
 * Vec_AdmCart(4) = "car_icliente"
 * Vec_AdmCart(5) = "car_sdiv_base"
 * Vec_AdmCart(6) = "car_igerente"
 * Vec_AdmCart(7) = "car_snum_contrato"
 * Vec_AdmCart(8) = "car_dmargen_per"
 * Vec_AdmCart(9) = "car_ctp_especial"
 * Vec_AdmCart(10)= "car_cvalores_rv"
 * Vec_AdmCart(11)= "car_cfinanzas"
 * Vec_AdmCart(12)= "car_cdivisas"
 * Vec_AdmCart(13)= "car_cvalores_rf"
 * Vec_AdmCart(14)= "car_ccosto_rv"
 * Vec_AdmCart(15)= "car_ccosto_rf"
 * Vec_AdmCart(16)= "car_ccosto_div"
 * Vec_AdmCart(17)= "car_cestado"
 * Vec_AdmCart(18)= "car_dvalor_neto"
 * Vec_AdmCart(19)= "car_dmargen_act"
 * Vec_AdmCart(20)= "car_fcalculo"
 * Vec_AdmCart(21)= "car_ifirmas_a"
 * Vec_AdmCart(22)= "car_ifirmas_b"
 * Vec_AdmCart(23)= "car_snotas"
 * Vec_AdmCart(24)= "car_scontable"
 * Vec_AdmCart(25)= "car_smodelo"
 * Vec_AdmCart(26)= "car_comad_ind"
 * Vec_AdmCart(27)= "car_ibloqueador"
 * Vec_AdmCart(28)= "car_fbloqueo"
 * Vec_AdmCart(29)= "car_scausa_bloq"
 * Vec_AdmCart(30)= "car_cb_cliente"
 * Vec_AdmCart(31)= "car_cb_cuenta"
 *
 * @package App\Models\
 */
class tbl_adm_carteras extends Model
{

    protected $table = "adm_carteras";

    protected $primaryKey = 'car_inumero';

    protected $connection = 'Quadrahosting_sqlserver';
}
