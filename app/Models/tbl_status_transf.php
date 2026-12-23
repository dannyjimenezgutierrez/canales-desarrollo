<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_status_transf
 *
 * VecStatus_Transf(0) = "cmu_sol_transf_stat"
 * VecStatus_Transf(1) = "csta_cod"
 * VecStatus_Transf(2) = "csta_user_cod"
 * VecStatus_Transf(3) = "csta_fch_reg"
 * VecStatus_Transf(4) = "csta_status"
 * VecStatus_Transf(5) = "csta_cod_transf"
 *
 * @package App\Models
 */
class tbl_status_transf extends Model
{
    protected $table = "cmu_sol_transf_stat";

    protected $connection = 'FMBus_Generico_ITT';

}
