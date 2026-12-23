<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_bonos
 *
 * VecBonos(0) = "cmu_bonos"
 * VecBonos(1) = "bono_cod"
 * VecBonos(2) = "bono_valor"
 * VecBonos(3) = "bono_numero"
 * VecBonos(4) = "bono_descripcion"
 * @package App\Models\
 */
class tbl_bonos extends Model
{

    protected $table = "cmu_bonos";

    protected $connection = 'FMBus_Generico_ITT';
}
