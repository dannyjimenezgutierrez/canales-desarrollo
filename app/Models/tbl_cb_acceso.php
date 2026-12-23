<?php

namespace App\Models;

use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * Class tbl_cb_acceso
 *
 * Vec_CB_Acces(0) = "cmu_clientes_acceso"
 * Vec_CB_Acces(1) = "acceso_cod"
 * Vec_CB_Acces(2) = "acceso_login"
 * Vec_CB_Acces(3) = "acceso_pdw"
 * Vec_CB_Acces(4) = "acceso_email"
 * Vec_CB_Acces(5) = "acceso_cod_cli"
 * Vec_CB_Acces(6) = "acceso_stat"
 * Vec_CB_Acces(7) = "acceso_fch_reg"
 * Vec_CB_Acces(8) = "acceso_nombres"
 * Vec_CB_Acces(9) = "acceso_reg_user"
 * Vec_CB_Acces(10)= "acceso_inv_stat"
 * Vec_CB_Acces(11)= "acceso_inv_fch"
 * Vec_CB_Acces(12)= "acceso_newpwd"
 * Vec_CB_Acces(13)= "acceso_email2"
 * Vec_CB_Acces(14)= "acceso_tlf"
 * Vec_CB_Acces(15)= "acceso_cta"
 *
 * @package App\Models\
 */
class tbl_cb_acceso extends Authenticatable
{
    use Notifiable;

    protected $table = "cmu_clientes_acceso";

    protected $primaryKey = "acceso_cod";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $fillable = ['acceso_login', 'acceso_pdw', 'acceso_email', 'acceso_cod_cli', 'acceso_stat', 'acceso_fch_reg', 'acceso_nombres', 'acceso_reg_user', 'acceso_inv_stat', 'acceso_inv_fch', 'acceso_newpwd', 'acceso_email2', 'acceso_tlf', 'acceso_cta', 'acceso_trx_ext', 'acceso_tipo_usuario', 'acceso_pt_flag'];

    public function setAccesoPdwAttribute($value)
    {
        return $this->attributes['acceso_pdw'] = Hash::make($value);
    }


    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
        //
    }

    public function getRememberTokenName()
    {
        return null;
    }
}
