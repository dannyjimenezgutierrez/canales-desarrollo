<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_usuarios
 *
 * Tbl_VecUser(0) = "compass_usuarios"
 * Tbl_VecUser(1) = "user_cod"
 * Tbl_VecUser(2) = "user_login"
 * Tbl_VecUser(3) = "user_pwd"
 * Tbl_VecUser(4) = "user_ci"
 * Tbl_VecUser(5) = "user_nombres"
 * Tbl_VecUser(6) = "user_tlf"
 * Tbl_VecUser(7) = "user_mail"
 * Tbl_VecUser(8) = "user_status"
 * Tbl_VecUser(9) = "user_cod_admin"
 * Tbl_VecUser(10)= "user_dios"
 * Tbl_VecUser(11)= "user_fch_reg"
 *
 * @package App\Models
 */
class tbl_usuarios extends Model
{
    protected $table = "compass_usuarios";

    protected $connection = 'FMBus_Generico';

}
