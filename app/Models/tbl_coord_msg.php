<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_coord_msg
 *
 *
 * Vec_CMsg(0) = "cmu_coord_msg"
 * Vec_CMsg(1) = "cs_cod"
 * Vec_CMsg(2) = "cs_cod_cli"
 * Vec_CMsg(3) = "cs_cod_coord"
 * Vec_CMsg(4) = "cs_reg_fch"
 * Vec_CMsg(5) = "cs_send_mail"
 * Vec_CMsg(6) = "cs_send_name"
 *
 * @package App\Models
 */
class tbl_coord_msg extends Model
{
    protected $table = "cmu_coord_msg";

    protected $connection = 'FMBus_Generico_ITT';

}
