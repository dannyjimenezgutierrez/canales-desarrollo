<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_feriados
 *
 * VecFeriados(0) = "cmu_feriados"
 * VecFeriados(1) = "fer_cod"
 * VecFeriados(2) = "fer_fch"
 * VecFeriados(3) = "fer_mes"
 * VecFeriados(4) = "fer_dia"
 * VecFeriados(5) = "fer_titulo"
 * VecFeriados(6) = "fer_fch_cierre"
 * VecFeriados(7) = "fer_pais"
 *
 * @package App\Models
 */
class tbl_feriados extends Model
{
    protected $table = "cmu_feriados";

    protected $connection = 'FMBus_Generico_ITT';

}
