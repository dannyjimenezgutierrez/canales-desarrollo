<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_cla_valores
 *
 * Vec_ClaValores(0) = "cla_valores"
 * Vec_ClaValores(1) = "cav_satributo"
 * Vec_ClaValores(2) = "cav_scodigo"
 * Vec_ClaValores(3) = "cav_sdescripcion"
 * Vec_ClaValores(4) = "cav_scal1"
 * Vec_ClaValores(5) = "cav_scal2"
 * Vec_ClaValores(6) = "cav_scal3"
 *
 * @package App\Models
 */
class tbl_cla_valores extends Model
{
    protected $table = "cla_valores";

    protected $connection = 'FMBus_Generico_ITT';

}
