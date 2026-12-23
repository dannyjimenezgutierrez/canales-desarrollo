<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_sol_transf_chat
 *
 * Vec_Chat(0) = "cmu_sol_transf_chat"
 * Vec_Chat(1) = "chat_cod"
 * Vec_Chat(2) = "chat_cod_transf"
 * Vec_Chat(3) = "chat_cod_cli"
 * Vec_Chat(4) = "chat_cod_user"
 * Vec_Chat(5) = "chat_mensaje"
 * Vec_Chat(6) = "chat_fch_reg"
 * Vec_Chat(7) = "chat_fecha"
 * Vec_Chat(8) = "chat_hora"
 * Vec_Chat(9) = "chat_status"
 * Vec_Chat(10)= "chat_elim_fch"
 * Vec_Chat(11)= "chat_update_fch"
 * Vec_Chat(12)= "chat_orden"
 *
 * @package App\Models
 */
class tbl_sol_transf_chat extends Model
{
    protected $table = "cmu_sol_transf_chat";

    protected $connection = 'FMBus_Generico_ITT';

}
