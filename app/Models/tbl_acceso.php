<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Class tbl_cb_acceso
 * Vec_Acceso(0) = "compass_acceso"
 * Vec_Acceso(1) = "acceso_cod"
 * Vec_Acceso(2) = "acceso_login"
 * Vec_Acceso(3) = "acceso_pdw"
 * Vec_Acceso(4) = "acceso_eclave"
 * Vec_Acceso(5) = "acceso_cod_cli"
 * Vec_Acceso(6) = "acceso_stat"
 * Vec_Acceso(7) = "acceso_fch_reg"
 * Vec_Acceso(8) = "acceso_aut_user"
 * Vec_Acceso(9) = "acceso_aut_fch"
 * Vec_Acceso(10)= "acceso_nombres"
 * Vec_Acceso(11)= "acceso_trad_cod"
 * Vec_Acceso(12)= "acceso_trad_mail"
 *
 * @package App\Models\
 */
class tbl_acceso extends Authenticatable
{

    use Notifiable;

    protected $table = "compass_acceso";

    protected $connection = 'FMBus_Generico';
}
